<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\Restaurant;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        return response()->json($this->buildCartPayload($request));
    }

    public function add(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'menu_id' => ['required', 'integer', 'exists:menus,id'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:50'],
            'notes' => ['nullable', 'string', 'max:200'],
            'replace_cart' => ['nullable', 'boolean'],
        ]);

        $menu = Menu::with('restaurant')->findOrFail($validated['menu_id']);
        if (! $menu->is_available) {
            return response()->json(['message' => 'Menu sedang habis.'], 422);
        }
        if (! $menu->restaurant->is_open) {
            return response()->json(['message' => 'Restoran sedang tutup.'], 422);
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
            $cart['items'][$key]['quantity'] += $qty;
            if (! empty($validated['notes'])) {
                $cart['items'][$key]['notes'] = $validated['notes'];
            }
        } else {
            $cart['items'][$key] = [
                'menu_id' => $menu->id,
                'name' => $menu->name,
                'price' => $menu->price,
                'image' => $menu->image,
                'quantity' => $qty,
                'notes' => $validated['notes'] ?? null,
            ];
        }

        $request->session()->put('cart', $cart);

        return response()->json($this->buildCartPayload($request));
    }

    public function update(Request $request, int $menuId): JsonResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:0', 'max:50'],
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
        $items = array_values($cart['items'] ?? []);
        $restaurant = $cart['restaurant_id'] ? Restaurant::find($cart['restaurant_id']) : null;

        $subtotal = 0;
        $totalCount = 0;
        foreach ($items as $item) {
            $subtotal += $item['price'] * $item['quantity'];
            $totalCount += $item['quantity'];
        }

        $loc = $request->session()->get('delivery_location', [
            'lat' => (float) ($request->user()?->latitude ?? -5.3971400),
            'lng' => (float) ($request->user()?->longitude ?? 105.2667900),
        ]);

        $deliveryFee = $restaurant
            ? $restaurant->estimateDeliveryFee($restaurant->distanceKmFrom((float) $loc['lat'], (float) $loc['lng']))
            : 0;
        $serviceFee = $totalCount > 0 ? OrderService::SERVICE_FEE : 0;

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
