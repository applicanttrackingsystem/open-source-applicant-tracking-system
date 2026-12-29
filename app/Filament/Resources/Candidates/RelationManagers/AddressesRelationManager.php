<?php

namespace App\Filament\Resources\Candidates\RelationManagers;

use App\Filament\Support\ReadOnlyUnlessEditable;
use App\Support\Options;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AddressesRelationManager extends RelationManager
{
    use ReadOnlyUnlessEditable;

    protected static string $relationship = 'addresses';

    protected static ?string $title = 'Addresses';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('address_type')->label('Type')->options(Options::addressTypes())->native(false),
            TextInput::make('line1')
                ->label('Address Line 1')
                ->required()
                ->maxLength(255)
                ->validationMessages(['required' => 'The Address Line 1 field is required']),
            TextInput::make('line2')->label('Address Line 2')->maxLength(255),
            TextInput::make('sub_district')->label('Sub district')->maxLength(100),
            TextInput::make('district')->label('District')->maxLength(100),
            TextInput::make('province')->label('Province')->maxLength(100),
            TextInput::make('country')->label('Country')->maxLength(100),
            TextInput::make('postcode')->label('Postcode')->maxLength(20),
            TextInput::make('landline_fax')->label('Landline / Fax')->maxLength(30),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('address_type')->label('Type')->badge()->placeholder('—'),
                TextColumn::make('line1')->label('Address Line 1'),
                TextColumn::make('line2')->label('Address Line 2')->placeholder('—'),
                TextColumn::make('district')->placeholder('—'),
                TextColumn::make('province')->placeholder('—'),
                TextColumn::make('country')->placeholder('—'),
                TextColumn::make('postcode')->placeholder('—'),
            ])
            ->headerActions([CreateAction::make()])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}
