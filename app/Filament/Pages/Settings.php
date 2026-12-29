<?php

namespace App\Filament\Pages;

use App\Filament\Pages\Administration\AccountSettings;
use App\Filament\Pages\Settings\AiAssistants;
use App\Filament\Pages\Settings\EmailSettings;
use App\Filament\Pages\Settings\Integrations;
use App\Filament\Pages\Settings\NotificationSettings;
use App\Filament\Pages\Settings\Preferences;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;

class Settings extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static string|\UnitEnum|null $navigationGroup = 'Setup & Insights';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Settings';

    protected static ?string $title = 'Settings';

    protected static ?string $slug = 'settings';

    public function getBreadcrumbs(): array
    {
        return [];
    }

    public function content(Schema $schema): Schema
    {
        $tiles = [
            ['Profile', 'Your name, email, password and photo.', 'heroicon-o-user-circle', Filament::getProfileUrl()],
            ['Preferences', 'Currency, time zone, date and time format.', 'heroicon-o-adjustments-horizontal', Preferences::getUrl()],
            ['Notifications', 'Choose what reaches you in the app and by email.', 'heroicon-o-bell', NotificationSettings::getUrl()],
            ['Email settings', 'Sender name, signature and copies.', 'heroicon-o-envelope', EmailSettings::getUrl()],
            ['Integrations', 'Your calendar and email connections.', 'heroicon-o-puzzle-piece', Integrations::getUrl()],
            ...(AiAssistants::canAccess() ? [['AI assistants (MCP)', 'Let Claude or another assistant look things up here.', 'heroicon-o-cpu-chip', AiAssistants::getUrl()]] : []),
            ['Two-factor authentication', 'Protect sign-in with an authenticator app.', 'heroicon-o-shield-check', Filament::getProfileUrl()],
            ...(Administration::canAccess() ? [
                ['Account details', 'Company or agency name, logo, language and terminology.', 'heroicon-o-building-office', AccountSettings::getUrl()],
                ['Administration', 'Users, roles, groups, data and customization.', 'heroicon-o-cog-6-tooth', Administration::getUrl()],
            ] : []),
        ];

        return $schema->components([
            Text::make('Personal and workspace preferences.'),
            Grid::make(['default' => 1, 'md' => 2])->schema(
                collect($tiles)->map(fn (array $tile) => Section::make($tile[0])
                    ->description($tile[1])
                    ->icon($tile[2])
                    ->schema([
                        Actions::make([
                            Action::make(Str::slug($tile[0]))->label('Open')->url($tile[3])->button(),
                        ])->fullWidth(),
                    ])
                )->all()
            ),
        ]);
    }
}
