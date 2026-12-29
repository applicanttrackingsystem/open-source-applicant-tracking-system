<?php

namespace App\Filament\Resources\Organizations\Schemas;

use App\Filament\Pages\Administration\Customization\OrganizationVisibility;
use App\Models\Attachment;
use App\Models\Industry;
use App\Models\Organization;
use App\Models\OrganizationStage;
use App\Models\User;
use App\Support\CustomFields;
use App\Support\Options;
use App\Support\Terminology;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class OrganizationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components(array_merge([
            Section::make('Basic details')
                ->columns(2)
                ->schema([
                    TextInput::make('name')
                        ->label('Name')
                        ->required()
                        ->maxLength(255)
                        ->validationMessages(['required' => 'The :attribute field is required']),
                    FileUpload::make('photo_path')
                        ->label('Photo')
                        ->image()->acceptedFileTypes(Attachment::PICTURES)
                        ->disk('public')
                        ->directory('organizations')
                        ->maxSize(2048),
                    TextInput::make('website')
                        ->label('Website')
                        ->url()
                        ->maxLength(255)
                        ->validationMessages(['url' => 'The :attribute field is not a valid URL']),
                    Select::make('industry_id')
                        ->label('Industry')
                        ->options(fn () => Industry::query()->orderBy('name')->pluck('name', 'id'))
                        ->searchable()
                        ->native(false),
                    TextInput::make('location')->label('Location')->maxLength(255),
                    TextInput::make('address')->label('Address')->maxLength(500),
                    RichEditor::make('description')
                        ->label('Description')
                        ->columnSpanFull(),
                ]),
            Section::make('Pipeline and access')
                ->columns(2)
                ->schema([
                    Select::make('stage_id')
                        ->label('Stage')
                        ->options(fn () => OrganizationStage::query()->orderBy('position')->pluck('name', 'id'))
                        ->default(fn () => OrganizationStage::query()->orderBy('position')->value('id'))
                        ->visible(fn () => Terminology::isAgency())
                        ->native(false),
                    Select::make('visibility')
                        ->options(fn (?Organization $record) => OrganizationVisibility::choices($record?->visibility))
                        ->default(fn () => auth()->user()?->account?->setting('organization_visibility.default', 'public'))
                        ->required()
                        ->native(false),
                    Select::make('owner_id')
                        ->label('Owner')
                        ->options(fn () => User::query()->where('account_id', auth()->user()?->account_id)->orderBy('name')->get()->mapWithKeys(fn (User $u) => [$u->id => $u->displayName()]))
                        ->default(fn () => auth()->id())
                        ->required()
                        ->searchable()
                        ->native(false),
                    Select::make('team')
                        ->label('Team')
                        ->multiple()
                        ->relationship('team', 'first_name')
                        ->getOptionLabelFromRecordUsing(fn (User $record) => $record->displayName())
                        ->preload()
                        ->searchable(),
                ]),
        ], CustomFields::section('organization')));
    }

    /**
     * Quick create: name, photo and team up front, the rest under "Advanced options".
     *
     * @return array<int, mixed>
     */
    public static function quickCreate(): array
    {
        return [
            TextInput::make('name')->label(Terminology::organization().' name')->required()->maxLength(255),
            FileUpload::make('photo_path')->label('Photo')->image()->acceptedFileTypes(Attachment::PICTURES)->disk('public')->directory('organizations')->maxSize(2048),
            Select::make('team')
                ->label('Team')
                ->multiple()
                ->options(fn () => User::query()->where('account_id', auth()->user()?->account_id)->orderBy('name')->get()->mapWithKeys(fn (User $u) => [$u->id => $u->displayName()]))
                ->searchable(),
            Section::make('Advanced options')
                ->collapsed()
                ->columns(2)
                ->schema([
                    TextInput::make('website')->label('Website')->url()->maxLength(255),
                    Select::make('industry_id')->label('Industry')->options(fn () => Industry::query()->orderBy('name')->pluck('name', 'id'))->searchable()->native(false),
                    TextInput::make('location')->label('Location')->maxLength(255),
                    TextInput::make('address')->label('Address')->maxLength(500),
                    Select::make('stage_id')
                        ->label('Stage')
                        ->options(fn () => OrganizationStage::query()->orderBy('position')->pluck('name', 'id'))
                        ->default(fn () => OrganizationStage::query()->orderBy('position')->value('id'))
                        ->visible(fn () => Terminology::isAgency())
                        ->native(false),
                    Select::make('visibility')->options(fn () => OrganizationVisibility::choices())->default(fn () => auth()->user()?->account?->setting('organization_visibility.default', 'public'))->required()->native(false),
                    Select::make('owner_id')
                        ->label('Owner')
                        ->options(fn () => User::query()->where('account_id', auth()->user()?->account_id)->orderBy('name')->get()->mapWithKeys(fn (User $u) => [$u->id => $u->displayName()]))
                        ->default(fn () => auth()->id())
                        ->required()
                        ->searchable()
                        ->native(false),
                    RichEditor::make('description')->label('Description')->columnSpanFull(),
                ]),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function createFromQuick(array $data): Organization
    {
        $team = $data['team'] ?? [];
        unset($data['team']);

        $organization = Organization::query()->create(static::mutate($data));
        $organization->team()->sync($team);

        return $organization;
    }

    public static function mutate(array $data, ?Organization $record = null): array
    {
        $data['account_id'] ??= auth()->user()->account_id;
        $data['created_by'] ??= auth()->id();
        $data['status'] = $record?->status ?? 'active';

        if (! Terminology::isAgency()) {
            $data['stage_id'] = null;
        }

        return $data;
    }
}
