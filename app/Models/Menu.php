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
    'stock',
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
            'stock' => 'integer',
            'options' => 'array',
        ];
    }

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function hasSufficientStock(int $qty = 1): bool
    {
        return $this->is_available && $this->stock >= $qty;
    }

    public function calculateOptionSurcharge(?array $selectedOptions): int
    {
        if (empty($selectedOptions) || empty($this->options) || ! is_array($this->options)) {
            return 0;
        }

        $surcharge = 0;
        foreach ($selectedOptions as $groupName => $choiceLabel) {
            if (! isset($this->options[$groupName]) || ! is_array($this->options[$groupName])) {
                continue;
            }
            $allowedChoices = $this->options[$groupName];
            if (! in_array($choiceLabel, $allowedChoices, true)) {
                continue;
            }
            if (preg_match('/\(\+\s*Rp\s*([0-9.]+)\)/i', (string) $choiceLabel, $matches)) {
                $surcharge += (int) str_replace('.', '', $matches[1]);
            }
        }

        return $surcharge;
    }
}
