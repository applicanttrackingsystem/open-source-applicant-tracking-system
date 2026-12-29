<?php

namespace App\Filament\Resources\Candidates\RelationManagers;

use App\Filament\Support\ReadOnlyUnlessEditable;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class EmergencyContactsRelationManager extends RelationManager
{
    use ReadOnlyUnlessEditable;

    protected static string $relationship = 'emergencyContacts';

    protected static ?string $title = 'Emergency contacts';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')
                ->label('Name')
                ->required()
                ->maxLength(255)
                ->validationMessages(['required' => 'The Name field is required']),
            TextInput::make('relationship')->label('Relationship')->maxLength(100),
            TextInput::make('mobile_number')->label('Mobile number')->tel()->maxLength(30),
            TextInput::make('office_number')->label('Office number')->tel()->maxLength(30),
            TextInput::make('landline_number')->label('Landline number')->tel()->maxLength(30),
            TextInput::make('email')
                ->label('Email')
                ->email()
                ->maxLength(254)
                ->validationMessages(['email' => 'The Email field must be a valid email']),
            TextInput::make('address')->label('Address')->maxLength(255),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name')->weight('bold'),
                TextColumn::make('relationship')->placeholder('—'),
                TextColumn::make('mobile_number')->label('Mobile')->placeholder('—'),
                TextColumn::make('email')->placeholder('—'),
            ])
            ->headerActions([CreateAction::make()])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}
