<?php

namespace App\Services;

use App\Domain\Order\OrderStateMachine;
use App\Domain\Payment\PaymentMethodFactory;
use App\Exceptions\DispatchException;
use App\Exceptions\InvalidOrderTransitionException;
use App\Exceptions\OrderException;
use App\Exceptions\PaymentException;
use App\Exceptions\RestaurantUnavailableException;
use App\Interfaces\DeliveryFeeCalculatorInterface;
use App\Interfaces\WalletLedgerInterface;
use App\Models\CourierLocationLog;
use App\Models\Dispute;
use App\Models\DriverDispatchOffer;
use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderMessage;
use App\Models\OrderReview;
use App\Models\Payment;
use App\Models\Restaurant;
use App\Models\User;
use App\Models\Voucher;
use App\Traits\FormatsRupiah;
use App\Traits\LogsOrderActivity;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class OrderService
{
    use FormatsRupiah, LogsOrderActivity;

    private int $serviceFee;

    public function __construct(
        private readonly DeliveryFeeCalculatorInterface $feeCalculator,
        private readonly WalletLedgerInterface $walletService,
        private readonly DispatchService $dispatchService,
        private readonly PlatformConfigService $configService,
    ) {
        $this->serviceFee = $this->configService->getServiceFee();
    }

    public function getServiceFee(): int
    {
        return $this->serviceFee;
    }

    public function setServiceFee(int $fee): void
    {
        if ($fee < 0) {
            throw new InvalidArgumentException('Biaya layanan tidak boleh negatif.');
        }

        $this->serviceFee = $fee;
    }

    public function previewVoucher(?string $code, int $subtotal): array
    {
        $clean = strtoupper(trim((string) $code));
        if ($clean === '') {
            return ['valid' => false, 'discount' => 0, 'voucher' => null, 'message' => null];
        }

        $voucher = Voucher::where('code', $clean)->first();
        if (! $voucher) {
            return ['valid' => false, 'discount' => 0, 'voucher' => null, 'message' => 'Kode voucher tidak ditemukan.'];
        }

        if (! $voucher->isUsableForSubtotal($subtotal)) {
            return [
                'valid' => false,
                'discount' => 0,
                'voucher' => $voucher,
                'message' => 'Voucher belum memenuhi syarat minimal belanja '.$this->formatRupiah($voucher->min_order).' atau kuota habis.',
            ];
        }

        return [
            'valid' => true,
            'discount' => $voucher->computeDiscount($subtotal),
            'voucher' => $voucher,
            'message' => "Voucher {$voucher->code} diterapkan!",
        ];
    }

    public function createOrderFromCart(
        User $customer,
        Restaurant $restaurant,
        array $cartItems,
        array $checkoutData
    ): Order {
        if ($customer->is_suspended) {
            throw new OrderException('Akun Anda sedang ditangguhkan (suspended) oleh Admin.');
        }

        if (! $restaurant->isAcceptingOrders() || $restaurant->owner?->is_suspended) {
            throw new RestaurantUnavailableException('Restoran sedang tutup, di luar jam operasional, atau belum terverifikasi.');
        }

        if (empty($cartItems)) {
            throw new OrderException('Keranjang belanja kosong.');
        }

        return DB::transaction(function () use ($customer, $restaurant, $cartItems, $checkoutData): Order {
            // Re-lock restaurant row to guard against sudden restaurant closure during checkout
            $lockedRestaurant = Restaurant::whereKey($restaurant->id)->lockForUpdate()->with('owner')->firstOrFail();
            if (! $lockedRestaurant->isAcceptingOrders() || $lockedRestaurant->owner?->is_suspended) {
                throw new RestaurantUnavailableException('Restoran baru saja tutup mendadak atau tidak dapat menerima pesanan.');
            }

            $menuIds = array_values(array_unique(array_column($cartItems, 'menu_id')));
            sort($menuIds);

            $menus = Menu::where('restaurant_id', $lockedRestaurant->id)
                ->whereIn('id', $menuIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $subtotal = 0;
            $preparedItems = [];
            $maxQty = (int) config('delivery.max_item_quantity', 50);

            // Aggregate quantities per menu_id to prevent bypassing stock limit across split cart lines
            $requestedQtyByMenu = [];
            foreach ($cartItems as $item) {
                $mid = (int) ($item['menu_id'] ?? 0);
                $qty = min($maxQty, max(1, (int) ($item['quantity'] ?? 1)));
                $requestedQtyByMenu[$mid] = ($requestedQtyByMenu[$mid] ?? 0) + $qty;
            }

            foreach ($requestedQtyByMenu as $mid => $totalMenuQty) {
                /** @var Menu|null $menu */
                $menu = $menus->get($mid);
                if (! $menu || ! $menu->hasSufficientStock($totalMenuQty)) {
                    $menuLabel = $menu ? "\"{$menu->name}\" (sisa stok: {$menu->stock})" : 'pilihan';
                    throw new OrderException("Stok menu {$menuLabel} habis atau tidak mencukupi saat checkout.");
                }
            }

            foreach ($cartItems as $item) {
                /** @var Menu $menu */
                $menu = $menus->get((int) $item['menu_id']);
                $qty = min($maxQty, max(1, (int) $item['quantity']));
                $selectedOptions = is_array($item['selected_options'] ?? null) ? $item['selected_options'] : null;
                $unitPrice = (int) $menu->price + $menu->calculateOptionSurcharge($selectedOptions);

                $subtotal += $unitPrice * $qty;

                $newStock = max(0, (int) $menu->stock - $qty);
                $menu->update([
                    'stock' => $newStock,
                    'is_available' => $newStock > 0 ? $menu->is_available : false,
                ]);

                $preparedItems[] = [
                    'menu_id' => $menu->id,
                    'menu_name' => $menu->name,
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'notes' => $item['notes'] ?? null,
                    'selected_options' => $selectedOptions,
                ];
            }

            $defaultLoc = config('delivery.default_location');
            $lat = (float) ($checkoutData['delivery_lat'] ?? $customer->latitude ?? $defaultLoc['lat']);
            $lng = (float) ($checkoutData['delivery_lng'] ?? $customer->longitude ?? $defaultLoc['lng']);
            $distanceKm = $lockedRestaurant->distanceKmFrom($lat, $lng);

            $this->syncFeeCalculatorWithPlatformConfig();
            $deliveryFee = $this->feeCalculator->calculate($distanceKm);
            $serviceFee = $this->serviceFee;
            $tipAmount = max(0, min(500000, (int) ($checkoutData['tip_amount'] ?? 0)));

            $discountAmount = 0;
            $appliedVoucherCode = null;
            $rawVoucher = strtoupper(trim((string) ($checkoutData['voucher_code'] ?? '')));
            if ($rawVoucher !== '') {
                $voucher = Voucher::where('code', $rawVoucher)->lockForUpdate()->first();
                if (! $voucher || ! $voucher->isUsableForSubtotal($subtotal)) {
                    throw new OrderException("Voucher \"{$rawVoucher}\" tidak valid, kedaluwarsa, atau belum memenuhi minimal transaksi.");
                }
                $discountAmount = $voucher->computeDiscount($subtotal);
                $appliedVoucherCode = $voucher->code;
                $voucher->increment('used_count');
            }

            $totalPrice = max(0, $subtotal + $deliveryFee + $serviceFee + $tipAmount - $discountAmount);
            $merchantCommission = (int) round($subtotal * $this->configService->getMerchantCommissionPercent() / 100);
            $driverCommission = (int) round($deliveryFee * $this->configService->getDriverCommissionPercent() / 100);

            $paymentMethod = PaymentMethodFactory::make((string) $checkoutData['payment_method']);
            $paymentMethod->validateAmount($totalPrice);
            $initialStatus = $paymentMethod->initialOrderStatus();
            $merchantTimeoutSec = $this->configService->getMerchantAcceptTimeoutSec();

            $orderCode = $this->generateUniqueOrderCode();

            $order = Order::create([
                'order_code' => $orderCode,
                'customer_id' => $customer->id,
                'restaurant_id' => $lockedRestaurant->id,
                'subtotal' => $subtotal,
                'delivery_fee' => $deliveryFee,
                'service_fee' => $serviceFee,
                'tip_amount' => $tipAmount,
                'discount_amount' => $discountAmount,
                'voucher_code' => $appliedVoucherCode,
                'total_price' => $totalPrice,
                'merchant_commission' => $merchantCommission,
                'driver_commission' => $driverCommission,
                'escrow_status' => $paymentMethod->getCode() === 'cod' ? Order::ESCROW_COD_PENDING : Order::ESCROW_PENDING,
                'merchant_deadline_at' => $initialStatus === Order::STATUS_WAITING_MERCHANT
                    ? now()->addSeconds($merchantTimeoutSec)
                    : null,
                'delivery_address' => $checkoutData['delivery_address'],
                'delivery_lat' => $lat,
                'delivery_lng' => $lng,
                'recipient_phone' => $checkoutData['recipient_phone'],
                'notes' => $checkoutData['notes'] ?? null,
                'status' => $initialStatus,
            ]);

            foreach ($preparedItems as $itemData) {
                OrderItem::create(array_merge($itemData, ['order_id' => $order->id]));
            }

            $payment = Payment::create([
                'order_id' => $order->id,
                'payment_method' => $paymentMethod->getCode(),
                'amount' => $totalPrice,
                'status' => Payment::STATUS_PENDING,
                'gateway_reference' => match ($paymentMethod->getCode()) {
                    'cod' => 'COD-'.$order->order_code,
                    'antarpay' => 'WAL-'.$order->order_code,
                    default => 'GW-'.strtoupper(Str::random(10)),
                },
            ]);

            $this->recordOrderStatusLog(
                $order,
                null,
                $initialStatus,
                User::ROLE_CUSTOMER,
                $customer->id,
                "Order dibuat dengan metode pembayaran {$paymentMethod->getCode()}."
            );

            // Instant wallet escrow deduction & state progression for AntarPay
            if ($paymentMethod->getCode() === 'antarpay') {
                $this->walletService->holdEscrowFromWallet($order, $customer);
                $payment->update([
                    'status' => Payment::STATUS_PAID,
                    'paid_at' => now(),
                ]);

                $this->transitionOrder(
                    $order,
                    Order::STATUS_PAID,
                    User::ROLE_CUSTOMER,
                    $customer->id,
                    'Dana AntarPay berhasil ditahan pada rekening Escrow.'
                );

                $this->transitionOrder(
                    $order,
                    Order::STATUS_WAITING_MERCHANT,
                    'system',
                    null,
                    'Pesanan diteruskan ke antrean konfirmasi restoran.',
                    ['merchant_deadline_at' => now()->addSeconds($merchantTimeoutSec)]
                );
            }

            return $order->fresh(['restaurant', 'items', 'payment', 'statusLogs']);
        });
    }

    public function markPaymentPaid(Order $order, ?string $gatewayReference = null, ?int $amount = null): Order
    {
        return DB::transaction(function () use ($order, $gatewayReference, $amount): Order {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->with('payment')->firstOrFail();
            $payment = $lockedOrder->payment;

            if (! $payment) {
                throw new PaymentException('Data pembayaran tidak ditemukan pada pesanan ini.');
            }

            $method = PaymentMethodFactory::make($payment->payment_method);
            if (! $method->canBeMarkedPaidByGateway()) {
                throw new PaymentException('Metode pembayaran ini tidak dapat dilunasi melalui gateway.');
            }

            if ($amount !== null && $amount !== (int) $payment->amount) {
                throw new PaymentException('Nominal pembayaran tidak sesuai dengan tagihan pesanan.');
            }

            if ($payment->status === Payment::STATUS_PAID && $lockedOrder->status !== Order::STATUS_PENDING_PAYMENT) {
                return $lockedOrder->load(['restaurant', 'courier', 'payment']);
            }

            $ref = $gatewayReference ?: (string) $payment->gateway_reference;

            OrderStateMachine::assertTransition($lockedOrder->status, Order::STATUS_PAID);

            $payment->update([
                'status' => Payment::STATUS_PAID,
                'gateway_reference' => $ref,
                'paid_at' => now(),
            ]);

            $this->walletService->holdEscrowFromExternalPayment($lockedOrder, $ref);

            $this->transitionOrder(
                $lockedOrder,
                Order::STATUS_PAID,
                'system',
                null,
                "Pembayaran gateway terverifikasi ({$ref}); dana ditahan di Escrow."
            );

            $merchantTimeoutSec = $this->configService->getMerchantAcceptTimeoutSec();
            $this->transitionOrder(
                $lockedOrder,
                Order::STATUS_WAITING_MERCHANT,
                'system',
                null,
                'Pesanan diteruskan ke antrean restoran.',
                ['merchant_deadline_at' => now()->addSeconds($merchantTimeoutSec)]
            );

            return $lockedOrder->fresh(['payment', 'restaurant', 'courier', 'statusLogs']);
        });
    }

    public function computeWebhookSignature(string $orderCode, string $status, int $amount, string $reference): string
    {
        $secret = trim((string) config('services.payment_gateway.webhook_secret'));
        if ($secret === '') {
            throw new PaymentException('Konfigurasi PAYMENT_WEBHOOK_SECRET belum diatur.');
        }

        return hash_hmac('sha256', "{$orderCode}|{$status}|{$amount}|{$reference}", $secret);
    }

    public function verifyWebhookSignature(
        string $orderCode,
        string $status,
        int $amount,
        string $reference,
        string $signature
    ): bool {
        $expected = $this->computeWebhookSignature($orderCode, $status, $amount, $reference);

        return hash_equals($expected, $signature);
    }

    public function merchantAccept(Order $order, ?User $actor = null, bool $autoSearchDriver = true): Order
    {
        $updated = DB::transaction(function () use ($order, $actor, $autoSearchDriver): Order {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->with('restaurant.owner')->firstOrFail();

            if ($lockedOrder->restaurant?->owner?->is_suspended) {
                throw new OrderException('Akun mitra restoran sedang ditangguhkan oleh Admin.');
            }

            $actorId = $actor?->id ?? $lockedOrder->restaurant?->user_id;

            $this->transitionOrder(
                $lockedOrder,
                Order::STATUS_PREPARING,
                User::ROLE_MERCHANT,
                $actorId,
                'Restoran menerima pesanan dan mulai menyiapkan makanan.',
                ['merchant_deadline_at' => null]
            );

            if ($autoSearchDriver) {
                $this->transitionOrder(
                    $lockedOrder,
                    Order::STATUS_SEARCHING_DRIVER,
                    'system',
                    $actorId,
                    'Sistem mulai mencari kurir online terdekat.'
                );
            }

            return $lockedOrder->fresh();
        });

        if ($updated->status === Order::STATUS_SEARCHING_DRIVER) {
            $this->dispatchService->dispatchNextCourier($updated);
        }

        return $updated->fresh(['offeredCourier', 'statusLogs']);
    }

    public function merchantMarkReady(Order $order, ?User $actor = null): Order
    {
        $shouldDispatch = false;

        $updated = DB::transaction(function () use ($order, $actor, &$shouldDispatch): Order {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->with('restaurant')->firstOrFail();
            $actorId = $actor?->id ?? $lockedOrder->restaurant?->user_id;

            if (! in_array($lockedOrder->status, [
                Order::STATUS_PREPARING,
                Order::STATUS_SEARCHING_DRIVER,
                Order::STATUS_DRIVER_ASSIGNED,
                Order::STATUS_ARRIVED_AT_MERCHANT,
            ], true)) {
                throw InvalidOrderTransitionException::make($lockedOrder->status, Order::STATUS_READY_FOR_PICKUP);
            }

            $lockedOrder->update(['food_ready_at' => $lockedOrder->food_ready_at ?? now()]);

            if ($lockedOrder->status === Order::STATUS_PREPARING) {
                $this->transitionOrder(
                    $lockedOrder,
                    Order::STATUS_SEARCHING_DRIVER,
                    User::ROLE_MERCHANT,
                    $actorId,
                    'Makanan siap; mencari kurir untuk penjemputan.'
                );
                $shouldDispatch = true;
            } elseif ($lockedOrder->status === Order::STATUS_ARRIVED_AT_MERCHANT) {
                $this->transitionOrder(
                    $lockedOrder,
                    Order::STATUS_READY_FOR_PICKUP,
                    User::ROLE_MERCHANT,
                    $actorId,
                    'Restoran menandai pesanan siap diambil oleh kurir.'
                );
            } else {
                $this->recordOrderStatusLog(
                    $lockedOrder,
                    $lockedOrder->status,
                    $lockedOrder->status,
                    User::ROLE_MERCHANT,
                    $actorId,
                    'Restoran menandai makanan sudah selesai dimasak (menunggu kurir tiba di resto).'
                );
            }

            return $lockedOrder->fresh();
        });

        if ($shouldDispatch) {
            $this->dispatchService->dispatchNextCourier($updated);
        }

        return $updated->fresh(['statusLogs']);
    }

    public function merchantReject(Order $order, string $reason, ?User $actor = null): Order
    {
        return DB::transaction(function () use ($order, $reason, $actor): Order {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->with(['payment', 'items', 'restaurant'])->firstOrFail();
            $actorId = $actor?->id ?? $lockedOrder->restaurant?->user_id;

            $this->transitionOrder(
                $lockedOrder,
                Order::STATUS_CANCELLED_BY_MERCHANT,
                User::ROLE_MERCHANT,
                $actorId,
                "Ditolak restoran: {$reason}",
                [
                    'reject_reason' => $reason,
                    'merchant_deadline_at' => null,
                    'offered_courier_id' => null,
                    'offer_expires_at' => null,
                ]
            );

            $this->restoreStockAndVoucher($lockedOrder);
            $this->refundIfHeldOrGateway($lockedOrder, "Penolakan restoran: {$reason}", $actorId);

            return $lockedOrder->fresh(['payment', 'statusLogs']);
        });
    }

    public function merchantEmergencyClose(Restaurant $restaurant, User $merchant, string $reason = 'Restoran tutup mendadak'): int
    {
        return DB::transaction(function () use ($restaurant, $merchant, $reason): int {
            $restaurant->update(['is_open' => false]);

            $pendingOrders = Order::where('restaurant_id', $restaurant->id)
                ->where('status', Order::STATUS_WAITING_MERCHANT)
                ->lockForUpdate()
                ->get();

            $cancelledCount = 0;
            foreach ($pendingOrders as $pending) {
                $this->merchantReject($pending, $reason, $merchant);
                $cancelledCount++;
            }

            return $cancelledCount;
        });
    }

    public function courierClaim(Order $order, User $courier): Order
    {
        if ($courier->is_suspended) {
            throw new OrderException('Akun kurir Anda sedang ditangguhkan oleh Admin.');
        }

        if (! $courier->is_verified) {
            throw new OrderException('Akun kurir Anda belum terverifikasi oleh Admin.');
        }

        if (! $courier->is_online) {
            throw new OrderException('Aktifkan status Online terlebih dahulu untuk mengambil pesanan.');
        }

        return DB::transaction(function () use ($order, $courier): Order {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->with('restaurant')->firstOrFail();

            // Idempotency: same courier re-submitting claim on an already assigned order succeeds cleanly
            if ((int) $lockedOrder->courier_id === (int) $courier->id && in_array($lockedOrder->status, Order::COURIER_ACTIVE_STATUSES, true)) {
                return $lockedOrder;
            }

            if ($lockedOrder->courier_id !== null) {
                throw new InvalidOrderTransitionException('Pesanan ini sudah diambil kurir lain.');
            }

            // Respect active priority dispatch offer timer if offered to another courier
            if (
                $lockedOrder->offered_courier_id !== null
                && (int) $lockedOrder->offered_courier_id !== (int) $courier->id
                && $lockedOrder->offer_expires_at !== null
                && $lockedOrder->offer_expires_at->isFuture()
            ) {
                throw new DispatchException('Pesanan sedang ditawarkan secara eksklusif ke kurir terdekat lainnya.');
            }

            $maxActive = (int) config('delivery.max_active_courier_orders', 1);
            $activeCount = Order::where('courier_id', $courier->id)
                ->whereIn('status', Order::COURIER_ACTIVE_STATUSES)
                ->lockForUpdate()
                ->count();

            if ($activeCount >= $maxActive) {
                throw new OrderException('Selesaikan pengantaran aktif Anda terlebih dahulu sebelum mengambil pesanan baru.');
            }

            if ($lockedOrder->status === Order::STATUS_PREPARING) {
                $this->transitionOrder(
                    $lockedOrder,
                    Order::STATUS_SEARCHING_DRIVER,
                    'system',
                    $courier->id,
                    'Memasuki fase penugasan kurir.'
                );
            }

            OrderStateMachine::assertTransition($lockedOrder->status, Order::STATUS_DRIVER_ASSIGNED);

            // Atomic row-locked claim update
            $oldStatus = $lockedOrder->status;
            $affected = Order::whereKey($lockedOrder->id)
                ->whereNull('courier_id')
                ->where('status', Order::STATUS_SEARCHING_DRIVER)
                ->update([
                    'courier_id' => $courier->id,
                    'offered_courier_id' => null,
                    'offer_expires_at' => null,
                    'courier_lat' => $courier->latitude ?? $lockedOrder->restaurant?->latitude,
                    'courier_lng' => $courier->longitude ?? $lockedOrder->restaurant?->longitude,
                    'status' => Order::STATUS_DRIVER_ASSIGNED,
                ]);

            if ($affected === 0) {
                throw new InvalidOrderTransitionException('Pesanan ini sudah diambil kurir lain atau belum siap dijemput.');
            }

            DriverDispatchOffer::where('order_id', $lockedOrder->id)
                ->where('courier_id', $courier->id)
                ->where('status', DriverDispatchOffer::STATUS_OFFERED)
                ->update([
                    'status' => DriverDispatchOffer::STATUS_ACCEPTED,
                    'responded_at' => now(),
                ]);

            $lockedOrder->refresh();
            $this->recordOrderStatusLog(
                $lockedOrder,
                $oldStatus,
                Order::STATUS_DRIVER_ASSIGNED,
                User::ROLE_COURIER,
                $courier->id,
                "Kurir {$courier->name} menerima order dan menuju restoran."
            );

            return $lockedOrder->fresh(['courier', 'statusLogs']);
        });
    }

    public function courierAdvanceStatus(Order $order, User $courier, array $payload = []): Order
    {
        return DB::transaction(function () use ($order, $courier, $payload): Order {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->with(['payment', 'restaurant'])->firstOrFail();

            if ((int) $lockedOrder->courier_id !== (int) $courier->id) {
                throw new OrderException('Anda tidak ditugaskan untuk pesanan ini.');
            }

            if ($lockedOrder->status === Order::STATUS_ARRIVED_AT_MERCHANT) {
                if ($lockedOrder->food_ready_at === null) {
                    throw new OrderException('Menunggu restoran menekan tombol "Tandai Siap Diambil" sebelum pesanan dapat dibawa.');
                }

                $this->transitionOrder(
                    $lockedOrder,
                    Order::STATUS_READY_FOR_PICKUP,
                    'system',
                    $courier->id,
                    'Makanan telah siap diambil di restoran.'
                );
            }

            switch ($lockedOrder->status) {
                case Order::STATUS_DRIVER_ASSIGNED:
                    $this->transitionOrder(
                        $lockedOrder,
                        Order::STATUS_ARRIVED_AT_MERCHANT,
                        User::ROLE_COURIER,
                        $courier->id,
                        'Kurir telah tiba di restoran.',
                        [
                            'courier_lat' => $lockedOrder->restaurant?->latitude ?? $lockedOrder->courier_lat,
                            'courier_lng' => $lockedOrder->restaurant?->longitude ?? $lockedOrder->courier_lng,
                        ]
                    );

                    // Auto-advance to READY_FOR_PICKUP if merchant already marked food ready earlier
                    if ($lockedOrder->food_ready_at !== null) {
                        $this->transitionOrder(
                            $lockedOrder,
                            Order::STATUS_READY_FOR_PICKUP,
                            'system',
                            $courier->id,
                            'Pesanan sudah ditandai siap oleh restoran — siap diambil kurir.'
                        );
                    }
                    break;

                case Order::STATUS_READY_FOR_PICKUP:
                    $pickupProof = trim((string) ($payload['pickup_proof_photo'] ?? ''));
                    if ($pickupProof === '') {
                        $pickupProof = 'https://images.unsplash.com/photo-1526367790999-0150786686a2?auto=format&fit=crop&w=600&q=80';
                    }

                    $this->transitionOrder(
                        $lockedOrder,
                        Order::STATUS_ON_DELIVERY,
                        User::ROLE_COURIER,
                        $courier->id,
                        'Kurir mengambil pesanan dengan bukti foto dan menuju lokasi pelanggan.',
                        [
                            'pickup_proof_photo' => $pickupProof,
                            'picked_up_at' => now(),
                        ]
                    );
                    break;

                case Order::STATUS_ON_DELIVERY:
                    $this->transitionOrder(
                        $lockedOrder,
                        Order::STATUS_ARRIVED_AT_CUSTOMER,
                        User::ROLE_COURIER,
                        $courier->id,
                        'Kurir telah tiba di titik pengantaran pelanggan.',
                        [
                            'courier_lat' => $lockedOrder->delivery_lat ?? $lockedOrder->courier_lat,
                            'courier_lng' => $lockedOrder->delivery_lng ?? $lockedOrder->courier_lng,
                        ]
                    );
                    break;

                case Order::STATUS_ARRIVED_AT_CUSTOMER:
                    $deliveryProof = trim((string) ($payload['delivery_proof_photo'] ?? ''));
                    if ($deliveryProof === '') {
                        $deliveryProof = 'https://images.unsplash.com/photo-1580674285054-bed31e145f59?auto=format&fit=crop&w=600&q=80';
                    }

                    $this->transitionOrder(
                        $lockedOrder,
                        Order::STATUS_COMPLETED,
                        User::ROLE_COURIER,
                        $courier->id,
                        'Pesanan diserahkan dengan bukti foto; menjalankan split settlement otomatis.',
                        [
                            'delivery_proof_photo' => $deliveryProof,
                            'delivered_at' => now(),
                        ]
                    );

                    if ($lockedOrder->payment) {
                        PaymentMethodFactory::make($lockedOrder->payment->payment_method)
                            ->onOrderCompleted($lockedOrder);
                    }

                    $this->walletService->settleCompletedOrder($lockedOrder);
                    break;

                default:
                    throw InvalidOrderTransitionException::make($lockedOrder->status, 'next');
            }

            return $lockedOrder->fresh(['payment', 'statusLogs']);
        });
    }

    public function updateCourierGps(User $courier, float $lat, float $lng): void
    {
        DB::transaction(function () use ($courier, $lat, $lng): void {
            $courier->update([
                'latitude' => $lat,
                'longitude' => $lng,
                'last_gps_at' => now(),
            ]);

            $activeOrders = Order::where('courier_id', $courier->id)
                ->whereIn('status', Order::GPS_STREAMING_STATUSES)
                ->get();

            foreach ($activeOrders as $activeOrder) {
                $activeOrder->update([
                    'courier_lat' => $lat,
                    'courier_lng' => $lng,
                ]);

                CourierLocationLog::create([
                    'order_id' => $activeOrder->id,
                    'courier_id' => $courier->id,
                    'latitude' => $lat,
                    'longitude' => $lng,
                    'recorded_at' => now(),
                ]);
            }

            if ($activeOrders->isEmpty()) {
                CourierLocationLog::create([
                    'order_id' => null,
                    'courier_id' => $courier->id,
                    'latitude' => $lat,
                    'longitude' => $lng,
                    'recorded_at' => now(),
                ]);
            }
        });
    }

    public function sendOrderMessage(Order $order, User $sender, string $message): OrderMessage
    {
        $clean = trim($message);
        if ($clean === '') {
            throw new OrderException('Pesan chat tidak boleh kosong.');
        }

        $isParticipant = (int) $order->customer_id === (int) $sender->id
            || ((int) $order->courier_id !== 0 && (int) $order->courier_id === (int) $sender->id);

        if (! $isParticipant) {
            throw new OrderException('Hanya pelanggan dan kurir bertugas yang dapat mengirim pesan chat.');
        }

        if (! $order->isChatOpen()) {
            throw new OrderException('Sesi chat telah dikunci karena pesanan belum memiliki kurir atau sudah selesai/dibatalkan.');
        }

        return OrderMessage::create([
            'order_id' => $order->id,
            'sender_id' => $sender->id,
            'sender_role' => $sender->role,
            'message' => $clean,
        ]);
    }

    public function customerCancel(Order $order, User $customer, string $reason = 'Dibatalkan oleh pelanggan.'): Order
    {
        return DB::transaction(function () use ($order, $customer, $reason): Order {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->with(['payment', 'items'])->firstOrFail();

            if ((int) $lockedOrder->customer_id !== (int) $customer->id) {
                throw new OrderException('Anda tidak berhak membatalkan pesanan ini.');
            }

            $this->transitionOrder(
                $lockedOrder,
                Order::STATUS_CANCELLED_BY_USER,
                User::ROLE_CUSTOMER,
                $customer->id,
                $reason,
                [
                    'reject_reason' => $reason,
                    'merchant_deadline_at' => null,
                ]
            );

            $this->restoreStockAndVoucher($lockedOrder);
            $this->refundIfHeldOrGateway($lockedOrder, $reason, $customer->id);

            return $lockedOrder->fresh(['payment', 'statusLogs']);
        });
    }

    public function systemCancel(Order $order, string $reason, ?User $admin = null): Order
    {
        return DB::transaction(function () use ($order, $reason, $admin): Order {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->with(['payment', 'items'])->firstOrFail();
            $actorRole = $admin ? User::ROLE_ADMIN : 'system';
            $actorId = $admin?->id;

            $wasBeforePickup = in_array($lockedOrder->status, [
                Order::STATUS_PENDING_PAYMENT,
                Order::STATUS_PAID,
                Order::STATUS_WAITING_MERCHANT,
                Order::STATUS_PREPARING,
                Order::STATUS_SEARCHING_DRIVER,
            ], true);

            $this->transitionOrder(
                $lockedOrder,
                Order::STATUS_CANCELLED_BY_SYSTEM,
                $actorRole,
                $actorId,
                $reason,
                [
                    'reject_reason' => $reason,
                    'merchant_deadline_at' => null,
                    'offered_courier_id' => null,
                    'offer_expires_at' => null,
                ]
            );

            if ($wasBeforePickup) {
                $this->restoreStockAndVoucher($lockedOrder);
            }

            $this->refundIfHeldOrGateway($lockedOrder, $reason, $actorId);

            return $lockedOrder->fresh(['payment', 'statusLogs']);
        });
    }

    /**
     * Backward-compatible cancellation entrypoint routing to the right actor branch.
     */
    public function cancelOrder(Order $order, string $reason, ?User $actor = null): Order
    {
        if ($actor?->isCustomer()) {
            return $this->customerCancel($order, $actor, $reason);
        }

        if ($actor?->isMerchant()) {
            return $this->merchantReject($order, $reason, $actor);
        }

        return $this->systemCancel($order, $reason, $actor?->isAdmin() ? $actor : null);
    }

    public function openDispute(
        Order $order,
        User $reporter,
        string $category,
        string $description,
        ?string $evidencePhoto = null
    ): Dispute {
        return DB::transaction(function () use ($order, $reporter, $category, $description, $evidencePhoto): Dispute {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($lockedOrder->disputes()->where('status', Dispute::STATUS_OPEN)->exists()) {
                throw new OrderException('Pesanan ini sudah memiliki laporan sengketa aktif yang sedang ditinjau Admin.');
            }

            $previousStatus = $lockedOrder->status;

            $this->transitionOrder(
                $lockedOrder,
                Order::STATUS_DISPUTED,
                $reporter->role,
                $reporter->id,
                "Komplain dibuka ({$category}): {$description}"
            );

            return Dispute::create([
                'order_id' => $lockedOrder->id,
                'reporter_id' => $reporter->id,
                'category' => $category,
                'description' => $description,
                'evidence_photo' => $evidencePhoto,
                'status' => Dispute::STATUS_OPEN,
                'previous_order_status' => $previousStatus,
            ]);
        });
    }

    public function resolveDispute(
        Dispute $dispute,
        User $admin,
        string $decision,
        string $adminNote
    ): Order {
        if (! $admin->isAdmin()) {
            throw new OrderException('Hanya Admin yang dapat memutuskan sengketa pesanan.');
        }

        return DB::transaction(function () use ($dispute, $admin, $decision, $adminNote): Order {
            $lockedDispute = Dispute::whereKey($dispute->id)->lockForUpdate()->firstOrFail();
            if ($lockedDispute->status !== Dispute::STATUS_OPEN) {
                throw new OrderException('Sengketa ini sudah diselesaikan sebelumnya.');
            }

            $lockedOrder = Order::whereKey($lockedDispute->order_id)->lockForUpdate()->with('payment')->firstOrFail();

            if ($decision === 'refund') {
                $this->transitionOrder(
                    $lockedOrder,
                    Order::STATUS_REFUNDED,
                    User::ROLE_ADMIN,
                    $admin->id,
                    "Dispute disetujui refund oleh Admin: {$adminNote}",
                    ['reject_reason' => "[Refund Dispute] {$adminNote}"]
                );

                $this->walletService->refundOrderToCustomer($lockedOrder, $adminNote, $admin->id);

                $lockedDispute->update([
                    'status' => Dispute::STATUS_RESOLVED_REFUND,
                    'admin_id' => $admin->id,
                    'admin_note' => $adminNote,
                    'resolved_at' => now(),
                ]);
            } elseif ($decision === 'release') {
                $this->transitionOrder(
                    $lockedOrder,
                    Order::STATUS_COMPLETED,
                    User::ROLE_ADMIN,
                    $admin->id,
                    "Dispute ditolak Admin & dana diteruskan ke mitra: {$adminNote}"
                );

                if ($lockedOrder->payment && $lockedOrder->payment->status !== Payment::STATUS_PAID) {
                    $lockedOrder->payment->update([
                        'status' => Payment::STATUS_PAID,
                        'paid_at' => now(),
                    ]);
                }

                $this->walletService->settleCompletedOrder($lockedOrder);

                $lockedDispute->update([
                    'status' => Dispute::STATUS_RESOLVED_RELEASE,
                    'admin_id' => $admin->id,
                    'admin_note' => $adminNote,
                    'resolved_at' => now(),
                ]);
            } else {
                throw new InvalidArgumentException("Keputusan dispute tidak valid: {$decision}");
            }

            return $lockedOrder->fresh(['payment', 'statusLogs', 'disputes']);
        });
    }

    public function adminConfirmEscrow(
        Order $order,
        User $admin,
        string $decision,
        string $adminNote
    ): Order {
        if (! $admin->isAdmin()) {
            throw new OrderException('Hanya Admin yang dapat mengonfirmasi dana Escrow tertahan.');
        }

        if (! in_array($decision, ['release', 'refund'], true)) {
            throw new InvalidArgumentException("Keputusan konfirmasi dana tertahan tidak valid: {$decision}");
        }

        return DB::transaction(function () use ($order, $admin, $decision, $adminNote): Order {
            $lockedOrder = Order::whereKey($order->id)
                ->lockForUpdate()
                ->with(['payment', 'items'])
                ->firstOrFail();

            if ($lockedOrder->escrow_status !== Order::ESCROW_HELD) {
                throw new OrderException('Pesanan ini tidak memiliki dana Escrow yang sedang tertahan.');
            }

            $openDispute = Dispute::where('order_id', $lockedOrder->id)
                ->where('status', Dispute::STATUS_OPEN)
                ->lockForUpdate()
                ->first();

            if ($decision === 'release') {
                if (! OrderStateMachine::canTransition($lockedOrder->status, Order::STATUS_COMPLETED)) {
                    throw new OrderException(
                        "Dana Escrow hanya dapat dicairkan jika pesanan sudah tiba di pelanggan atau dalam sengketa (status saat ini: {$lockedOrder->statusLabel()})."
                    );
                }

                $this->transitionOrder(
                    $lockedOrder,
                    Order::STATUS_COMPLETED,
                    User::ROLE_ADMIN,
                    $admin->id,
                    "Konfirmasi pencairan dana Escrow tertahan oleh Admin: {$adminNote}",
                    ['delivered_at' => $lockedOrder->delivered_at ?? now()]
                );

                if ($lockedOrder->payment && $lockedOrder->payment->status !== Payment::STATUS_PAID) {
                    $lockedOrder->payment->update([
                        'status' => Payment::STATUS_PAID,
                        'paid_at' => now(),
                    ]);
                }

                $this->walletService->settleCompletedOrder($lockedOrder);

                if ($openDispute) {
                    $openDispute->update([
                        'status' => Dispute::STATUS_RESOLVED_RELEASE,
                        'admin_id' => $admin->id,
                        'admin_note' => $adminNote,
                        'resolved_at' => now(),
                    ]);
                }

                return $lockedOrder->fresh(['payment', 'statusLogs', 'disputes']);
            }

            if ($lockedOrder->status === Order::STATUS_DISPUTED) {
                $this->transitionOrder(
                    $lockedOrder,
                    Order::STATUS_REFUNDED,
                    User::ROLE_ADMIN,
                    $admin->id,
                    "Konfirmasi refund dana Escrow tertahan oleh Admin: {$adminNote}",
                    ['reject_reason' => "[Refund Escrow Admin] {$adminNote}"]
                );

                $this->walletService->refundOrderToCustomer($lockedOrder, $adminNote, $admin->id);

                if ($openDispute) {
                    $openDispute->update([
                        'status' => Dispute::STATUS_RESOLVED_REFUND,
                        'admin_id' => $admin->id,
                        'admin_note' => $adminNote,
                        'resolved_at' => now(),
                    ]);
                }

                return $lockedOrder->fresh(['payment', 'statusLogs', 'disputes']);
            }

            $wasBeforePickup = in_array($lockedOrder->status, [
                Order::STATUS_PENDING_PAYMENT,
                Order::STATUS_PAID,
                Order::STATUS_WAITING_MERCHANT,
                Order::STATUS_PREPARING,
                Order::STATUS_SEARCHING_DRIVER,
            ], true);

            $this->transitionOrder(
                $lockedOrder,
                Order::STATUS_CANCELLED_BY_SYSTEM,
                User::ROLE_ADMIN,
                $admin->id,
                "Konfirmasi refund dana Escrow tertahan oleh Admin: {$adminNote}",
                [
                    'reject_reason' => "[Refund Escrow Admin] {$adminNote}",
                    'merchant_deadline_at' => null,
                    'offered_courier_id' => null,
                    'offer_expires_at' => null,
                ]
            );

            if ($wasBeforePickup) {
                $this->restoreStockAndVoucher($lockedOrder);
            }

            $this->walletService->refundOrderToCustomer($lockedOrder, $adminNote, $admin->id);

            return $lockedOrder->fresh(['payment', 'statusLogs', 'disputes']);
        });
    }

    public function submitReview(Order $order, User $customer, array $data): OrderReview
    {
        return DB::transaction(function () use ($order, $customer, $data): OrderReview {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->with(['restaurant', 'courier'])->firstOrFail();

            if ((int) $lockedOrder->customer_id !== (int) $customer->id) {
                throw new OrderException('Hanya pemesan yang dapat memberikan ulasan.');
            }

            if ($lockedOrder->status !== Order::STATUS_COMPLETED) {
                throw new OrderException('Ulasan hanya dapat diberikan setelah pesanan berstatus COMPLETED.');
            }

            if (OrderReview::where('order_id', $lockedOrder->id)->exists()) {
                throw new OrderException('Anda sudah memberikan rating untuk pesanan ini.');
            }

            $review = OrderReview::create([
                'order_id' => $lockedOrder->id,
                'customer_id' => $customer->id,
                'restaurant_id' => $lockedOrder->restaurant_id,
                'courier_id' => $lockedOrder->courier_id,
                'restaurant_rating' => (int) $data['restaurant_rating'],
                'restaurant_comment' => $data['restaurant_comment'] ?? null,
                'courier_rating' => $lockedOrder->courier_id && isset($data['courier_rating'])
                    ? (int) $data['courier_rating']
                    : null,
                'courier_comment' => $data['courier_comment'] ?? null,
            ]);

            $avgResto = OrderReview::where('restaurant_id', $lockedOrder->restaurant_id)->avg('restaurant_rating');
            if ($avgResto !== null) {
                $lockedOrder->restaurant?->update(['rating' => round((float) $avgResto, 2)]);
            }

            if ($lockedOrder->courier_id && $review->courier_rating !== null) {
                $avgCourier = OrderReview::where('courier_id', $lockedOrder->courier_id)
                    ->whereNotNull('courier_rating')
                    ->avg('courier_rating');
                if ($avgCourier !== null) {
                    $lockedOrder->courier?->update(['rating' => round((float) $avgCourier, 2)]);
                }
            }

            return $review;
        });
    }

    private function transitionOrder(
        Order $lockedOrder,
        string $newStatus,
        string $actorRole,
        ?int $actorId = null,
        ?string $note = null,
        array $extraAttributes = []
    ): void {
        $oldStatus = $lockedOrder->status;
        OrderStateMachine::assertTransition($oldStatus, $newStatus);

        $lockedOrder->update(array_merge($extraAttributes, ['status' => $newStatus]));
        $this->recordOrderStatusLog($lockedOrder, $oldStatus, $newStatus, $actorRole, $actorId, $note);
    }

    private function restoreStockAndVoucher(Order $lockedOrder): void
    {
        $lockedOrder->loadMissing('items');

        foreach ($lockedOrder->items as $item) {
            if ($item->menu_id) {
                $menu = Menu::whereKey($item->menu_id)->lockForUpdate()->first();
                if ($menu) {
                    $restored = (int) $menu->stock + (int) $item->quantity;
                    $menu->update([
                        'stock' => $restored,
                        'is_available' => $restored > 0 ? true : $menu->is_available,
                    ]);
                }
            }
        }

        if ($lockedOrder->voucher_code) {
            Voucher::where('code', $lockedOrder->voucher_code)
                ->where('used_count', '>', 0)
                ->decrement('used_count');
        }
    }

    private function refundIfHeldOrGateway(Order $lockedOrder, string $reason, ?int $actorId = null): void
    {
        if (in_array($lockedOrder->escrow_status, [Order::ESCROW_HELD, Order::ESCROW_SETTLED], true)) {
            $this->walletService->refundOrderToCustomer($lockedOrder, $reason, $actorId);

            return;
        }

        if ($lockedOrder->payment) {
            PaymentMethodFactory::make($lockedOrder->payment->payment_method)
                ->onOrderCancelled($lockedOrder);
        }
    }

    private function syncFeeCalculatorWithPlatformConfig(): void
    {
        if (method_exists($this->feeCalculator, 'setBaseFee')) {
            $this->feeCalculator->setBaseFee($this->configService->getBaseFee());
        }
        if (method_exists($this->feeCalculator, 'setPerKmFee')) {
            $this->feeCalculator->setPerKmFee($this->configService->getPerKmFee());
        }
        if (method_exists($this->feeCalculator, 'setMaxRadiusKm')) {
            $this->feeCalculator->setMaxRadiusKm($this->configService->getMaxRadiusKm());
        }
    }

    private function generateUniqueOrderCode(): string
    {
        do {
            $code = 'ORD-'.strtoupper(Str::random(8));
        } while (Order::where('order_code', $code)->exists());

        return $code;
    }
}
