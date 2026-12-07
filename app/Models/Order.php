<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'order_code',
    'customer_id',
    'restaurant_id',
    'courier_id',
    'subtotal',
    'delivery_fee',
    'service_fee',
    'total_price',
    'delivery_address',
    'delivery_lat',
    'delivery_lng',
    'recipient_phone',
    'notes',
    'reject_reason',
    'status',
])]
class Order extends Model
{
    public const STATUS_PENDING_PAYMENT = 'pending_payment';
    public const STATUS_WAITING_MERCHANT = 'waiting_merchant';
    public const STATUS_PREPARING = 'preparing';
    public const STATUS_DRIVER_ASSIGNED = 'driver_assigned';
    public const STATUS_ON_DELIVERY = 'on_delivery';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';

    public const ACTIVE_STATUSES = [
        self::STATUS_PENDING_PAYMENT,
        self::STATUS_WAITING_MERCHANT,
        self::STATUS_PREPARING,
        self::STATUS_DRIVER_ASSIGNED,
        self::STATUS_ON_DELIVERY,
    ];

    public const STATUS_STEPS = [
        self::STATUS_PENDING_PAYMENT => 'Menunggu Pembayaran',
        self::STATUS_WAITING_MERCHANT => 'Menunggu Konfirmasi Restoran',
        self::STATUS_PREPARING => 'Sedang Disiapkan',
        self::STATUS_DRIVER_ASSIGNED => 'Kurir Menuju Restoran',
        self::STATUS_ON_DELIVERY => 'Dalam Pengantaran',
        self::STATUS_COMPLETED => 'Selesai',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'integer',
            'delivery_fee' => 'integer',
            'service_fee' => 'integer',
            'total_price' => 'integer',
            'delivery_lat' => 'float',
            'delivery_lng' => 'float',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function courier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'courier_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING_PAYMENT => 'Menunggu Pembayaran',
            self::STATUS_WAITING_MERCHANT => 'Menunggu Konfirmasi Restoran',
            self::STATUS_PREPARING => 'Sedang Disiapkan',
            self::STATUS_DRIVER_ASSIGNED => 'Kurir Menuju Restoran',
            self::STATUS_ON_DELIVERY => 'Dalam Pengantaran',
            self::STATUS_COMPLETED => 'Selesai',
            self::STATUS_CANCELLED => 'Dibatalkan',
            default => ucfirst($this->status),
        };
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            self::STATUS_COMPLETED => 'bg-emerald-100 text-emerald-700',
            self::STATUS_CANCELLED => 'bg-red-100 text-red-700',
            self::STATUS_PENDING_PAYMENT => 'bg-amber-100 text-amber-800',
            default => 'bg-orange-100 text-orange-700',
        };
    }

    public function isActive(): bool
    {
        return in_array($this->status, self::ACTIVE_STATUSES, true);
    }
}
