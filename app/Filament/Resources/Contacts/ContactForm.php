<?php

namespace App\Filament\Resources\Contacts;

use App\Models\Attachment;
use App\Models\Organization;
use App\Support\CustomFields;
use App\Support\Options;
use App\Support\Terminology;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;

class ContactForm
{
    /** @return array<int, mixed> */
    public static function components(bool $emailRequired = false): array
    {
        return array_merge([
            FileUpload::make('photo_path')->label('Photo')
                ->image()->acceptedFileTypes(Attachment::PICTURES)
                ->avatar()
                ->disk(Attachment::DISK)
                ->visibility('private')
                ->directory('contacts')
                ->maxSize(2048),
            TextInput::make('full_name')->label('Full name')->required()->maxLength(255)
                ->live(onBlur: true)
                ->afterStateUpdated(fn ($state, $get, $set) => blank($get('display_name')) ? $set('display_name', $state) : null),
            TextInput::make('display_name')->label('Display name')->required()->maxLength(255),
            TextInput::make('email')->label('Email address')->email()->required($emailRequired)->maxLength(254),
            Select::make('organization_id')
                ->label(Terminology::organization())
                ->options(fn (): array => Organization::query()->orderBy('name')->pluck('name', 'id')->all())
                ->searchable()
                ->required()
                ->live(),
            Select::make('phone_country')->label('Phone country')->options(Options::phoneCountries())->searchable()->native(false)->placeholder('None'),
            TextInput::make('phone')->label('Phone number')->tel()->maxLength(30),
            TextInput::make('location')->label('Location')->maxLength(255),
            RichEditor::make('description')->label('Description')->columnSpanFull(),
            TextInput::make('linkedin_url')->label('LinkedIn URL')->url()->maxLength(500),
        ], CustomFields::section('contact'));
    }
}
