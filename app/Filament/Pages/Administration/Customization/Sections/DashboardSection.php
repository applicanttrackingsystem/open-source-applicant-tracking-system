<?php

namespace App\Filament\Pages\Administration\Customization\Sections;

use App\Filament\Pages\Administration\Customization\DashboardWidgets;
use App\Filament\Support\AdministrationOnly;

class DashboardSection extends CustomizationSection
{
    use AdministrationOnly;

    protected static ?string $title = 'Dashboard';

    protected static ?string $slug = 'administration/customization/dashboard';

    protected function intro(): string
    {
        return 'Choose which widgets appear on Home.';
    }

    protected function links(): array
    {
        return [
            ['Dashboard widgets', 'Show or hide each widget on Home.', 'heroicon-o-squares-2x2', DashboardWidgets::getUrl()],
        ];
    }
}
