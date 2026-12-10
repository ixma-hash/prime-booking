<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    public const DEFAULTS = [
        'business_name' => 'Prime Booking',
        'business_tagline' => 'Barbería & Grooming',
        'business_address' => 'Av. Principal 123, Ciudad',
        'business_phone' => '+52 555 000 0000',
        'whatsapp_number' => '',
        'booking_lead_minutes' => '60',
        'auto_confirm' => '1',
        'auto_complete' => '1',
        'max_days_ahead' => '60',
    ];

    public static function get(string $key, ?string $default = null): ?string
    {
        $value = Cache::rememberForever("setting.{$key}", function () use ($key) {
            return static::query()->where('key', $key)->value('value');
        });

        return $value ?? $default ?? (self::DEFAULTS[$key] ?? null);
    }

    public static function set(string $key, ?string $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::forget("setting.{$key}");
    }

    public static function allSettings(): array
    {
        $values = static::query()->pluck('value', 'key')->toArray();

        return array_merge(self::DEFAULTS, $values);
    }
}
