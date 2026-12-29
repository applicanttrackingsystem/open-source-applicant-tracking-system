<?php

namespace App\Filament\Career;

use App\Models\CareerPage;
use App\Services\CareerApplications;
use Filament\Support\Colors\Color;
use Filament\Support\Facades\FilamentColor;

class CareerTheme
{
    public static function apply(mixed $slug): void
    {
        $page = is_string($slug) ? CareerPage::query()->withoutGlobalScope('account')->where('slug', $slug)->first() : null;
        $color = $page ? CareerApplications::theme($page)['color'] : null;

        FilamentColor::register(['primary' => preg_match('/^#[0-9a-f]{6}$/i', (string) $color) ? Color::hex($color) : Color::Blue]);
    }
}
