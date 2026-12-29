<?php

namespace App\Filament\Resources\RelationManagers;

use App\Filament\Support\ReadOnlyUnlessEditable;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class HistoryRelationManager extends RelationManager
{
    use ReadOnlyUnlessEditable;

    protected static string $relationship = 'history';

    protected static ?string $title = 'History';

    public function table(Table $table): Table
    {
        return $table
            ->heading(fn (): string => $this->getOwnerRecord()->history()->count().' actions taken')
            ->emptyStateHeading('No actions taken yet')
            ->emptyStateIcon('heroicon-o-clock')
            ->columns([
                TextColumn::make('actor.displayName')->label('By')->badge()->placeholder('System'),
                TextColumn::make('description')
                    ->label('Activity')
                    ->state(fn ($record): string => $record->description())
                    ->wrap(),
                TextColumn::make('created_at')->label('When')->since()->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->paginated([10, 25, 50]);
    }
}
