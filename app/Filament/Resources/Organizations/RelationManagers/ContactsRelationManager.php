<?php

namespace App\Filament\Resources\Organizations\RelationManagers;

use App\Filament\Support\ReadOnlyUnlessEditable;
use App\Models\User;
use App\Support\Options;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ContactsRelationManager extends RelationManager
{
    use ReadOnlyUnlessEditable;

    protected static string $relationship = 'contacts';

    protected static ?string $title = 'Contacts';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('full_name')
                ->label('Full name')
                ->required()
                ->maxLength(255)
                ->validationMessages(['required' => 'The Full name field is required']),
            TextInput::make('display_name')
                ->label('Display name')
                ->maxLength(225),
            TextInput::make('email')
                ->label('Email')
                ->email()
                ->maxLength(254)
                ->validationMessages(['email' => 'The Email field must be a valid email']),
            TextInput::make('phone')->label('Phone')->tel()->maxLength(30),
            TextInput::make('location')->label('Location')->maxLength(255),
            Select::make('gender')->options(Options::genderOptions())->native(false),
            TextInput::make('linkedin_url')->label('LinkedIn URL')->url(),
            Textarea::make('description')->label('Description')->rows(3)->columnSpanFull(),
            Select::make('email_consent')->label('Email consent')->options(Options::consents())->default('pending')->native(false),
            Select::make('owner_id')
                ->label('Owner')
                ->options(fn () => User::query()->where('account_id', auth()->user()?->account_id)->get()->mapWithKeys(fn (User $u) => [$u->id => $u->displayName()]))
                ->default(fn () => auth()->id())
                ->required()
                ->native(false),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('full_name')
            ->columns([
                TextColumn::make('full_name')->label('Name')->searchable()->weight('bold'),
                TextColumn::make('display_name')->label('Display name')->toggleable(),
                TextColumn::make('email')->searchable(),
                TextColumn::make('phone')->placeholder('—'),
                TextColumn::make('guest_status')->badge()->formatStateUsing(fn ($state) => $state?->label() ?? '—')->color(fn ($state) => $state?->color() ?? 'gray'),
                TextColumn::make('owner.display_name')->label('Owner')->placeholder('—'),
            ])
            ->headerActions([
                CreateAction::make()->mutateFormDataUsing(function (array $data, RelationManager $livewire) {
                    $data['account_id'] = auth()->user()->account_id;
                    $data['created_by'] = auth()->id();
                    $data['owner_id'] ??= auth()->id();
                    $data['display_name'] = $data['display_name'] ?? $data['full_name'];

                    return $data;
                }),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
