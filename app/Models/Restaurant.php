<?php

namespace App\Models;

use App\Interfaces\DeliveryFeeCalculatorInterface;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id',
    'name',
    'slug',
    'category',
    'description',
    'address',
    'phone',
    'latitude',
    'longitude',
    'cover_image',
    'rating',
    'open_time',
    'close_time',
    'is_open',
    'is_verified',
])]
class Restaurant extends Model
{
    public const CATEGORIES = [
        'Nasi & Lauk',
        'Ayam & Bebek',
        'Mie & Bakso',
        'Minuman & Kopi',
        'Camilan',
        'Makanan Sehat',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'rating' => 'float',
            'is_open' => 'boolean',
            'is_verified' => 'boolean',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function menus(): HasMany
    {
        return $this->hasMany(Menu::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function distanceKmFrom(float $lat, float $lng): float
    {
        $earthRadius = 6371.0;
        $dLat = deg2rad($this->latitude - $lat);
        $dLng = deg2rad($this->longitude - $lng);

        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat)) * cos(deg2rad($this->latitude))
            * sin($dLng / 2) * sin($dLng / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return round($earthRadius * $c, 1);
    }

    public function estimateDeliveryFee(float $distanceKm): int
    {
        return app(DeliveryFeeCalculatorInterface::class)->estimate($distanceKm);
    }

    public function isWithinOperatingHours(?CarbonInterface $at = null): bool
    {
        $open = trim((string) $this->open_time);
        $close = trim((string) $this->close_time);
        if ($open === '' || $close === '') {
            return true;
        }

        $current = ($at ?? now())->format('H:i');
        if ($open <= $close) {
            return $current >= $open && $current <= $close;
        }

        return $current >= $open || $current <= $close;
    }

    public function isAcceptingOrders(?CarbonInterface $at = null): bool
    {
        if (! $this->is_open || ! $this->is_verified) {
            return false;
        }

        if (config('delivery.enforce_operating_hours', false)) {
            return $this->isWithinOperatingHours($at);
        }

        return true;
    }

    public function estimateMinutes(float $distanceKm): string
    {
        $min = 12 + (int) round($distanceKm * 4);
        $max = $min + 10;

        return "{$min}-{$max} mnt";
    }
}
