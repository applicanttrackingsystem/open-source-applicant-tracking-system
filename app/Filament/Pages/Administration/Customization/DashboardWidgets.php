<?php

namespace App\Filament\Pages\Administration\Customization;

use App\Filament\Support\AdministrationOnly;
use Filament\Forms\Components\CheckboxList;
use Filament\Schemas\Components\Section;

class DashboardWidgets extends AccountSettingPage
{
    use AdministrationOnly;

    protected static ?string $title = 'Dashboard widgets';

    protected static ?string $slug = 'administration/customization/dashboard/widgets';

    /**
     * @return array<string, string>
     */
    public static function catalog(): array
    {
        return [
            'notifications' => 'Notifications',
            'top_performers' => 'Top performers',
            'recent_actions' => 'Recent actions',
            'my_activities' => 'My activities',
            'performance' => 'Performance chart',
            'jobs' => 'Jobs chart',
        ];
    }

    protected function settingPath(): string
    {
        return 'dashboard';
    }

    protected function defaults(): array
    {
        return ['widgets' => array_keys(static::catalog())];
    }

    protected function fields(): array
    {
        return [
            Section::make('Widgets on Home')
                ->description('Untick a widget to remove it from everyone\'s Home page.')
                ->schema([CheckboxList::make('widgets')->options(static::catalog())->columns(['default' => 1, 'md' => 3])]),
        ];
    }
}
