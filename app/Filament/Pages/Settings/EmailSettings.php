<?php

namespace App\Filament\Pages\Settings;

use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;

class EmailSettings extends PersonalSettingsPage
{
    protected static ?string $title = 'Email settings';

    protected static ?string $slug = 'settings/email-settings';

    protected static function preferenceKey(): string
    {
        return 'email';
    }

    protected function defaults(): array
    {
        return ['sender_name' => '', 'signature' => '', 'copy_me' => false];
    }

    protected function fields(): array
    {
        return [
            Section::make('Sending')
                ->description('Defaults used when you email candidates and contacts. Shared templates are managed under Administration > Email templates.')
                ->schema([
                    TextInput::make('sender_name')->label('Sender name')->maxLength(120),
                    Toggle::make('copy_me')->label('Send me a copy of every email I send'),
                    RichEditor::make('signature')->label('Signature')->toolbarButtons(['bold', 'italic', 'link', 'undo', 'redo']),
                ]),
        ];
    }
}
