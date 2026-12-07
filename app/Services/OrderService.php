<?php

namespace App\Services;

use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class OrderService
{
    public const SERVICE_FEE = 2000;

    public function createOrderFromCart(
        User $customer,
        Restaurant $restaurant,
        array $cartItems,
        array $checkoutData
    ): Order {
        if (! $restaurant->is_open) {
            throw new InvalidArgumentException('Restoran sedang tutup saat ini.');
        }

        if (empty($cartItems)) {
            throw new InvalidArgumentException('Keranjang belanja kosong.');
        }

        return DB::transaction(function () use ($customer, $restaurant, $cartItems, $checkoutData): Order {
            $menuIds = array_column($cartItems, 'menu_id');
            $menus = Menu::where('restaurant_id', $restaurant->id)
                ->whereIn('id', $menuIds)
                ->get()
                ->keyBy('id');

            $subtotal = 0;
            $preparedItems = [];

            foreach ($cartItems as $item) {
                $menu = $menus->get($item['menu_id']);
                if (! $menu || ! $menu->is_available) {
                    throw new InvalidArgumentException('Salah satu menu sudah habis atau tidak tersedia.');
                }

                $qty = max(1, (int) $item['quantity']);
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

            $lat = (float) ($checkoutData['delivery_lat'] ?? $customer->latitude ?? -5.39714);
            $lng = (float) ($checkoutData['delivery_lng'] ?? $customer->longitude ?? 105.26679);
            $distanceKm = $restaurant->distanceKmFrom($lat, $lng);
            $deliveryFee = $restaurant->estimateDeliveryFee($distanceKm);
            $serviceFee = self::SERVICE_FEE;
            $totalPrice = $subtotal + $deliveryFee + $serviceFee;

            $paymentMethod = $checkoutData['payment_method'];
            if ($paymentMethod === 'cod' && $totalPrice > Payment::COD_MAX_AMOUNT) {
                throw new InvalidArgumentException(
                    'Pembayaran COD maksimal Rp '.number_format(Payment::COD_MAX_AMOUNT, 0, ',', '.').'.'
                );
            }

            $initialStatus = $paymentMethod === 'cod'
                ? Order::STATUS_WAITING_MERCHANT
                : Order::STATUS_PENDING_PAYMENT;

            $order = Order::create([
                'order_code' => 'ORD-'.strtoupper(Str::random(6)),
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
                'payment_method' => $paymentMethod,
                'amount' => $totalPrice,
                'status' => Payment::STATUS_PENDING,
                'gateway_reference' => $paymentMethod === 'cod'
                    ? 'COD-'.$order->order_code
                    : 'GW-'.strtoupper(Str::random(10)),
            ]);

            return $order->load(['restaurant', 'items', 'payment']);
        });
    }

    public function markPaymentPaid(Order $order, ?string $gatewayReference = null): Order
    {
        return DB::transaction(function () use ($order, $gatewayReference): Order {
            $payment = $order->payment;
            if ($payment && $payment->status !== Payment::STATUS_PAID) {
                $payment->update([
                    'status' => Payment::STATUS_PAID,
                    'gateway_reference' => $gatewayReference ?: $payment->gateway_reference,
                    'paid_at' => now(),
                ]);
            }

            if ($order->status === Order::STATUS_PENDING_PAYMENT) {
                $order->update(['status' => Order::STATUS_WAITING_MERCHANT]);
            }

            return $order->fresh(['payment', 'restaurant', 'courier']);
        });
    }

    public function computeWebhookSignature(string $orderCode, string $status): string
    {
        return hash_hmac('sha256', "{$orderCode}|{$status}", (string) config('app.key'));
    }

    public function verifyWebhookSignature(string $orderCode, string $status, string $signature): bool
    {
        $expected = $this->computeWebhookSignature($orderCode, $status);

        return hash_equals($expected, $signature);
    }

    public function merchantAccept(Order $order): Order
    {
        if ($order->status !== Order::STATUS_WAITING_MERCHANT) {
            throw new InvalidArgumentException('Pesanan tidak dalam status menunggu konfirmasi restoran.');
        }

        $order->update(['status' => Order::STATUS_PREPARING]);

        return $order->fresh();
    }

    public function merchantReject(Order $order, string $reason): Order
    {
        if (! in_array($order->status, [Order::STATUS_WAITING_MERCHANT, Order::STATUS_PREPARING], true)) {
            throw new InvalidArgumentException('Pesanan tidak dapat ditolak pada status saat ini.');
        }

        return $this->cancelOrder($order, $reason);
    }

    public function courierClaim(Order $order, User $courier): Order
    {
        if (! $courier->is_online) {
            throw new InvalidArgumentException('Aktifkan status Online terlebih dahulu untuk mengambil pesanan.');
        }

        if ($order->courier_id !== null || $order->status !== Order::STATUS_PREPARING) {
            throw new InvalidArgumentException('Pesanan ini sudah diambil kurir lain atau belum siap dijemput.');
        }

        $order->update([
            'courier_id' => $courier->id,
            'status' => Order::STATUS_DRIVER_ASSIGNED,
        ]);

        return $order->fresh();
    }

    public function courierAdvanceStatus(Order $order, User $courier): Order
    {
        if ((int) $order->courier_id !== (int) $courier->id) {
            throw new InvalidArgumentException('Anda tidak ditugaskan untuk pesanan ini.');
        }

        return DB::transaction(function () use ($order): Order {
            if ($order->status === Order::STATUS_DRIVER_ASSIGNED) {
                $order->update(['status' => Order::STATUS_ON_DELIVERY]);
            } elseif ($order->status === Order::STATUS_ON_DELIVERY) {
                $order->update(['status' => Order::STATUS_COMPLETED]);

                if ($order->payment && $order->payment->payment_method === 'cod') {
                    $order->payment->update([
                        'status' => Payment::STATUS_PAID,
                        'paid_at' => now(),
                    ]);
                }
            } else {
                throw new InvalidArgumentException('Status pengantaran tidak dapat dilanjutkan.');
            }

            return $order->fresh(['payment']);
        });
    }

    public function cancelOrder(Order $order, string $reason): Order
    {
        return DB::transaction(function () use ($order, $reason): Order {
            $order->update([
                'status' => Order::STATUS_CANCELLED,
                'reject_reason' => $reason,
            ]);

            $payment = $order->payment;
            if ($payment) {
                if ($payment->status === Payment::STATUS_PAID && $payment->payment_method !== 'cod') {
                    $payment->update(['status' => Payment::STATUS_REFUNDED]);
                } elseif ($payment->status === Payment::STATUS_PENDING) {
                    $payment->update(['status' => Payment::STATUS_FAILED]);
                }
            }

            return $order->fresh(['payment']);
        });
    }
}
