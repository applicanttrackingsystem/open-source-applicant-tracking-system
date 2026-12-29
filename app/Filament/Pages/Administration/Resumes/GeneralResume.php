<?php

namespace App\Filament\Pages\Administration\Resumes;

use App\Filament\Pages\Administration;
use App\Filament\Pages\Administration\Customization\AccountSettingPage;
use App\Filament\Support\AdministrationOnly;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;

class GeneralResume extends AccountSettingPage
{
    use AdministrationOnly;

    protected static ?string $title = 'General resume';

    protected static ?string $slug = 'administration/resumes/general';

    protected static function parentUrl(): string
    {
        return Administration::getUrl();
    }

    protected static function parentLabel(): string
    {
        return 'Administration';
    }

    protected function settingPath(): string
    {
        return 'resume.general';
    }

    protected function defaults(): array
    {
        return ['guest_version' => 'original', 'show_contact_details' => true];
    }

    protected function fields(): array
    {
        return [
            Section::make('Resume shown to guests')
                ->schema([
                    Select::make('guest_version')->label('Version')->options(['original' => 'Original resume', 'branded' => 'Branded resume', 'custom' => 'Custom resume'])->required()->native(false),
                    Toggle::make('show_contact_details')->label('Show candidate contact details'),
                ]),
        ];
    }
}
