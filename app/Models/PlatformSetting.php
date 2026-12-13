<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Admin ki platform settings (key/value). Misal: commission_percent, payment_window_hours.
 */
class PlatformSetting extends Model
{
    protected $table = 'platform_settings';

    protected $fillable = ['key', 'value'];

    public static function get(string $key, $default = null)
    {
        try {
            $all = Cache::remember('platform_settings_all', 300, function () {
                return static::query()->pluck('value', 'key')->all();
            });
            return array_key_exists($key, $all) && $all[$key] !== null ? $all[$key] : $default;
        } catch (\Throwable $e) {
            return $default;   // migration abhi nahi chali to bhi site na tute
        }
    }

    public static function set(string $key, $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => (string) $value]);
        Cache::forget('platform_settings_all');
    }

    /** Commission % (default 10) */
    public static function commissionPercent(): float
    {
        return max(0, min(100, (float) static::get('commission_percent', 10)));
    }

    /** Tutor ke accept karne ke baad student ke paas payment ke liye kitne ghante (default 24) */
    public static function paymentWindowHours(): int
    {
        return max(1, (int) static::get('payment_window_hours', 24));
    }
}