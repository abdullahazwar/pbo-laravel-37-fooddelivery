<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\Restaurant;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(private readonly OrderService $orderService) {}

    public function show(Request $request): JsonResponse
    {
        return response()->json($this->buildCartPayload($request));
    }

    public function add(Request $request): JsonResponse
    {
        $maxQty = (int) config('delivery.max_item_quantity', 50);

        $validated = $request->validate([
            'menu_id' => ['required', 'integer', 'exists:menus,id'],
            'quantity' => ['nullable', 'integer', 'min:1', "max:{$maxQty}"],
            'notes' => ['nullable', 'string', 'max:200'],
            'replace_cart' => ['nullable', 'boolean'],
        ]);

        $menu = Menu::with('restaurant')->findOrFail($validated['menu_id']);
        if (! $menu->is_available) {
            return response()->json(['message' => 'Menu sedang habis.'], 422);
        }
        if (! $menu->restaurant->isAcceptingOrders()) {
            return response()->json(['message' => 'Restoran sedang tutup, di luar jam operasional, atau tidak aktif.'], 422);
        }

        $cart = $request->session()->get('cart', ['restaurant_id' => null, 'items' => []]);

        if ($cart['restaurant_id'] && (int) $cart['restaurant_id'] !== (int) $menu->restaurant_id) {
            if (! $request->boolean('replace_cart')) {
                return response()->json([
                    'message' => 'Keranjang hanya berlaku untuk satu restoran. Ganti keranjang dengan restoran ini?',
                    'conflict' => true,
                ], 409);
            }
            $cart = ['restaurant_id' => $menu->restaurant_id, 'items' => []];
        }

        $cart['restaurant_id'] = $menu->restaurant_id;
        $qty = (int) ($validated['quantity'] ?? 1);
        $key = (string) $menu->id;

        if (isset($cart['items'][$key])) {
            $cart['items'][$key]['quantity'] = min($maxQty, $cart['items'][$key]['quantity'] + $qty);
            $cart['items'][$key]['name'] = $menu->name;
            $cart['items'][$key]['price'] = $menu->price;
            $cart['items'][$key]['image'] = $menu->image;
            if (! empty($validated['notes'])) {
                $cart['items'][$key]['notes'] = $validated['notes'];
            }
        } else {
            $cart['items'][$key] = [
                'menu_id' => $menu->id,
                'name' => $menu->name,
                'price' => $menu->price,
                'image' => $menu->image,
                'quantity' => min($maxQty, $qty),
                'notes' => $validated['notes'] ?? null,
            ];
        }

        $request->session()->put('cart', $cart);

        return response()->json($this->buildCartPayload($request));
    }

    public function update(Request $request, int $menuId): JsonResponse
    {
        $maxQty = (int) config('delivery.max_item_quantity', 50);

        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:0', "max:{$maxQty}"],
        ]);

        $cart = $request->session()->get('cart', ['restaurant_id' => null, 'items' => []]);
        $key = (string) $menuId;

        if (isset($cart['items'][$key])) {
            if ((int) $validated['quantity'] <= 0) {
                unset($cart['items'][$key]);
            } else {
                $cart['items'][$key]['quantity'] = (int) $validated['quantity'];
            }
        }

        if (empty($cart['items'])) {
            $cart = ['restaurant_id' => null, 'items' => []];
        }

        $request->session()->put('cart', $cart);

        return response()->json($this->buildCartPayload($request));
    }

    public function clear(Request $request): JsonResponse
    {
        $request->session()->forget('cart');

        return response()->json($this->buildCartPayload($request));
    }

    private function buildCartPayload(Request $request): array
    {
        $cart = $request->session()->get('cart', ['restaurant_id' => null, 'items' => []]);
        $rawItems = $cart['items'] ?? [];
        $restaurant = $cart['restaurant_id'] ? Restaurant::find($cart['restaurant_id']) : null;

        $menus = ! empty($rawItems)
            ? Menu::whereIn('id', array_column($rawItems, 'menu_id'))->get()->keyBy('id')
            : collect();

        $syncedItems = [];
        $subtotal = 0;
        $totalCount = 0;

        foreach ($rawItems as $key => $item) {
            $menu = $menus->get($item['menu_id']);
            if (! $menu) {
                continue;
            }
            $item['name'] = $menu->name;
            $item['price'] = (int) $menu->price;
            $item['image'] = $menu->image;
            $syncedItems[$key] = $item;

            $subtotal += $item['price'] * $item['quantity'];
            $totalCount += $item['quantity'];
        }

        if ($syncedItems !== $rawItems) {
            $cart['items'] = $syncedItems;
            if (empty($syncedItems)) {
                $cart['restaurant_id'] = null;
                $restaurant = null;
            }
            $request->session()->put('cart', $cart);
        }

        $items = array_values($syncedItems);
        $defaultLoc = config('delivery.default_location');
        $loc = $request->session()->get('delivery_location', [
            'lat' => (float) ($request->user()?->latitude ?? $defaultLoc['lat']),
            'lng' => (float) ($request->user()?->longitude ?? $defaultLoc['lng']),
        ]);

        $deliveryFee = $restaurant && $totalCount > 0
            ? $restaurant->estimateDeliveryFee($restaurant->distanceKmFrom((float) $loc['lat'], (float) $loc['lng']))
            : 0;
        $serviceFee = $totalCount > 0 ? $this->orderService->getServiceFee() : 0;

        return [
            'restaurant' => $restaurant ? [
                'id' => $restaurant->id,
                'name' => $restaurant->name,
                'slug' => $restaurant->slug,
            ] : null,
            'items' => $items,
            'count' => $totalCount,
            'subtotal' => $subtotal,
            'delivery_fee' => $deliveryFee,
            'service_fee' => $serviceFee,
            'total' => $subtotal + $deliveryFee + $serviceFee,
        ];
    }
}
