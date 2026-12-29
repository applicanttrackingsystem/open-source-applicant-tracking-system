<?php

namespace App\Filament\Pages\Settings;

use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Section;

class Preferences extends PersonalSettingsPage
{
    protected static ?string $title = 'Preferences';

    protected static ?string $slug = 'settings/preferences';

    protected static function preferenceKey(): string
    {
        return 'display';
    }

    protected function defaults(): array
    {
        return ['currency' => 'USD', 'date_format' => 'Y-m-d', 'time_format' => 'H:i', 'timezone' => config('app.timezone')];
    }

    protected function fields(): array
    {
        return [
            Section::make('Display')
                ->description('How dates and times appear for you. The currency is preselected on new jobs.')
                ->columns(2)
                ->schema([
                    Select::make('currency')->options(['USD' => 'US dollar', 'EUR' => 'Euro', 'GBP' => 'Pound', 'INR' => 'Rupee', 'AED' => 'Dirham', 'SGD' => 'Singapore dollar'])->required(),
                    Select::make('timezone')->options(array_combine(\DateTimeZone::listIdentifiers(), \DateTimeZone::listIdentifiers()))->searchable()->required(),
                    Select::make('date_format')->options(['Y-m-d' => '2026-12-31', 'd/m/Y' => '31/12/2026', 'm/d/Y' => '12/31/2026', 'd M Y' => '31 Dec 2026'])->required(),
                    Select::make('time_format')->options(['H:i' => '24-hour (18:30)', 'g:i A' => '12-hour (6:30 PM)'])->required(),
                ]),
        ];
    }
}
