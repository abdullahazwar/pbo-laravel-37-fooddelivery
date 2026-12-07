<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'order_id',
    'old_status',
    'new_status',
    'actor_role',
    'actor_id',
    'timestamp',
    'note',
])]
class OrderStatusLog extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'actor_id' => 'integer',
            'timestamp' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
