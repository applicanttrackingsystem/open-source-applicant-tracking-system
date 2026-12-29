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
            'numbers' => 'Key numbers',
            'funnel' => 'Hiring funnel',
            'jobs' => 'Jobs chart',
            'top_performers' => 'Top performers',
            'my_activities' => 'My activities',
            'recent_actions' => 'Recent actions',
            'performance' => 'Performance chart',
            'notifications' => 'Notifications',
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
