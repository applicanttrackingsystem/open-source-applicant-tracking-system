<?php

namespace App\Filament\Pages\Administration\Customization;

use App\Filament\Support\AdministrationOnly;
use App\Support\Options;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;

class GuestVisibility extends AccountSettingPage
{
    use AdministrationOnly;

    protected static ?string $title = 'Guest defaults';

    protected static ?string $slug = 'administration/customization/contacts-and-guests/guests-default-information-visibility';

    protected function settingPath(): string
    {
        return 'guest_defaults';
    }

    protected function defaults(): array
    {
        return ['access_level' => array_key_first(Options::guestAccessLevels()), 'can_see_notes' => false, 'can_see_attachments' => false];
    }

    protected function fields(): array
    {
        return [
            Section::make('When a job is shared with a guest')
                ->description('These choices are pre-filled each time you share a job; you can change them per guest.')
                ->schema([
                    Select::make('access_level')->options(Options::guestAccessLevels())->required()->native(false),
                    Toggle::make('can_see_notes')->label('Can see notes'),
                    Toggle::make('can_see_attachments')->label('Can see attachments'),
                ]),
        ];
    }
}
