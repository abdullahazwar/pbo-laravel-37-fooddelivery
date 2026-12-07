<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'order_id',
    'reporter_id',
    'category',
    'description',
    'evidence_photo',
    'status',
    'previous_order_status',
    'admin_id',
    'admin_note',
    'resolved_at',
])]
class Dispute extends Model
{
    public const STATUS_OPEN = 'OPEN';

    public const STATUS_RESOLVED_REFUND = 'RESOLVED_REFUND';

    public const STATUS_RESOLVED_RELEASE = 'RESOLVED_RELEASE';

    protected function casts(): array
    {
        return [
            'resolved_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }
}
