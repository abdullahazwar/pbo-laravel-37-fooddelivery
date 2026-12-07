<?php

namespace App\Http\Controllers;

use App\Domain\Order\OrderStateMachine;
use App\Domain\Payment\CashOnDeliveryPayment;
use App\Exceptions\OrderException;
use App\Models\Menu;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Restaurant;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(private readonly OrderService $orderService) {}

    public function index(Request $request): View
    {
        $orders = Order::with(['restaurant', 'courier', 'payment', 'items'])
            ->where('customer_id', $request->user()->id)
            ->latest()
            ->get();

        return view('orders.index', [
            'activeOrders' => $orders->filter->isActive(),
            'pastOrders' => $orders->reject->isActive(),
        ]);
    }

    public function checkout(Request $request): View|RedirectResponse
    {
        $cart = $request->session()->get('cart', ['restaurant_id' => null, 'items' => []]);
        if (empty($cart['items']) || empty($cart['restaurant_id'])) {
            return redirect()->route('home')->with('error', 'Keranjang belanja masih kosong.');
        }

        $restaurant = Restaurant::findOrFail($cart['restaurant_id']);
        if (! $restaurant->isAcceptingOrders()) {
            return redirect()->route('home')->with('error', 'Restoran sedang tutup atau tidak tersedia saat ini.');
        }

        $defaultLoc = config('delivery.default_location');
        $loc = $request->session()->get('delivery_location', [
            'address' => $request->user()->address ?? $defaultLoc['address'],
            'lat' => (float) ($request->user()->latitude ?? $defaultLoc['lat']),
            'lng' => (float) ($request->user()->longitude ?? $defaultLoc['lng']),
        ]);

        // S2: Refresh item names & prices live from DB so checkout always matches charged total
        $rawItems = array_values($cart['items']);
        $menus = Menu::where('restaurant_id', $restaurant->id)
            ->whereIn('id', array_column($rawItems, 'menu_id'))
            ->get()
            ->keyBy('id');

        $items = [];
        foreach ($rawItems as $item) {
            $menu = $menus->get($item['menu_id']);
            if ($menu) {
                $item['name'] = $menu->name;
                $item['price'] = (int) $menu->price;
                $items[] = $item;
            }
        }

        if (empty($items)) {
            $request->session()->forget('cart');

            return redirect()->route('home')->with('error', 'Menu di keranjang sudah tidak tersedia.');
        }

        $subtotal = collect($items)->sum(fn (array $i): int => $i['price'] * $i['quantity']);
        $distanceKm = $restaurant->distanceKmFrom((float) $loc['lat'], (float) $loc['lng']);
        $deliveryFee = $restaurant->estimateDeliveryFee($distanceKm);
        $serviceFee = $this->orderService->getServiceFee();
        $codMaxAmount = (new CashOnDeliveryPayment('cod'))->getMaxAmount();

        return view('orders.checkout', [
            'restaurant' => $restaurant,
            'items' => $items,
            'subtotal' => $subtotal,
            'distanceKm' => $distanceKm,
            'deliveryFee' => $deliveryFee,
            'serviceFee' => $serviceFee,
            'total' => $subtotal + $deliveryFee + $serviceFee,
            'location' => $loc,
            'paymentMethods' => Payment::METHODS,
            'codMaxAmount' => $codMaxAmount,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'delivery_address' => ['required', 'string', 'max:500'],
            'delivery_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'delivery_lng' => ['nullable', 'numeric', 'between:-180,180'],
            'recipient_phone' => ['required', 'string', 'max:30'],
            'notes' => ['nullable', 'string', 'max:500'],
            'payment_method' => ['required', 'in:'.implode(',', array_keys(Payment::METHODS))],
        ]);

        $cart = $request->session()->get('cart', ['restaurant_id' => null, 'items' => []]);
        if (empty($cart['items']) || empty($cart['restaurant_id'])) {
            return redirect()->route('home')->with('error', 'Keranjang belanja kosong.');
        }

        $restaurant = Restaurant::findOrFail($cart['restaurant_id']);

        try {
            $order = $this->orderService->createOrderFromCart(
                $request->user(),
                $restaurant,
                array_values($cart['items']),
                $validated
            );
        } catch (OrderException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $request->session()->forget('cart');

        if ($order->status === Order::STATUS_PENDING_PAYMENT) {
            return redirect()->route('orders.pay', $order);
        }

        return redirect()->route('orders.show', $order)->with('success', 'Pesanan COD berhasil dibuat dan dikirim ke restoran!');
    }

    public function showPayment(Request $request, Order $order): View|RedirectResponse
    {
        abort_unless((int) $order->customer_id === (int) $request->user()->id, 403);

        if ($order->status !== Order::STATUS_PENDING_PAYMENT) {
            return redirect()->route('orders.show', $order);
        }

        $order->load(['restaurant', 'items', 'payment']);

        return view('orders.pay', [
            'order' => $order,
            'simulationEnabled' => (bool) config('services.payment_gateway.simulation_enabled') && app()->isLocal(),
        ]);
    }

    public function simulatePay(Request $request, Order $order): RedirectResponse
    {
        abort_unless((bool) config('services.payment_gateway.simulation_enabled') && app()->isLocal(), 404);
        abort_unless((int) $order->customer_id === (int) $request->user()->id, 403);

        try {
            $this->orderService->markPaymentPaid($order);
        } catch (OrderException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('orders.show', $order)->with('success', 'Pembayaran berhasil diverifikasi! Pesanan diteruskan ke restoran.');
    }

    public function webhook(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'order_code' => ['required', 'string'],
            'status' => ['required', 'in:paid,failed'],
            'amount' => ['required', 'integer', 'min:1'],
            'gateway_reference' => ['required', 'string', 'max:100'],
            'signature' => ['required', 'string'],
        ]);

        try {
            $valid = $this->orderService->verifyWebhookSignature(
                $validated['order_code'],
                $validated['status'],
                (int) $validated['amount'],
                $validated['gateway_reference'],
                $validated['signature']
            );
        } catch (OrderException $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }

        if (! $valid) {
            return response()->json(['message' => 'Invalid signature'], 401);
        }

        $order = Order::where('order_code', $validated['order_code'])->with('payment')->firstOrFail();

        try {
            if ($validated['status'] === 'paid') {
                $order = $this->orderService->markPaymentPaid(
                    $order,
                    $validated['gateway_reference'],
                    (int) $validated['amount']
                );
            } elseif (
                $order->status === Order::STATUS_PENDING_PAYMENT
                && OrderStateMachine::canTransition($order->status, Order::STATUS_CANCELLED)
            ) {
                $order = $this->orderService->cancelOrder($order, 'Pembayaran gagal atau kedaluwarsa.');
            }
        } catch (OrderException $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        }

        return response()->json([
            'order_code' => $order->order_code,
            'status' => $order->status,
            'payment_status' => $order->payment?->status,
        ]);
    }

    public function show(Request $request, Order $order): View
    {
        $this->authorizeOrderAccess($request, $order);
        $order->load(['restaurant', 'courier', 'items', 'payment']);

        return view('orders.show', [
            'order' => $order,
            'steps' => Order::STATUS_STEPS,
        ]);
    }

    public function statusJson(Request $request, Order $order): JsonResponse
    {
        $this->authorizeOrderAccess($request, $order);
        $order->load(['courier', 'payment', 'restaurant']);

        return response()->json([
            'order_code' => $order->order_code,
            'status' => $order->status,
            'status_label' => $order->statusLabel(),
            'payment_status' => $order->payment?->status,
            'reject_reason' => $order->reject_reason,
            'courier' => $order->courier ? [
                'name' => $order->courier->name,
                'phone' => $order->courier->phone,
            ] : null,
            'updated_at' => $order->updated_at?->toIso8601String(),
        ]);
    }

    public function cancel(Request $request, Order $order): RedirectResponse
    {
        abort_unless((int) $order->customer_id === (int) $request->user()->id, 403);

        if (! in_array($order->status, [Order::STATUS_PENDING_PAYMENT, Order::STATUS_WAITING_MERCHANT], true)) {
            return back()->with('error', 'Pesanan yang sudah diproses tidak dapat dibatalkan oleh pelanggan.');
        }

        try {
            $this->orderService->cancelOrder($order, 'Dibatalkan oleh pelanggan.');
        } catch (OrderException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('orders.show', $order)->with('success', 'Pesanan dibatalkan.');
    }

    private function authorizeOrderAccess(Request $request, Order $order): void
    {
        $user = $request->user();
        $allowed = $user->isAdmin()
            || (int) $order->customer_id === (int) $user->id
            || ($user->isMerchant() && (int) $user->restaurant?->id === (int) $order->restaurant_id)
            || ($user->isCourier() && (int) $order->courier_id === (int) $user->id);

        if (! $allowed) {
            abort(403, 'Anda tidak berhak melihat pesanan ini.');
        }
    }
}
