<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'journal_id',
    'wallet_id',
    'order_id',
    'direction',
    'entry_type',
    'amount',
    'balance_before',
    'balance_after',
    'description',
    'actor_id',
    'created_at',
])]
class WalletLedger extends Model
{
    public $timestamps = false;

    public const DIRECTION_CREDIT = 'CREDIT';

    public const DIRECTION_DEBIT = 'DEBIT';

    public const TYPE_TOPUP = 'TOPUP';

    public const TYPE_ESCROW_HOLD = 'ESCROW_HOLD';

    public const TYPE_ESCROW_RELEASE = 'ESCROW_RELEASE';

    public const TYPE_MERCHANT_PAYOUT = 'MERCHANT_PAYOUT';

    public const TYPE_COURIER_PAYOUT = 'COURIER_PAYOUT';

    public const TYPE_PLATFORM_COMMISSION = 'PLATFORM_COMMISSION';

    public const TYPE_PROMO_SUBSIDY = 'PROMO_SUBSIDY';

    public const TYPE_ESCROW_REFUND = 'ESCROW_REFUND';

    public const TYPE_DISPUTE_CLAWBACK = 'DISPUTE_CLAWBACK';

    public const TYPE_WITHDRAWAL = 'WITHDRAWAL';

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'balance_before' => 'integer',
            'balance_after' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
