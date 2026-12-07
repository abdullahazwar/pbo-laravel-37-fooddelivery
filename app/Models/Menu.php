<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'restaurant_id',
    'name',
    'description',
    'price',
    'category',
    'image',
    'is_available',
    'options',
])]
class Menu extends Model
{
    public const CATEGORIES = [
        'Makanan Utama',
        'Minuman',
        'Paket Hemat',
        'Camilan',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'is_available' => 'boolean',
            'options' => 'array',
        ];
    }

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }
}
