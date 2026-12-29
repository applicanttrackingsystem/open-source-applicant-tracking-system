<?php

namespace App\Filament\Pages\Administration\Resumes;

use App\Filament\Pages\Administration;
use App\Filament\Pages\Administration\Customization\AccountSettingPage;
use App\Filament\Support\AdministrationOnly;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Illuminate\Support\Facades\Auth;

class CustomResume extends AccountSettingPage
{
    use AdministrationOnly;

    protected static ?string $title = 'Custom resume';

    protected static ?string $slug = 'administration/resumes/new-custom-resume';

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
        return 'resume.custom';
    }

    protected function defaults(): array
    {
        return ['sections' => ['summary', 'experience', 'education', 'skills'], 'font' => 'sans', 'organization_name' => Auth::user()->account->name, 'organization_email' => '', 'organization_website' => '', 'organization_address' => ''];
    }

    protected function fields(): array
    {
        return [
            Section::make('Your details')->description('Printed at the top of the custom resume.')->columns(2)->schema([
                TextInput::make('organization_name')->label('Name')->maxLength(255),
                TextInput::make('organization_email')->label('Email')->email()->maxLength(254),
                TextInput::make('organization_website')->label('Website')->url()->maxLength(255),
                TextInput::make('organization_address')->label('Address')->maxLength(255),
            ]),
            Section::make('Layout')
                ->schema([
                    CheckboxList::make('sections')->options(['summary' => 'Summary', 'experience' => 'Experience', 'education' => 'Education', 'skills' => 'Skills', 'languages' => 'Languages', 'contact' => 'Contact details'])->columns(3),
                    Select::make('font')->options(['sans' => 'Sans serif', 'serif' => 'Serif'])->native(false),
                ]),
        ];
    }
}
