<?php

namespace App\Filament\Pages\Settings;

use App\Services\Notifier;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;

class NotificationSettings extends PersonalSettingsPage
{
    protected static ?string $title = 'Notifications';

    protected static ?string $slug = 'settings/notifications';

    protected static function preferenceKey(): string
    {
        return 'notifications';
    }

    protected function defaults(): array
    {
        return Notifier::DEFAULTS;
    }

    protected function fields(): array
    {
        $rows = ['assignments' => 'Records assigned to me', 'mentions' => 'Mentions in notes', 'stage_changes' => 'Stage changes on my jobs', 'interviews' => 'Interview answers', 'mail' => 'New email from candidates and contacts'];

        return [
            Section::make('In the app')->columns(2)->schema(
                collect($rows)->map(fn (string $label, string $key) => Toggle::make("app_{$key}")->label($label))->values()->all()
            ),
            Section::make('By email')->columns(2)->schema(
                collect($rows)->map(fn (string $label, string $key) => Toggle::make("email_{$key}")->label($label))->values()->all()
            ),
        ];
    }
}
