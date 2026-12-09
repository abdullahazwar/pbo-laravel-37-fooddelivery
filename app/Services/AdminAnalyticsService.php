<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Carbon;

class AdminAnalyticsService
{
    public const PERIOD_DAILY = 'daily';

    public const PERIOD_WEEKLY = 'weekly';

    public const PERIOD_MONTHLY = 'monthly';

    private const INDONESIAN_MONTHS = [
        1 => 'Jan',
        2 => 'Feb',
        3 => 'Mar',
        4 => 'Apr',
        5 => 'Mei',
        6 => 'Jun',
        7 => 'Jul',
        8 => 'Agu',
        9 => 'Sep',
        10 => 'Okt',
        11 => 'Nov',
        12 => 'Des',
    ];

    /**
     * Build preloaded chart datasets for daily, weekly, and monthly periods.
     *
     * @return array<string, array<string, mixed>>
     */
    public function buildAllPeriods(?Carbon $referenceDate = null): array
    {
        $now = ($referenceDate ?? now())->copy();

        return [
            self::PERIOD_DAILY => $this->buildSeries(self::PERIOD_DAILY, 7, $now),
            self::PERIOD_WEEKLY => $this->buildSeries(self::PERIOD_WEEKLY, 8, $now),
            self::PERIOD_MONTHLY => $this->buildSeries(self::PERIOD_MONTHLY, 6, $now),
        ];
    }

    /**
     * Build a flexible sales series for the requested period and window size.
     *
     * @return array<string, mixed>
     */
    public function buildSeries(string $period, ?int $window = null, ?Carbon $referenceDate = null): array
    {
        $now = ($referenceDate ?? now())->copy();
        $normalizedPeriod = in_array($period, [self::PERIOD_DAILY, self::PERIOD_WEEKLY, self::PERIOD_MONTHLY], true)
            ? $period
            : self::PERIOD_DAILY;

        [$buckets, $startAt, $endAt, $resolvedWindow] = match ($normalizedPeriod) {
            self::PERIOD_WEEKLY => $this->buildWeeklyBuckets($window, $now),
            self::PERIOD_MONTHLY => $this->buildMonthlyBuckets($window, $now),
            default => $this->buildDailyBuckets($window, $now),
        };

        $orders = Order::query()
            ->whereBetween('created_at', [$startAt, $endAt])
            ->get([
                'id',
                'status',
                'subtotal',
                'delivery_fee',
                'service_fee',
                'tip_amount',
                'discount_amount',
                'total_price',
                'merchant_commission',
                'driver_commission',
                'created_at',
            ]);

        foreach ($orders as $order) {
            $createdAt = $order->created_at?->copy() ?? $now->copy();
            $bucketKey = match ($normalizedPeriod) {
                self::PERIOD_WEEKLY => $createdAt->copy()->startOfWeek()->format('Y-m-d'),
                self::PERIOD_MONTHLY => $createdAt->format('Y-m'),
                default => $createdAt->format('Y-m-d'),
            };

            if (! isset($buckets[$bucketKey])) {
                continue;
            }

            $buckets[$bucketKey]['all_orders_count']++;

            if ($order->status !== Order::STATUS_COMPLETED) {
                continue;
            }

            $platformNet = max(
                0,
                (int) $order->merchant_commission
                + (int) $order->driver_commission
                + (int) $order->service_fee
                - (int) $order->discount_amount
            );

            $buckets[$bucketKey]['orders_count']++;
            $buckets[$bucketKey]['total_sales'] += (int) $order->total_price;
            $buckets[$bucketKey]['merchant_sales'] += (int) $order->subtotal;
            $buckets[$bucketKey]['delivery_sales'] += (int) $order->delivery_fee + (int) $order->tip_amount;
            $buckets[$bucketKey]['platform_revenue'] += $platformNet;
        }

        $points = array_values($buckets);
        $seriesKeys = ['total_sales', 'merchant_sales', 'delivery_sales', 'platform_revenue'];
        $summary = [];
        $count = max(1, count($points));

        foreach ($seriesKeys as $key) {
            $values = array_column($points, $key);
            $sum = array_sum($values);
            $max = ! empty($values) ? max($values) : 0;
            $summary[$key] = [
                'total' => $sum,
                'average' => (int) round($sum / $count),
                'peak' => $max,
            ];
        }

        return [
            'period' => $normalizedPeriod,
            'window' => $resolvedWindow,
            'period_label' => match ($normalizedPeriod) {
                self::PERIOD_WEEKLY => "Per Minggu ({$resolvedWindow} Minggu Terakhir)",
                self::PERIOD_MONTHLY => "Per Bulan ({$resolvedWindow} Bulan Terakhir)",
                default => "Per Hari ({$resolvedWindow} Hari Terakhir)",
            },
            'points' => $points,
            'summary' => $summary,
            'total_completed_orders' => array_sum(array_column($points, 'orders_count')),
            'total_all_orders' => array_sum(array_column($points, 'all_orders_count')),
        ];
    }

    /**
     * @return array{0: array<string, array<string, mixed>>, 1: Carbon, 2: Carbon, 3: int}
     */
    private function buildDailyBuckets(?int $window, Carbon $now): array
    {
        $days = in_array($window, [7, 14, 30], true) ? $window : 7;
        $startAt = $now->copy()->subDays($days - 1)->startOfDay();
        $endAt = $now->copy()->endOfDay();

        $buckets = [];
        for ($i = 0; $i < $days; $i++) {
            $date = $startAt->copy()->addDays($i);
            $key = $date->format('Y-m-d');
            $monthShort = self::INDONESIAN_MONTHS[(int) $date->format('n')];

            $buckets[$key] = $this->emptyBucket(
                key: $key,
                label: $date->format('d').' '.$monthShort,
                fullLabel: $date->format('d').' '.$monthShort.' '.$date->format('Y'),
            );
        }

        return [$buckets, $startAt, $endAt, $days];
    }

    /**
     * @return array{0: array<string, array<string, mixed>>, 1: Carbon, 2: Carbon, 3: int}
     */
    private function buildWeeklyBuckets(?int $window, Carbon $now): array
    {
        $weeks = in_array($window, [4, 8, 12], true) ? $window : 8;
        $currentWeekStart = $now->copy()->startOfWeek();
        $startAt = $currentWeekStart->copy()->subWeeks($weeks - 1)->startOfDay();
        $endAt = $now->copy()->endOfWeek()->endOfDay();

        $buckets = [];
        for ($i = 0; $i < $weeks; $i++) {
            $weekStart = $startAt->copy()->addWeeks($i);
            $weekEnd = $weekStart->copy()->endOfWeek();
            $key = $weekStart->format('Y-m-d');
            $startMonth = self::INDONESIAN_MONTHS[(int) $weekStart->format('n')];
            $endMonth = self::INDONESIAN_MONTHS[(int) $weekEnd->format('n')];

            $buckets[$key] = $this->emptyBucket(
                key: $key,
                label: 'Mgg '.($i + 1).' ('.$weekStart->format('d').' '.$startMonth.')',
                fullLabel: $weekStart->format('d').' '.$startMonth.' – '.$weekEnd->format('d').' '.$endMonth.' '.$weekEnd->format('Y'),
            );
        }

        return [$buckets, $startAt, $endAt, $weeks];
    }

    /**
     * @return array{0: array<string, array<string, mixed>>, 1: Carbon, 2: Carbon, 3: int}
     */
    private function buildMonthlyBuckets(?int $window, Carbon $now): array
    {
        $months = in_array($window, [6, 12], true) ? $window : 6;
        $currentMonthStart = $now->copy()->startOfMonth();
        $startAt = $currentMonthStart->copy()->subMonths($months - 1)->startOfDay();
        $endAt = $now->copy()->endOfMonth()->endOfDay();

        $buckets = [];
        for ($i = 0; $i < $months; $i++) {
            $month = $startAt->copy()->addMonths($i);
            $key = $month->format('Y-m');
            $monthShort = self::INDONESIAN_MONTHS[(int) $month->format('n')];

            $buckets[$key] = $this->emptyBucket(
                key: $key,
                label: $monthShort.' '.$month->format('y'),
                fullLabel: $monthShort.' '.$month->format('Y'),
            );
        }

        return [$buckets, $startAt, $endAt, $months];
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyBucket(string $key, string $label, string $fullLabel): array
    {
        return [
            'key' => $key,
            'label' => $label,
            'full_label' => $fullLabel,
            'orders_count' => 0,
            'all_orders_count' => 0,
            'total_sales' => 0,
            'merchant_sales' => 0,
            'delivery_sales' => 0,
            'platform_revenue' => 0,
        ];
    }
}
