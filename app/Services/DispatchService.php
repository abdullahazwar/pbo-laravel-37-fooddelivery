<?php

namespace App\Services;

use App\Exceptions\DispatchException;
use App\Models\DriverDispatchOffer;
use App\Models\Order;
use App\Models\User;
use App\Traits\LogsOrderActivity;
use Illuminate\Support\Facades\DB;

class DispatchService
{
    use LogsOrderActivity;

    public function __construct(
        private readonly PlatformConfigService $configService
    ) {}

    public function dispatchNextCourier(Order $order): ?DriverDispatchOffer
    {
        return DB::transaction(function () use ($order): ?DriverDispatchOffer {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->with('restaurant')->firstOrFail();

            if ($lockedOrder->status !== Order::STATUS_SEARCHING_DRIVER || $lockedOrder->courier_id !== null) {
                return null;
            }

            // Expire any stale active offers on this order first
            DriverDispatchOffer::where('order_id', $lockedOrder->id)
                ->where('status', DriverDispatchOffer::STATUS_OFFERED)
                ->update([
                    'status' => DriverDispatchOffer::STATUS_EXPIRED,
                    'responded_at' => now(),
                ]);

            $triedCourierIds = DriverDispatchOffer::where('order_id', $lockedOrder->id)
                ->whereIn('status', [DriverDispatchOffer::STATUS_REJECTED, DriverDispatchOffer::STATUS_EXPIRED])
                ->pluck('courier_id')
                ->unique()
                ->all();

            $maxActive = (int) config('delivery.max_active_courier_orders', 1);
            $maxRadius = $this->configService->getMaxRadiusKm();
            $restaurant = $lockedOrder->restaurant;

            $candidates = User::where('role', User::ROLE_COURIER)
                ->where('is_verified', true)
                ->where('is_suspended', false)
                ->where('is_online', true)
                ->when(! empty($triedCourierIds), fn ($q) => $q->whereNotIn('id', $triedCourierIds))
                ->get()
                ->filter(function (User $courier) use ($maxActive): bool {
                    $activeCount = Order::where('courier_id', $courier->id)
                        ->whereIn('status', Order::COURIER_ACTIVE_STATUSES)
                        ->count();

                    return $activeCount < $maxActive;
                })
                ->map(function (User $courier) use ($restaurant): array {
                    $lat = (float) ($courier->latitude ?? $restaurant->latitude);
                    $lng = (float) ($courier->longitude ?? $restaurant->longitude);

                    return [
                        'courier' => $courier,
                        'distance_km' => $restaurant->distanceKmFrom($lat, $lng),
                    ];
                })
                ->filter(fn (array $c): bool => $c['distance_km'] <= $maxRadius)
                ->sortBy('distance_km')
                ->values();

            if ($candidates->isEmpty()) {
                // Edge Case: No courier currently available in radius (or all rejected).
                // Clear exclusive lock so order stays open in pool for newly online couriers.
                $lockedOrder->update([
                    'offered_courier_id' => null,
                    'offer_expires_at' => null,
                ]);

                return null;
            }

            $selected = $candidates->first();
            /** @var User $nearestCourier */
            $nearestCourier = $selected['courier'];
            $timeoutSec = $this->configService->getDriverOfferTimeoutSec();
            $expiresAt = now()->addSeconds($timeoutSec);

            $offer = DriverDispatchOffer::create([
                'order_id' => $lockedOrder->id,
                'courier_id' => $nearestCourier->id,
                'status' => DriverDispatchOffer::STATUS_OFFERED,
                'distance_km' => $selected['distance_km'],
                'offered_at' => now(),
                'expires_at' => $expiresAt,
            ]);

            $lockedOrder->update([
                'offered_courier_id' => $nearestCourier->id,
                'offer_expires_at' => $expiresAt,
            ]);

            return $offer;
        });
    }

    public function rejectOffer(Order $order, User $courier, ?string $reason = null): Order
    {
        DB::transaction(function () use ($order, $courier, $reason): void {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($lockedOrder->status !== Order::STATUS_SEARCHING_DRIVER) {
                throw new DispatchException('Pesanan ini sudah tidak dalam antrean pencarian kurir.');
            }

            DriverDispatchOffer::where('order_id', $lockedOrder->id)
                ->where('courier_id', $courier->id)
                ->where('status', DriverDispatchOffer::STATUS_OFFERED)
                ->update([
                    'status' => DriverDispatchOffer::STATUS_REJECTED,
                    'responded_at' => now(),
                ]);

            // Record rejection even if courier rejected from open pool
            if (! DriverDispatchOffer::where('order_id', $lockedOrder->id)->where('courier_id', $courier->id)->exists()) {
                DriverDispatchOffer::create([
                    'order_id' => $lockedOrder->id,
                    'courier_id' => $courier->id,
                    'status' => DriverDispatchOffer::STATUS_REJECTED,
                    'distance_km' => 0,
                    'offered_at' => now(),
                    'expires_at' => now(),
                    'responded_at' => now(),
                ]);
            }

            $this->recordOrderStatusLog(
                $lockedOrder,
                Order::STATUS_SEARCHING_DRIVER,
                Order::STATUS_SEARCHING_DRIVER,
                User::ROLE_COURIER,
                $courier->id,
                'Kurir menolak tawaran order'.($reason ? ": {$reason}" : '').' — otomatis re-dispatch ke kurir terdekat berikutnya.'
            );
        });

        $this->dispatchNextCourier($order);

        return $order->fresh(['offeredCourier']);
    }

    /**
     * Sweep expired merchant response deadlines and driver dispatch offer timers.
     *
     * @return array{merchant_timeouts: int, driver_redispatches: int}
     */
    public function processTimeouts(OrderService $orderService, ?int $onlyOrderId = null): array
    {
        $merchantTimeouts = 0;
        $driverRedispatches = 0;

        $expiredMerchantOrders = Order::where('status', Order::STATUS_WAITING_MERCHANT)
            ->whereNotNull('merchant_deadline_at')
            ->where('merchant_deadline_at', '<=', now())
            ->when($onlyOrderId, fn ($q) => $q->whereKey($onlyOrderId))
            ->get();

        foreach ($expiredMerchantOrders as $expiredOrder) {
            try {
                $orderService->systemCancel(
                    $expiredOrder,
                    'Auto-cancel: Restoran tidak merespons dalam batas waktu konfirmasi.'
                );
                $merchantTimeouts++;
            } catch (\Throwable) {
                // Ignore if concurrently accepted/cancelled
            }
        }

        $expiredDriverOffers = Order::where('status', Order::STATUS_SEARCHING_DRIVER)
            ->whereNotNull('offered_courier_id')
            ->whereNotNull('offer_expires_at')
            ->where('offer_expires_at', '<=', now())
            ->when($onlyOrderId, fn ($q) => $q->whereKey($onlyOrderId))
            ->get();

        foreach ($expiredDriverOffers as $searchingOrder) {
            $timedOutCourierId = $searchingOrder->offered_courier_id;
            DriverDispatchOffer::where('order_id', $searchingOrder->id)
                ->where('courier_id', $timedOutCourierId)
                ->where('status', DriverDispatchOffer::STATUS_OFFERED)
                ->update([
                    'status' => DriverDispatchOffer::STATUS_EXPIRED,
                    'responded_at' => now(),
                ]);

            $this->recordOrderStatusLog(
                $searchingOrder,
                Order::STATUS_SEARCHING_DRIVER,
                Order::STATUS_SEARCHING_DRIVER,
                'system',
                null,
                "Timeout tawaran kurir #{$timedOutCourierId} — re-dispatch otomatis ke kurir online berikutnya."
            );

            $this->dispatchNextCourier($searchingOrder);
            $driverRedispatches++;
        }

        return [
            'merchant_timeouts' => $merchantTimeouts,
            'driver_redispatches' => $driverRedispatches,
        ];
    }
}
