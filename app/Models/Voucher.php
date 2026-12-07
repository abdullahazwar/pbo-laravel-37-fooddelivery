<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'code',
    'title',
    'discount_type',
    'discount_value',
    'max_discount',
    'min_order',
    'quota',
    'used_count',
    'expires_at',
    'is_active',
])]
class Voucher extends Model
{
    public const TYPE_FIXED = 'fixed';

    public const TYPE_PERCENTAGE = 'percentage';

    protected function casts(): array
    {
        return [
            'discount_value' => 'integer',
            'max_discount' => 'integer',
            'min_order' => 'integer',
            'quota' => 'integer',
            'used_count' => 'integer',
            'expires_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function isUsableForSubtotal(int $subtotal): bool
    {
        if (! $this->is_active) {
            return false;
        }
        if ($this->used_count >= $this->quota) {
            return false;
        }
        if ($this->expires_at && $this->expires_at->isPast()) {
            return false;
        }

        return $subtotal >= $this->min_order;
    }

    public function computeDiscount(int $subtotal): int
    {
        if (! $this->isUsableForSubtotal($subtotal)) {
            return 0;
        }

        if ($this->discount_type === self::TYPE_PERCENTAGE) {
            $raw = (int) floor($subtotal * min(100, $this->discount_value) / 100);
            if ($this->max_discount !== null && $this->max_discount > 0) {
                $raw = min($raw, $this->max_discount);
            }

            return min($subtotal, $raw);
        }

        return min($subtotal, $this->discount_value);
    }
}
