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
            'selected_options' => ['nullable', 'array'],
            'replace_cart' => ['nullable', 'boolean'],
        ]);

        $menu = Menu::with('restaurant.owner')->findOrFail($validated['menu_id']);
        if (! $menu->hasSufficientStock(1)) {
            return response()->json(['message' => 'Menu sedang habis.'], 422);
        }
        if (! $menu->restaurant->isAcceptingOrders() || $menu->restaurant->owner?->is_suspended) {
            return response()->json(['message' => 'Restoran sedang tutup, di luar jam operasional, atau tidak aktif.'], 422);
        }

        $cart = $request->session()->get('cart', ['restaurant_id' => null, 'items' => [], 'voucher_code' => null]);

        if ($cart['restaurant_id'] && (int) $cart['restaurant_id'] !== (int) $menu->restaurant_id) {
            if (! $request->boolean('replace_cart')) {
                return response()->json([
                    'message' => 'Keranjang hanya berlaku untuk satu restoran. Ganti keranjang dengan restoran ini?',
                    'conflict' => true,
                ], 409);
            }
            $cart = ['restaurant_id' => $menu->restaurant_id, 'items' => [], 'voucher_code' => null];
        }

        $cart['restaurant_id'] = $menu->restaurant_id;
        $qty = (int) ($validated['quantity'] ?? 1);
        $selectedOptions = is_array($validated['selected_options'] ?? null) ? $validated['selected_options'] : null;

        // Allow updating via menuId key while preserving variant metadata
        $key = (string) $menu->id;
        $existingQty = (int) ($cart['items'][$key]['quantity'] ?? 0);
        $desiredQty = min($maxQty, $existingQty + $qty);

        if ($desiredQty > $menu->stock) {
            $desiredQty = min($maxQty, (int) $menu->stock);
            if ($desiredQty <= 0) {
                return response()->json(['message' => 'Stok menu tidak mencukupi.'], 422);
            }
        }

        $surcharge = $menu->calculateOptionSurcharge($selectedOptions);

        $cart['items'][$key] = [
            'menu_id' => $menu->id,
            'name' => $menu->name,
            'price' => (int) $menu->price + $surcharge,
            'image' => $menu->image,
            'quantity' => $desiredQty,
            'notes' => ! empty($validated['notes']) ? $validated['notes'] : ($cart['items'][$key]['notes'] ?? null),
            'selected_options' => $selectedOptions ?? ($cart['items'][$key]['selected_options'] ?? null),
        ];

        $request->session()->put('cart', $cart);

        return response()->json($this->buildCartPayload($request));
    }

    public function update(Request $request, int $menuId): JsonResponse
    {
        $maxQty = (int) config('delivery.max_item_quantity', 50);

        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:0', "max:{$maxQty}"],
        ]);

        $cart = $request->session()->get('cart', ['restaurant_id' => null, 'items' => [], 'voucher_code' => null]);
        $key = (string) $menuId;

        if (isset($cart['items'][$key])) {
            $targetQty = (int) $validated['quantity'];
            if ($targetQty <= 0) {
                unset($cart['items'][$key]);
            } else {
                $menu = Menu::find($menuId);
                if ($menu && $targetQty > $menu->stock) {
                    return response()->json([
                        'message' => "Sisa stok {$menu->name} hanya {$menu->stock} porsi.",
                    ], 422);
                }
                $cart['items'][$key]['quantity'] = $targetQty;
            }
        }

        if (empty($cart['items'])) {
            $cart = ['restaurant_id' => null, 'items' => [], 'voucher_code' => null];
        }

        $request->session()->put('cart', $cart);

        return response()->json($this->buildCartPayload($request));
    }

    public function applyVoucher(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'voucher_code' => ['nullable', 'string', 'max:40'],
        ]);

        $cart = $request->session()->get('cart', ['restaurant_id' => null, 'items' => [], 'voucher_code' => null]);
        $code = strtoupper(trim((string) ($validated['voucher_code'] ?? '')));

        if ($code === '') {
            $cart['voucher_code'] = null;
            $request->session()->put('cart', $cart);

            return response()->json($this->buildCartPayload($request));
        }

        $payload = $this->buildCartPayload($request);
        $preview = $this->orderService->previewVoucher($code, (int) $payload['subtotal']);
        if (! $preview['valid']) {
            return response()->json(['message' => $preview['message']], 422);
        }

        $cart['voucher_code'] = $code;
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
        $cart = $request->session()->get('cart', ['restaurant_id' => null, 'items' => [], 'voucher_code' => null]);
        $rawItems = $cart['items'] ?? [];
        $restaurant = $cart['restaurant_id'] ? Restaurant::find($cart['restaurant_id']) : null;

        $menus = ! empty($rawItems)
            ? Menu::whereIn('id', array_column($rawItems, 'menu_id'))->get()->keyBy('id')
            : collect();

        $syncedItems = [];
        $subtotal = 0;
        $totalCount = 0;

        foreach ($rawItems as $key => $item) {
            /** @var Menu|null $menu */
            $menu = $menus->get($item['menu_id']);
            if (! $menu || ! $menu->is_available || $menu->stock <= 0) {
                continue;
            }
            $selectedOptions = is_array($item['selected_options'] ?? null) ? $item['selected_options'] : null;
            $surcharge = $menu->calculateOptionSurcharge($selectedOptions);

            $item['name'] = $menu->name;
            $item['price'] = (int) $menu->price + $surcharge;
            $item['image'] = $menu->image;
            $item['stock'] = (int) $menu->stock;
            $item['quantity'] = min((int) $item['quantity'], (int) $menu->stock);
            $syncedItems[$key] = $item;

            $subtotal += $item['price'] * $item['quantity'];
            $totalCount += $item['quantity'];
        }

        if ($syncedItems !== $rawItems) {
            $cart['items'] = $syncedItems;
            if (empty($syncedItems)) {
                $cart['restaurant_id'] = null;
                $cart['voucher_code'] = null;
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

        $voucherCode = $cart['voucher_code'] ?? null;
        $discountAmount = 0;
        if ($voucherCode && $subtotal > 0) {
            $preview = $this->orderService->previewVoucher($voucherCode, $subtotal);
            if ($preview['valid']) {
                $discountAmount = (int) $preview['discount'];
            } else {
                $voucherCode = null;
            }
        }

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
            'voucher_code' => $voucherCode,
            'discount_amount' => $discountAmount,
            'total' => max(0, $subtotal + $deliveryFee + $serviceFee - $discountAmount),
        ];
    }
}
