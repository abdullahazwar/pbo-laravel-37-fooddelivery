<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\Order;
use App\Models\Restaurant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(Request $request): View
    {
        $location = $this->resolveLocation($request);

        $activeOrder = null;
        if ($request->user()) {
            $activeOrder = Order::with('restaurant')
                ->where('customer_id', $request->user()->id)
                ->whereIn('status', Order::ACTIVE_STATUSES)
                ->latest()
                ->first();
        }

        $recommendedMenus = $this->buildRecommendedMenusPayload();

        return view('home', [
            'categories' => Restaurant::CATEGORIES,
            'location' => $location,
            'activeOrder' => $activeOrder,
            'recommendedMenus' => $recommendedMenus,
        ]);
    }

    public function restaurants(Request $request): JsonResponse
    {
        $location = $this->resolveLocation($request);
        $lat = (float) ($request->query('lat', $location['lat']));
        $lng = (float) ($request->query('lng', $location['lng']));
        $search = trim((string) $request->query('q', ''));
        $category = trim((string) $request->query('category', ''));
        $openOnly = filter_var($request->query('open_only', false), FILTER_VALIDATE_BOOLEAN);
        $sort = (string) $request->query('sort', 'nearest');

        $query = Restaurant::query()
            ->where('is_verified', true)
            ->with(['menus' => fn ($q) => $q->where('is_available', true)]);

        if ($category !== '' && $category !== 'Semua') {
            $query->where('category', $category);
        }

        if ($openOnly) {
            $query->where('is_open', true);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhereHas('menus', function ($mq) use ($search): void {
                        $mq->where('is_available', true)
                            ->where(function ($inner) use ($search): void {
                                $inner->where('name', 'like', "%{$search}%")
                                    ->orWhere('category', 'like', "%{$search}%")
                                    ->orWhere('description', 'like', "%{$search}%");
                            });
                    });
            });
        }

        $matchedMenuItems = collect();

        $restaurants = $query->get()->map(function (Restaurant $r) use ($lat, $lng, $search, $matchedMenuItems): array {
            $distanceKm = $r->distanceKmFrom($lat, $lng);
            $deliveryFee = $r->estimateDeliveryFee($distanceKm);

            $matchedMenus = [];
            if ($search !== '') {
                $matchedCollection = $r->menus->filter(function (Menu $m) use ($search): bool {
                    return mb_stripos((string) $m->name, $search) !== false
                        || mb_stripos((string) $m->category, $search) !== false
                        || mb_stripos((string) $m->description, $search) !== false;
                });

                $matchedMenus = $matchedCollection
                    ->map(fn (Menu $m): array => [
                        'id' => $m->id,
                        'name' => $m->name,
                        'price' => $m->price,
                        'category' => $m->category,
                    ])
                    ->values()
                    ->all();

                foreach ($matchedCollection as $menu) {
                    $matchedMenuItems->push([
                        'id' => $menu->id,
                        'name' => $menu->name,
                        'price' => $menu->price,
                        'category' => $menu->category,
                        'description' => $menu->description,
                        'image' => $menu->image ?: ($r->cover_image ?: 'https://images.unsplash.com/photo-1546069901-ba9599a7e63c?auto=format&fit=crop&w=400&q=80'),
                        'restaurant_id' => $r->id,
                        'restaurant_name' => $r->name,
                        'restaurant_slug' => $r->slug,
                        'restaurant_url' => route('restaurants.show', $r->slug),
                        'restaurant_is_open' => $r->is_open,
                        'distance_km' => $distanceKm,
                    ]);
                }
            }

            return [
                'id' => $r->id,
                'name' => $r->name,
                'slug' => $r->slug,
                'category' => $r->category,
                'address' => $r->address,
                'cover_image' => $r->cover_image,
                'rating' => $r->rating,
                'is_open' => $r->is_open,
                'open_time' => $r->open_time,
                'close_time' => $r->close_time,
                'distance_km' => $distanceKm,
                'delivery_fee' => $deliveryFee,
                'estimate_time' => $r->estimateMinutes($distanceKm),
                'url' => route('restaurants.show', $r->slug),
                'matched_menus' => $matchedMenus,
            ];
        });

        $sorted = match ($sort) {
            'rating' => $restaurants->sortByDesc('rating')->values(),
            'cheapest' => $restaurants->sortBy('delivery_fee')->values(),
            default => $restaurants->sortBy('distance_km')->values(),
        };

        $sortedMenus = $matchedMenuItems->sortBy('distance_km')->values();
        $recommendedMenus = $this->buildRecommendedMenusPayload($category, $openOnly);

        return response()->json([
            'restaurants' => $sorted,
            'menus' => $sortedMenus,
            'recommended_menus' => $recommendedMenus,
            'count' => $sorted->count(),
            'menu_count' => $sortedMenus->count(),
        ]);
    }

    /**
     * Build latest available menu recommendations from verified partner restaurants.
     *
     * @return array<int, array<string, mixed>>
     */
    private function buildRecommendedMenusPayload(string $category = '', bool $openOnly = false, int $limit = 12): array
    {
        return Menu::with('restaurant')
            ->where('is_available', true)
            ->whereHas('restaurant', function ($q) use ($category, $openOnly): void {
                $q->where('is_verified', true);
                if ($category !== '' && $category !== 'Semua') {
                    $q->where('category', $category);
                }
                if ($openOnly) {
                    $q->where('is_open', true);
                }
            })
            ->latest('id')
            ->limit($limit)
            ->get()
            ->map(fn (Menu $menu): array => [
                'id' => $menu->id,
                'name' => $menu->name,
                'price' => $menu->price,
                'category' => $menu->category,
                'description' => $menu->description,
                'image' => $menu->image ?: ($menu->restaurant->cover_image ?: 'https://images.unsplash.com/photo-1546069901-ba9599a7e63c?auto=format&fit=crop&w=400&q=80'),
                'restaurant_id' => $menu->restaurant->id,
                'restaurant_name' => $menu->restaurant->name,
                'restaurant_slug' => $menu->restaurant->slug,
                'restaurant_url' => route('restaurants.show', $menu->restaurant->slug),
                'restaurant_is_open' => $menu->restaurant->is_open,
                'is_new' => $menu->created_at?->greaterThanOrEqualTo(now()->subDay()) ?? false,
            ])
            ->values()
            ->all();
    }

    public function updateLocation(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'address' => ['required', 'string', 'max:255'],
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $location = [
            'address' => $validated['address'],
            'lat' => (float) $validated['lat'],
            'lng' => (float) $validated['lng'],
        ];

        $request->session()->put('delivery_location', $location);

        if ($request->user()) {
            $request->user()->update([
                'address' => $location['address'],
                'latitude' => $location['lat'],
                'longitude' => $location['lng'],
            ]);
        }

        return response()->json(['location' => $location]);
    }

    private function resolveLocation(Request $request): array
    {
        $sessionLoc = $request->session()->get('delivery_location');
        if (is_array($sessionLoc) && isset($sessionLoc['address'], $sessionLoc['lat'], $sessionLoc['lng'])) {
            return $sessionLoc;
        }

        $user = $request->user();
        if ($user && $user->address && $user->latitude && $user->longitude) {
            return [
                'address' => $user->address,
                'lat' => (float) $user->latitude,
                'lng' => (float) $user->longitude,
            ];
        }

        return config('delivery.default_location');
    }
}
