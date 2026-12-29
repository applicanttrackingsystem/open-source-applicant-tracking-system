<?php

namespace App\Filament\Resources\Organizations\RelationManagers;

use App\Enums\GuestStatus;
use App\Filament\Resources\Contacts\ContactResource;
use App\Filament\Support\ReadOnlyUnlessEditable;
use App\Support\Options;
use Filament\Actions\Action;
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

class GuestsRelationManager extends RelationManager
{
    use ReadOnlyUnlessEditable;

    protected static string $relationship = 'guests';

    protected static ?string $title = 'Guests';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('full_name')->label('Full name')->required()->maxLength(225),
            TextInput::make('display_name')->label('Display name')->required()->maxLength(225),
            TextInput::make('email')->email()->required()->maxLength(254),
            TextInput::make('phone')->tel()->maxLength(30),
            TextInput::make('location')->maxLength(225),
            Select::make('email_consent')->options(Options::consents())->default('pending')->native(false),
            TextInput::make('linkedin_url')->url()->maxLength(500),
            Textarea::make('description')->rows(3)->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('full_name')
            ->columns([
                TextColumn::make('full_name')->label('Guest')->weight('bold'),
                TextColumn::make('email'),
                TextColumn::make('guest_status')
                    ->badge()
                    ->formatStateUsing(fn (GuestStatus|string|null $state) => $state instanceof GuestStatus ? $state->label() : (string) $state)
                    ->color(fn (GuestStatus|string|null $state) => $state instanceof GuestStatus ? $state->color() : 'gray'),
                TextColumn::make('guest_access_count')->counts('guestAccess')->label('Job access'),
            ])
            ->headerActions([
                CreateAction::make()->label('Create guest')->mutateFormDataUsing(function (array $data): array {
                    $data['account_id'] = auth()->user()->account_id;
                    $data['created_by'] = auth()->id();
                    $data['owner_id'] ??= auth()->id();
                    $data['display_name'] ??= $data['full_name'];
                    $data['guest_status'] = 'invited';

                    return $data;
                }),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
                Action::make('contact')
                    ->label('View contact')
                    ->url(fn ($record) => ContactResource::getUrl('view', ['record' => $record])),
            ]);
    }
}
