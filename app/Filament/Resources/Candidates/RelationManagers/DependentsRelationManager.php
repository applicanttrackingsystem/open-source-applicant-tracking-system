<?php

namespace App\Filament\Resources\Candidates\RelationManagers;

use App\Filament\Support\ReadOnlyUnlessEditable;
use App\Support\Options;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class DependentsRelationManager extends RelationManager
{
    use ReadOnlyUnlessEditable;

    protected static string $relationship = 'dependents';

    protected static ?string $title = 'Dependents';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')
                ->label('Name')
                ->required()
                ->maxLength(255)
                ->validationMessages(['required' => 'The Name field is required']),
            TextInput::make('relationship')
                ->label('Relationship')
                ->required()
                ->maxLength(100)
                ->validationMessages(['required' => 'The Relationship field is required']),
            Select::make('gender')->options(Options::genderOptions())->native(false),
            DatePicker::make('birthdate')->label('Birthdate'),
            TextInput::make('mobile_number')->label('Mobile number')->tel()->maxLength(30),
            TextInput::make('address')->label('Address')->maxLength(255),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name')->weight('bold'),
                TextColumn::make('relationship'),
                TextColumn::make('gender')->placeholder('—'),
                TextColumn::make('birthdate')->date()->placeholder('—'),
                TextColumn::make('mobile_number')->label('Mobile')->placeholder('—'),
            ])
            ->headerActions([CreateAction::make()])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}
