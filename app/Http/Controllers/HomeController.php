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

        $latestMenus = Menu::with('restaurant')
            ->where('is_available', true)
            ->whereHas('restaurant', fn ($q) => $q->where('is_verified', true))
            ->latest('id')
            ->limit(8)
            ->get();

        return view('home', [
            'categories' => Restaurant::CATEGORIES,
            'location' => $location,
            'activeOrder' => $activeOrder,
            'latestMenus' => $latestMenus,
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
                    ->orWhereHas('menus', function ($mq) use ($search): void {
                        $mq->where('name', 'like', "%{$search}%")
                            ->orWhere('description', 'like', "%{$search}%")
                            ->orWhere('category', 'like', "%{$search}%");
                    });
            });
        }

        $restaurants = $query->get()->map(function (Restaurant $r) use ($lat, $lng, $search): array {
            $distanceKm = $r->distanceKmFrom($lat, $lng);
            $deliveryFee = $r->estimateDeliveryFee($distanceKm);

            $matchedMenus = [];
            if ($search !== '') {
                $matchedMenus = $r->menus
                    ->filter(fn ($m) => stripos($m->name, $search) !== false)
                    ->take(3)
                    ->map(fn ($m) => ['name' => $m->name, 'price' => $m->price])
                    ->values()
                    ->all();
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

        return response()->json([
            'restaurants' => $sorted,
            'count' => $sorted->count(),
        ]);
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

        return [
            'address' => 'Jl. Ahmad Yani No. 12, Pringsewu',
            'lat' => -5.3971400,
            'lng' => 105.2667900,
        ];
    }
}
