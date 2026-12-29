<?php

namespace App\Filament\Support;

use Illuminate\Support\Str;

/** Initials avatar drawn locally, so names are never sent to an outside service. */
class Avatar
{
    private const COLORS = ['#1976d2', '#00796b', '#7b1fa2', '#c2185b', '#5d4037', '#455a64', '#2e7d32', '#bf360c'];

    public static function url(string $name): string
    {
        $initials = collect(preg_split('/\s+/', trim($name)) ?: [])->take(2)->map(fn ($part) => Str::upper(Str::substr($part, 0, 1)))->implode('');
        $color = self::COLORS[crc32($name) % count(self::COLORS)];
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 40 40"><rect width="40" height="40" fill="'.$color.'"/><text x="20" y="25" font-family="sans-serif" font-size="15" fill="#fff" text-anchor="middle">'.e($initials).'</text></svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
