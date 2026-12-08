<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'order_id',
    'payment_method',
    'amount',
    'status',
    'gateway_reference',
    'paid_at',
])]
class Payment extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_PAID = 'paid';

    public const STATUS_FAILED = 'failed';

    public const STATUS_REFUNDED = 'refunded';

    public const METHODS = [
        'antarpay' => 'Saldo AntarPay',
        'qris' => 'QRIS',
        'va_bca' => 'Virtual Account',
        'gopay' => 'GoPay',
        'ovo' => 'OVO',
        'cod' => 'Bayar di Tempat',
    ];

    public const COD_MAX_AMOUNT = 150000;

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'paid_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function methodLabel(): string
    {
        return self::METHODS[$this->payment_method] ?? strtoupper($this->payment_method);
    }
}
