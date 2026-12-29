<?php

namespace App\Filament\Resources\Jobs\RelationManagers;

use App\Filament\Support\ReadOnlyUnlessEditable;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SourcingRelationManager extends RelationManager
{
    use ReadOnlyUnlessEditable;

    protected static string $relationship = 'publications';

    protected static ?string $title = 'Sourcing';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('channel')
                ->label('Channel')
                ->options(['career_page' => 'Career page', 'job_board' => 'Job board'])
                ->required()
                ->native(false),
            TextInput::make('board_name')->label('Board name')->maxLength(100),
            TextInput::make('external_ref')->label('External reference')->maxLength(255),
            DateTimePicker::make('published_at')->label('Published at'),
            DateTimePicker::make('unpublished_at')->label('Unpublished at'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('channel')->badge()->formatStateUsing(fn ($state) => $state === 'career_page' ? 'Career page' : 'Job board'),
                TextColumn::make('board_name')->label('Board')->placeholder('—'),
                TextColumn::make('published_at')->dateTime()->placeholder('—'),
                TextColumn::make('unpublished_at')->dateTime()->placeholder('—'),
            ])
            ->headerActions([CreateAction::make()])
            ->recordActions([DeleteAction::make()]);
    }
}
