<?php

namespace App\Http\Controllers;

use App\Domain\Order\OrderStateMachine;
use App\Domain\Payment\CashOnDeliveryPayment;
use App\Domain\Payment\PaymentMethodFactory;
use App\Exceptions\OrderException;
use App\Http\Controllers\Concerns\StreamsServerSentEvents;
use App\Interfaces\WalletLedgerInterface;
use App\Models\Menu;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Restaurant;
use App\Models\Voucher;
use App\Services\DispatchService;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderController extends Controller
{
    use StreamsServerSentEvents;

    public function __construct(
        private readonly OrderService $orderService,
        private readonly WalletLedgerInterface $walletService,
        private readonly DispatchService $dispatchService,
    ) {}

    public function index(Request $request): View
    {
        $this->dispatchService->processTimeouts($this->orderService);

        $user = $request->user();
        $wallet = $this->walletService->getOrCreateUserWallet($user);

        $orders = Order::with(['restaurant', 'courier', 'payment', 'items', 'review', 'dispute'])
            ->where('customer_id', $user->id)
            ->latest()
            ->get();

        return view('orders.index', [
            'activeOrders' => $orders->filter->isActive(),
            'pastOrders' => $orders->reject->isActive(),
            'wallet' => $wallet,
            'ledgers' => $wallet->ledgers()->limit(15)->get(),
        ]);
    }

    public function topUpWallet(Request $request): RedirectResponse
    {
        $rawAmount = preg_replace('/[^0-9]/', '', (string) $request->input('amount', ''));
        $request->merge(['amount' => $rawAmount !== '' ? (int) $rawAmount : null]);

        $validated = $request->validate([
            'amount' => ['required', 'integer', 'min:10000', 'max:10000000'],
        ]);

        try {
            $this->walletService->topUp(
                $request->user(),
                (int) $validated['amount'],
                'Top-up instan Saldo AntarPay Pelanggan'
            );
        } catch (OrderException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Top-up Saldo AntarPay berhasil ditambahkan!');
    }

    public function checkout(Request $request): View|RedirectResponse
    {
        $cart = $request->session()->get('cart', ['restaurant_id' => null, 'items' => [], 'voucher_code' => null]);
        if (empty($cart['items']) || empty($cart['restaurant_id'])) {
            return redirect()->route('home')->with('error', 'Keranjang belanja masih kosong.');
        }

        $restaurant = Restaurant::with('owner')->findOrFail($cart['restaurant_id']);
        if (! $restaurant->isAcceptingOrders() || $restaurant->owner?->is_suspended) {
            return redirect()->route('home')->with('error', 'Restoran sedang tutup atau tidak tersedia saat ini.');
        }

        $defaultLoc = config('delivery.default_location');
        $loc = $request->session()->get('delivery_location', [
            'address' => $request->user()->address ?? $defaultLoc['address'],
            'lat' => (float) ($request->user()->latitude ?? $defaultLoc['lat']),
            'lng' => (float) ($request->user()->longitude ?? $defaultLoc['lng']),
        ]);

        $rawItems = array_values($cart['items']);
        $menus = Menu::where('restaurant_id', $restaurant->id)
            ->whereIn('id', array_column($rawItems, 'menu_id'))
            ->get()
            ->keyBy('id');

        $items = [];
        foreach ($rawItems as $item) {
            /** @var Menu|null $menu */
            $menu = $menus->get($item['menu_id']);
            if ($menu && $menu->is_available && $menu->stock > 0) {
                $selectedOptions = is_array($item['selected_options'] ?? null) ? $item['selected_options'] : null;
                $item['name'] = $menu->name;
                $item['price'] = (int) $menu->price + $menu->calculateOptionSurcharge($selectedOptions);
                $item['quantity'] = min((int) $item['quantity'], (int) $menu->stock);
                $items[] = $item;
            }
        }

        if (empty($items)) {
            $request->session()->forget('cart');

            return redirect()->route('home')->with('error', 'Menu di keranjang sudah habis atau tidak tersedia.');
        }

        $subtotal = collect($items)->sum(fn (array $i): int => $i['price'] * $i['quantity']);
        $distanceKm = $restaurant->distanceKmFrom((float) $loc['lat'], (float) $loc['lng']);
        $deliveryFee = $restaurant->estimateDeliveryFee($distanceKm);
        $serviceFee = $this->orderService->getServiceFee();
        $codMethod = PaymentMethodFactory::make('cod');
        $codMaxAmount = $codMethod instanceof CashOnDeliveryPayment
            ? $codMethod->getMaxAmount()
            : Payment::COD_MAX_AMOUNT;

        $voucherCode = $request->query('voucher_code', $cart['voucher_code'] ?? null);
        $voucherPreview = $this->orderService->previewVoucher($voucherCode, $subtotal);
        $discountAmount = $voucherPreview['valid'] ? (int) $voucherPreview['discount'] : 0;

        $wallet = $this->walletService->getOrCreateUserWallet($request->user());
        $total = max(0, $subtotal + $deliveryFee + $serviceFee - $discountAmount);
        $fallbackMethod = $wallet->balance >= $total ? 'antarpay' : 'qris';
        $preferredMethod = $request->user()->default_payment_method;
        if (! $preferredMethod || ! array_key_exists($preferredMethod, Payment::METHODS)) {
            $preferredMethod = $fallbackMethod;
        }
        if ($preferredMethod === 'cod' && $total > $codMaxAmount) {
            $preferredMethod = $fallbackMethod;
        }

        $activeVouchers = Voucher::where('is_active', true)
            ->whereColumn('used_count', '<', 'quota')
            ->latest()
            ->get();

        return view('orders.checkout', [
            'restaurant' => $restaurant,
            'items' => $items,
            'subtotal' => $subtotal,
            'distanceKm' => $distanceKm,
            'deliveryFee' => $deliveryFee,
            'serviceFee' => $serviceFee,
            'discountAmount' => $discountAmount,
            'appliedVoucherCode' => $voucherPreview['valid'] ? $voucherPreview['voucher']->code : null,
            'total' => $total,
            'location' => $loc,
            'paymentMethods' => Payment::METHODS,
            'defaultPaymentMethod' => $preferredMethod,
            'codMaxAmount' => $codMaxAmount,
            'wallet' => $wallet,
            'activeVouchers' => $activeVouchers,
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
            'voucher_code' => ['nullable', 'string', 'max:40'],
            'tip_amount' => ['nullable', 'integer', 'min:0', 'max:500000'],
        ]);

        $cart = $request->session()->get('cart', ['restaurant_id' => null, 'items' => [], 'voucher_code' => null]);
        if (empty($cart['items']) || empty($cart['restaurant_id'])) {
            return redirect()->route('home')->with('error', 'Keranjang belanja kosong.');
        }

        if (empty($validated['voucher_code']) && ! empty($cart['voucher_code'])) {
            $validated['voucher_code'] = $cart['voucher_code'];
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

        return redirect()->route('orders.show', $order)->with('success', 'Pesanan berhasil dibuat, dana diamankan di Escrow, dan diteruskan ke restoran!');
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

        return redirect()->route('orders.show', $order)->with('success', 'Pembayaran berhasil diverifikasi ke Escrow! Pesanan diteruskan ke restoran.');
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
                && OrderStateMachine::canTransition($order->status, Order::STATUS_CANCELLED_BY_SYSTEM)
            ) {
                $order = $this->orderService->systemCancel($order, 'Pembayaran gagal atau kedaluwarsa.');
            }
        } catch (OrderException $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        }

        return response()->json([
            'order_code' => $order->order_code,
            'status' => $order->status,
            'payment_status' => $order->payment?->status,
            'escrow_status' => $order->escrow_status,
        ]);
    }

    public function show(Request $request, Order $order): View
    {
        $this->authorizeOrderAccess($request, $order);
        $this->dispatchService->processTimeouts($this->orderService, $order->id);

        $order->refresh()->load([
            'restaurant',
            'courier',
            'offeredCourier',
            'items',
            'payment',
            'statusLogs.actor',
            'messages.sender',
            'review',
            'dispute',
        ]);

        return view('orders.show', [
            'order' => $order,
            'steps' => Order::STATUS_STEPS,
            'livePayload' => $this->buildOrderLivePayload($order),
        ]);
    }

    public function statusJson(Request $request, Order $order): JsonResponse
    {
        $this->authorizeOrderAccess($request, $order);
        $this->dispatchService->processTimeouts($this->orderService, $order->id);
        $order->refresh();

        return response()->json($this->buildOrderLivePayload($order));
    }

    public function stream(Request $request, Order $order): StreamedResponse
    {
        $this->authorizeOrderAccess($request, $order);
        $this->dispatchService->processTimeouts($this->orderService, $order->id);
        $order->refresh();

        return $this->sseResponse($this->buildOrderLivePayload($order), 'order_update', 2500);
    }

    public function sendMessage(Request $request, Order $order): JsonResponse|RedirectResponse
    {
        $this->authorizeOrderAccess($request, $order);

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:500'],
        ]);

        try {
            $msg = $this->orderService->sendOrderMessage($order, $request->user(), $validated['message']);
        } catch (OrderException $e) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return back()->with('error', $e->getMessage());
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => [
                    'id' => $msg->id,
                    'sender_id' => $msg->sender_id,
                    'sender_name' => $request->user()->name,
                    'sender_role' => $msg->sender_role,
                    'message' => $msg->message,
                    'time' => $msg->created_at?->format('H:i'),
                ],
            ]);
        }

        return back()->with('success', 'Pesan terkirim.');
    }

    public function cancel(Request $request, Order $order): RedirectResponse
    {
        abort_unless((int) $order->customer_id === (int) $request->user()->id, 403);

        $reason = trim((string) $request->input('reason', 'Dibatalkan oleh pelanggan.'));

        try {
            $this->orderService->customerCancel($order, $request->user(), $reason ?: 'Dibatalkan oleh pelanggan.');
        } catch (OrderException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('orders.show', $order)->with('success', 'Pesanan dibatalkan dan dana Escrow dikembalikan ke Saldo AntarPay Anda.');
    }

    public function submitReview(Request $request, Order $order): RedirectResponse
    {
        abort_unless((int) $order->customer_id === (int) $request->user()->id, 403);

        $validated = $request->validate([
            'restaurant_rating' => ['required', 'integer', 'between:1,5'],
            'restaurant_comment' => ['nullable', 'string', 'max:400'],
            'courier_rating' => ['nullable', 'integer', 'between:1,5'],
            'courier_comment' => ['nullable', 'string', 'max:400'],
        ]);

        try {
            $this->orderService->submitReview($order, $request->user(), $validated);
        } catch (OrderException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Terima kasih! Rating restoran & kurir telah tersimpan.');
    }

    public function reportDispute(Request $request, Order $order): RedirectResponse
    {
        abort_unless((int) $order->customer_id === (int) $request->user()->id, 403);

        $validated = $request->validate([
            'category' => ['required', 'string', 'max:60'],
            'description' => ['required', 'string', 'max:1000'],
            'evidence_photo' => ['nullable', 'url:http,https', 'max:500'],
        ]);

        try {
            $this->orderService->openDispute(
                $order,
                $request->user(),
                $validated['category'],
                $validated['description'],
                $validated['evidence_photo'] ?? null
            );
        } catch (OrderException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Laporan masalah berhasil dikirim ke Admin Backoffice untuk investigasi & resolusi dana.');
    }

    private function buildOrderLivePayload(Order $order): array
    {
        $order->load(['courier', 'payment', 'restaurant', 'messages.sender', 'statusLogs']);

        $courierLat = $order->courier_lat ?? $order->courier?->latitude;
        $courierLng = $order->courier_lng ?? $order->courier?->longitude;
        $deadlineSec = $order->status === Order::STATUS_WAITING_MERCHANT && $order->merchant_deadline_at
            ? max(0, (int) now()->diffInSeconds($order->merchant_deadline_at, false))
            : null;

        return [
            'order_code' => $order->order_code,
            'status' => $order->status,
            'status_label' => $order->statusLabel(),
            'is_cancelled' => $order->isCancelled(),
            'escrow_status' => $order->escrow_status,
            'payment_status' => $order->payment?->status,
            'reject_reason' => $order->reject_reason,
            'merchant_deadline_seconds' => $deadlineSec,
            'food_ready_at' => $order->food_ready_at?->toIso8601String(),
            'pickup_proof_photo' => $order->pickup_proof_photo,
            'delivery_proof_photo' => $order->delivery_proof_photo,
            'chat_open' => $order->isChatOpen(),
            'gps_streaming' => $order->isStreamingGps(),
            'restaurant_point' => [
                'name' => $order->restaurant?->name,
                'lat' => $order->restaurant?->latitude,
                'lng' => $order->restaurant?->longitude,
            ],
            'customer_point' => [
                'address' => $order->delivery_address,
                'lat' => $order->delivery_lat,
                'lng' => $order->delivery_lng,
            ],
            'courier' => $order->courier ? [
                'id' => $order->courier->id,
                'name' => $order->courier->name,
                'phone' => $order->courier->phone,
                'vehicle_plate' => $order->courier->vehicle_plate,
                'rating' => $order->courier->rating,
                'lat' => $courierLat,
                'lng' => $courierLng,
                'last_gps_at' => $order->courier->last_gps_at?->format('H:i:s'),
                'gps_stale' => $order->isStreamingGps() && $order->courier->isGpsConnectionStale(45),
            ] : null,
            'messages' => $order->messages->map(fn ($m): array => [
                'id' => $m->id,
                'sender_id' => $m->sender_id,
                'sender_name' => $m->sender?->name ?? ucfirst($m->sender_role),
                'sender_role' => $m->sender_role,
                'message' => $m->message,
                'time' => $m->created_at?->format('H:i'),
            ])->values()->all(),
            'status_logs' => $order->statusLogs->map(fn ($log): array => [
                'id' => $log->id,
                'old_status' => $log->old_status,
                'new_status' => $log->new_status,
                'actor_role' => $log->actor_role,
                'note' => $log->note,
                'time' => $log->timestamp?->format('d M H:i:s'),
            ])->values()->all(),
            'updated_at' => $order->updated_at?->toIso8601String(),
        ];
    }

    private function authorizeOrderAccess(Request $request, Order $order): void
    {
        $user = $request->user();
        $allowed = $user->isAdmin()
            || (int) $order->customer_id === (int) $user->id
            || ($user->isMerchant() && (int) $user->restaurant?->id === (int) $order->restaurant_id)
            || ($user->isCourier() && (
                (int) $order->courier_id === (int) $user->id
                || (int) $order->offered_courier_id === (int) $user->id
            ));

        if (! $allowed) {
            abort(403, 'Anda tidak berhak melihat pesanan ini.');
        }
    }
}
