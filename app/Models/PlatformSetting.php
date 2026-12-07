<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['key', 'value', 'description'])]
class PlatformSetting extends Model
{
    public static function getValue(string $key, mixed $default = null): mixed
    {
        $record = static::where('key', $key)->first();

        return $record !== null ? $record->value : $default;
    }

    public static function setValue(string $key, mixed $value, ?string $description = null): self
    {
        return static::updateOrCreate(
            ['key' => $key],
            array_filter([
                'value' => (string) $value,
                'description' => $description,
            ], fn ($v) => $v !== null)
        );
    }
}
