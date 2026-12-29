<?php

namespace App\Support;

use Illuminate\Support\Facades\Auth;

/** Settings > Preferences: how one user sees dates, times and money. */
class DisplayPreferences
{
    public static function get(string $key, ?string $default = null): ?string
    {
        return Auth::user()?->preferences['display'][$key] ?? $default;
    }

    public static function date(): string
    {
        return self::get('date_format', 'Y-m-d');
    }

    public static function dateTime(): string
    {
        return self::date().' '.self::get('time_format', 'H:i');
    }

    public static function currency(): string
    {
        return self::get('currency', 'USD');
    }
}
