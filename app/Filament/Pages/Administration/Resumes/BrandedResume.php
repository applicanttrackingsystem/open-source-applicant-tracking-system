<?php

namespace App\Filament\Pages\Administration\Resumes;

use App\Filament\Pages\Administration;
use App\Filament\Pages\Administration\Customization\AccountSettingPage;
use App\Filament\Support\AdministrationOnly;
use App\Models\Attachment;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;

class BrandedResume extends AccountSettingPage
{
    use AdministrationOnly;

    protected static ?string $title = 'Branded resume';

    protected static ?string $slug = 'administration/resumes/branded';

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
        return 'resume.branded';
    }

    protected function defaults(): array
    {
        return ['enabled' => false, 'logo' => null, 'watermark' => ''];
    }

    protected function fields(): array
    {
        return [
            Section::make('Branding')
                ->description('Add your logo and a watermark to resumes you share.')
                ->schema([
                    Toggle::make('enabled')->label('Use branded resumes'),
                    FileUpload::make('logo')->image()->acceptedFileTypes(Attachment::PICTURES)->disk('public')->directory('accounts/resume-logos')->visibility('public')->maxSize(2048),
                    TextInput::make('watermark')->maxLength(60)->helperText('Short text printed lightly across each page.'),
                ]),
        ];
    }
}
