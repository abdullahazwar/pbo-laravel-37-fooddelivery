<?php

namespace App\Services;

use App\Domain\Order\OrderStateMachine;
use App\Domain\Payment\PaymentMethodFactory;
use App\Exceptions\InvalidOrderTransitionException;
use App\Exceptions\OrderException;
use App\Exceptions\PaymentException;
use App\Exceptions\RestaurantUnavailableException;
use App\Interfaces\DeliveryFeeCalculatorInterface;
use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Restaurant;
use App\Models\User;
use App\Traits\FormatsRupiah;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class OrderService
{
    use FormatsRupiah;

    private int $serviceFee;

    public function __construct(private readonly DeliveryFeeCalculatorInterface $feeCalculator)
    {
        $this->serviceFee = (int) config('delivery.service_fee', 2000);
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

    public function createOrderFromCart(
        User $customer,
        Restaurant $restaurant,
        array $cartItems,
        array $checkoutData
    ): Order {
        if (! $restaurant->isAcceptingOrders()) {
            throw new RestaurantUnavailableException('Restoran sedang tutup, di luar jam operasional, atau belum terverifikasi.');
        }

        if (empty($cartItems)) {
            throw new OrderException('Keranjang belanja kosong.');
        }

        return DB::transaction(function () use ($customer, $restaurant, $cartItems, $checkoutData): Order {
            $menuIds = array_column($cartItems, 'menu_id');
            $menus = Menu::where('restaurant_id', $restaurant->id)
                ->whereIn('id', $menuIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $subtotal = 0;
            $preparedItems = [];
            $maxQty = (int) config('delivery.max_item_quantity', 50);

            foreach ($cartItems as $item) {
                $menu = $menus->get($item['menu_id']);
                if (! $menu || ! $menu->is_available) {
                    throw new OrderException('Salah satu menu sudah habis atau tidak tersedia.');
                }

                $qty = min($maxQty, max(1, (int) $item['quantity']));
                $subtotal += $menu->price * $qty;

                $preparedItems[] = [
                    'menu_id' => $menu->id,
                    'menu_name' => $menu->name,
                    'quantity' => $qty,
                    'unit_price' => $menu->price,
                    'notes' => $item['notes'] ?? null,
                    'selected_options' => $item['selected_options'] ?? null,
                ];
            }

            $defaultLoc = config('delivery.default_location');
            $lat = (float) ($checkoutData['delivery_lat'] ?? $customer->latitude ?? $defaultLoc['lat']);
            $lng = (float) ($checkoutData['delivery_lng'] ?? $customer->longitude ?? $defaultLoc['lng']);
            $distanceKm = $restaurant->distanceKmFrom($lat, $lng);
            $deliveryFee = $this->feeCalculator->calculate($distanceKm);
            $serviceFee = $this->serviceFee;
            $totalPrice = $subtotal + $deliveryFee + $serviceFee;

            $paymentMethod = PaymentMethodFactory::make((string) $checkoutData['payment_method']);
            $paymentMethod->validateAmount($totalPrice);
            $initialStatus = $paymentMethod->initialOrderStatus();

            $orderCode = $this->generateUniqueOrderCode();

            $order = Order::create([
                'order_code' => $orderCode,
                'customer_id' => $customer->id,
                'restaurant_id' => $restaurant->id,
                'subtotal' => $subtotal,
                'delivery_fee' => $deliveryFee,
                'service_fee' => $serviceFee,
                'total_price' => $totalPrice,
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

            Payment::create([
                'order_id' => $order->id,
                'payment_method' => $paymentMethod->getCode(),
                'amount' => $totalPrice,
                'status' => Payment::STATUS_PENDING,
                'gateway_reference' => $paymentMethod->getCode() === 'cod'
                    ? 'COD-'.$order->order_code
                    : 'GW-'.strtoupper(Str::random(10)),
            ]);

            return $order->load(['restaurant', 'items', 'payment']);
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
                throw new PaymentException('Metode pembayaran COD tidak dapat dilunasi melalui gateway.');
            }

            if ($amount !== null && $amount !== (int) $payment->amount) {
                throw new PaymentException('Nominal pembayaran tidak sesuai dengan tagihan pesanan.');
            }

            if ($payment->status === Payment::STATUS_PAID) {
                return $lockedOrder->load(['restaurant', 'courier']);
            }

            OrderStateMachine::assertTransition($lockedOrder->status, Order::STATUS_WAITING_MERCHANT);

            $payment->update([
                'status' => Payment::STATUS_PAID,
                'gateway_reference' => $gatewayReference ?: $payment->gateway_reference,
                'paid_at' => now(),
            ]);

            $lockedOrder->update(['status' => Order::STATUS_WAITING_MERCHANT]);

            return $lockedOrder->fresh(['payment', 'restaurant', 'courier']);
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

    public function merchantAccept(Order $order): Order
    {
        return DB::transaction(function () use ($order): Order {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            OrderStateMachine::assertTransition($lockedOrder->status, Order::STATUS_PREPARING);

            $lockedOrder->update(['status' => Order::STATUS_PREPARING]);

            return $lockedOrder->fresh();
        });
    }

    public function merchantReject(Order $order, string $reason): Order
    {
        if (! in_array($order->status, [Order::STATUS_WAITING_MERCHANT, Order::STATUS_PREPARING], true)) {
            throw InvalidOrderTransitionException::make($order->status, Order::STATUS_CANCELLED);
        }

        return $this->cancelOrder($order, $reason);
    }

    public function courierClaim(Order $order, User $courier): Order
    {
        if (! $courier->is_verified) {
            throw new OrderException('Akun kurir Anda belum terverifikasi oleh Admin.');
        }

        if (! $courier->is_online) {
            throw new OrderException('Aktifkan status Online terlebih dahulu untuk mengambil pesanan.');
        }

        return DB::transaction(function () use ($order, $courier): Order {
            $maxActive = (int) config('delivery.max_active_courier_orders', 1);
            $activeCount = Order::where('courier_id', $courier->id)
                ->whereIn('status', [Order::STATUS_DRIVER_ASSIGNED, Order::STATUS_ON_DELIVERY])
                ->lockForUpdate()
                ->count();

            if ($activeCount >= $maxActive) {
                throw new OrderException('Selesaikan pengantaran aktif Anda terlebih dahulu sebelum mengambil pesanan baru.');
            }

            $affected = Order::whereKey($order->id)
                ->whereNull('courier_id')
                ->where('status', Order::STATUS_PREPARING)
                ->update([
                    'courier_id' => $courier->id,
                    'status' => Order::STATUS_DRIVER_ASSIGNED,
                ]);

            if ($affected === 0) {
                throw new InvalidOrderTransitionException('Pesanan ini sudah diambil kurir lain atau belum siap dijemput.');
            }

            return $order->fresh();
        });
    }

    public function courierAdvanceStatus(Order $order, User $courier): Order
    {
        return DB::transaction(function () use ($order, $courier): Order {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->with('payment')->firstOrFail();

            if ((int) $lockedOrder->courier_id !== (int) $courier->id) {
                throw new OrderException('Anda tidak ditugaskan untuk pesanan ini.');
            }

            $nextStatus = match ($lockedOrder->status) {
                Order::STATUS_DRIVER_ASSIGNED => Order::STATUS_ON_DELIVERY,
                Order::STATUS_ON_DELIVERY => Order::STATUS_COMPLETED,
                default => throw InvalidOrderTransitionException::make($lockedOrder->status, 'next'),
            };

            OrderStateMachine::assertTransition($lockedOrder->status, $nextStatus);
            $lockedOrder->update(['status' => $nextStatus]);

            if ($nextStatus === Order::STATUS_COMPLETED && $lockedOrder->payment) {
                PaymentMethodFactory::make($lockedOrder->payment->payment_method)
                    ->onOrderCompleted($lockedOrder);
            }

            return $lockedOrder->fresh(['payment']);
        });
    }

    public function cancelOrder(Order $order, string $reason): Order
    {
        return DB::transaction(function () use ($order, $reason): Order {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->with('payment')->firstOrFail();
            OrderStateMachine::assertTransition($lockedOrder->status, Order::STATUS_CANCELLED);

            $lockedOrder->update([
                'status' => Order::STATUS_CANCELLED,
                'reject_reason' => $reason,
            ]);

            if ($lockedOrder->payment) {
                PaymentMethodFactory::make($lockedOrder->payment->payment_method)
                    ->onOrderCancelled($lockedOrder);
            }

            return $lockedOrder->fresh(['payment']);
        });
    }

    private function generateUniqueOrderCode(): string
    {
        do {
            $code = 'ORD-'.strtoupper(Str::random(8));
        } while (Order::where('order_code', $code)->exists());

        return $code;
    }
}
