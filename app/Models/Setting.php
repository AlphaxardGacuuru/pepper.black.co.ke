<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use HasFactory;

    /**
     * Values for settings that have never been saved, keyed by setting key.
     *
     * @var array<string, mixed>
     */
    public const DEFAULTS = [];

    protected $casts = [
        'value' => 'array',
    ];

    protected $fillable = [
        'key',
        'value',
    ];

    /**
     * A setting's stored value, or its default when it has never been set.
     */
    public static function valueOf(string $key, mixed $default = null): mixed
    {
        $value = static::query()->where('key', $key)->value('value');

        if ($value === null) {
            return $default ?? (self::DEFAULTS[$key] ?? null);
        }

        // value is a JSON column cast to array; scalars come back as strings
        // or numbers depending on how they were saved.
        return is_string($value) ? json_decode($value, true) ?? $value : $value;
    }
}
