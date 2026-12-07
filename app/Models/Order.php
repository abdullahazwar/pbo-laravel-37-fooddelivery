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
    'offered_courier_id',
    'offer_expires_at',
    'merchant_deadline_at',
    'food_ready_at',
    'picked_up_at',
    'delivered_at',
    'settled_at',
    'pickup_proof_photo',
    'delivery_proof_photo',
    'subtotal',
    'delivery_fee',
    'service_fee',
    'tip_amount',
    'discount_amount',
    'voucher_code',
    'total_price',
    'merchant_commission',
    'driver_commission',
    'escrow_status',
    'delivery_address',
    'delivery_lat',
    'delivery_lng',
    'courier_lat',
    'courier_lng',
    'recipient_phone',
    'notes',
    'reject_reason',
    'status',
])]
class Order extends Model
{
    public const STATUS_PENDING_PAYMENT = 'PENDING_PAYMENT';

    public const STATUS_PAID = 'PAID';

    public const STATUS_WAITING_MERCHANT = 'WAITING_MERCHANT';

    public const STATUS_PREPARING = 'PREPARING';

    public const STATUS_SEARCHING_DRIVER = 'SEARCHING_DRIVER';

    public const STATUS_DRIVER_ASSIGNED = 'DRIVER_ASSIGNED';

    public const STATUS_ARRIVED_AT_MERCHANT = 'ARRIVED_AT_MERCHANT';

    public const STATUS_READY_FOR_PICKUP = 'READY_FOR_PICKUP';

    public const STATUS_ON_DELIVERY = 'ON_DELIVERY';

    public const STATUS_ARRIVED_AT_CUSTOMER = 'ARRIVED_AT_CUSTOMER';

    public const STATUS_COMPLETED = 'COMPLETED';

    public const STATUS_CANCELLED_BY_USER = 'CANCELLED_BY_USER';

    public const STATUS_CANCELLED_BY_MERCHANT = 'CANCELLED_BY_MERCHANT';

    public const STATUS_CANCELLED_BY_SYSTEM = 'CANCELLED_BY_SYSTEM';

    public const STATUS_DISPUTED = 'DISPUTED';

    public const STATUS_REFUNDED = 'REFUNDED';

    // Legacy compatibility alias
    public const STATUS_CANCELLED = self::STATUS_CANCELLED_BY_SYSTEM;

    public const ESCROW_PENDING = 'pending';

    public const ESCROW_HELD = 'held';

    public const ESCROW_SETTLED = 'settled';

    public const ESCROW_REFUNDED = 'refunded';

    public const ESCROW_COD_PENDING = 'cod_pending';

    public const CANCELLED_STATUSES = [
        self::STATUS_CANCELLED_BY_USER,
        self::STATUS_CANCELLED_BY_MERCHANT,
        self::STATUS_CANCELLED_BY_SYSTEM,
        self::STATUS_REFUNDED,
    ];

    public const ACTIVE_STATUSES = [
        self::STATUS_PENDING_PAYMENT,
        self::STATUS_PAID,
        self::STATUS_WAITING_MERCHANT,
        self::STATUS_PREPARING,
        self::STATUS_SEARCHING_DRIVER,
        self::STATUS_DRIVER_ASSIGNED,
        self::STATUS_ARRIVED_AT_MERCHANT,
        self::STATUS_READY_FOR_PICKUP,
        self::STATUS_ON_DELIVERY,
        self::STATUS_ARRIVED_AT_CUSTOMER,
        self::STATUS_DISPUTED,
    ];

    public const COURIER_ACTIVE_STATUSES = [
        self::STATUS_DRIVER_ASSIGNED,
        self::STATUS_ARRIVED_AT_MERCHANT,
        self::STATUS_READY_FOR_PICKUP,
        self::STATUS_ON_DELIVERY,
        self::STATUS_ARRIVED_AT_CUSTOMER,
    ];

    public const GPS_STREAMING_STATUSES = [
        self::STATUS_DRIVER_ASSIGNED,
        self::STATUS_ARRIVED_AT_MERCHANT,
        self::STATUS_READY_FOR_PICKUP,
        self::STATUS_ON_DELIVERY,
        self::STATUS_ARRIVED_AT_CUSTOMER,
    ];

    public const CHAT_ACTIVE_STATUSES = [
        self::STATUS_DRIVER_ASSIGNED,
        self::STATUS_ARRIVED_AT_MERCHANT,
        self::STATUS_READY_FOR_PICKUP,
        self::STATUS_ON_DELIVERY,
        self::STATUS_ARRIVED_AT_CUSTOMER,
        self::STATUS_DISPUTED,
    ];

    public const STATUS_STEPS = [
        self::STATUS_PENDING_PAYMENT => 'Menunggu Pembayaran',
        self::STATUS_PAID => 'Pembayaran Diterima (Escrow)',
        self::STATUS_WAITING_MERCHANT => 'Menunggu Konfirmasi Resto',
        self::STATUS_PREPARING => 'Resto Menyiapkan Makanan',
        self::STATUS_SEARCHING_DRIVER => 'Mencari Kurir Terdekat',
        self::STATUS_DRIVER_ASSIGNED => 'Kurir Menuju Resto',
        self::STATUS_ARRIVED_AT_MERCHANT => 'Kurir Tiba di Resto',
        self::STATUS_READY_FOR_PICKUP => 'Pesanan Siap Diambil',
        self::STATUS_ON_DELIVERY => 'Kurir Menuju Pelanggan',
        self::STATUS_ARRIVED_AT_CUSTOMER => 'Kurir Tiba di Lokasi',
        self::STATUS_COMPLETED => 'Selesai & Settlement',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'integer',
            'delivery_fee' => 'integer',
            'service_fee' => 'integer',
            'tip_amount' => 'integer',
            'discount_amount' => 'integer',
            'total_price' => 'integer',
            'merchant_commission' => 'integer',
            'driver_commission' => 'integer',
            'delivery_lat' => 'float',
            'delivery_lng' => 'float',
            'courier_lat' => 'float',
            'courier_lng' => 'float',
            'offer_expires_at' => 'datetime',
            'merchant_deadline_at' => 'datetime',
            'food_ready_at' => 'datetime',
            'picked_up_at' => 'datetime',
            'delivered_at' => 'datetime',
            'settled_at' => 'datetime',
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

    public function offeredCourier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'offered_courier_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(OrderStatusLog::class)->orderBy('id');
    }

    public function dispatchOffers(): HasMany
    {
        return $this->hasMany(DriverDispatchOffer::class)->latest('id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(OrderMessage::class)->orderBy('id');
    }

    public function review(): HasOne
    {
        return $this->hasOne(OrderReview::class);
    }

    public function dispute(): HasOne
    {
        return $this->hasOne(Dispute::class)->latestOfMany();
    }

    public function disputes(): HasMany
    {
        return $this->hasMany(Dispute::class)->latest('id');
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING_PAYMENT => 'Menunggu Pembayaran',
            self::STATUS_PAID => 'Pembayaran Terverifikasi (Escrow)',
            self::STATUS_WAITING_MERCHANT => 'Menunggu Konfirmasi Resto',
            self::STATUS_PREPARING => 'Sedang Dimasak Resto',
            self::STATUS_SEARCHING_DRIVER => 'Mencari Kurir Terdekat',
            self::STATUS_DRIVER_ASSIGNED => 'Kurir Menuju Resto',
            self::STATUS_ARRIVED_AT_MERCHANT => 'Kurir Tiba di Resto',
            self::STATUS_READY_FOR_PICKUP => 'Siap Diambil Kurir',
            self::STATUS_ON_DELIVERY => 'Dalam Pengantaran ke Lokasi',
            self::STATUS_ARRIVED_AT_CUSTOMER => 'Kurir Tiba di Lokasi Pelanggan',
            self::STATUS_COMPLETED => 'Selesai',
            self::STATUS_CANCELLED_BY_USER => 'Dibatalkan Pelanggan',
            self::STATUS_CANCELLED_BY_MERCHANT => 'Ditolak / Batal Resto',
            self::STATUS_CANCELLED_BY_SYSTEM => 'Batal Otomatis (Sistem)',
            self::STATUS_DISPUTED => 'Dalam Sengketa (Dispute)',
            self::STATUS_REFUNDED => 'Dana Dikembalikan (Refunded)',
            default => ucfirst(strtolower(str_replace('_', ' ', $this->status))),
        };
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            self::STATUS_COMPLETED => 'bg-emerald-100 text-emerald-700',
            self::STATUS_CANCELLED_BY_USER,
            self::STATUS_CANCELLED_BY_MERCHANT,
            self::STATUS_CANCELLED_BY_SYSTEM,
            self::STATUS_REFUNDED => 'bg-red-100 text-red-700',
            self::STATUS_DISPUTED => 'bg-purple-100 text-purple-800',
            self::STATUS_PENDING_PAYMENT => 'bg-amber-100 text-amber-800',
            default => 'bg-orange-100 text-orange-700',
        };
    }

    public function isActive(): bool
    {
        return in_array($this->status, self::ACTIVE_STATUSES, true);
    }

    public function isCancelled(): bool
    {
        return in_array($this->status, self::CANCELLED_STATUSES, true);
    }

    public function isChatOpen(): bool
    {
        return $this->courier_id !== null
            && in_array($this->status, self::CHAT_ACTIVE_STATUSES, true);
    }

    public function isStreamingGps(): bool
    {
        return $this->courier_id !== null
            && in_array($this->status, self::GPS_STREAMING_STATUSES, true);
    }
}
