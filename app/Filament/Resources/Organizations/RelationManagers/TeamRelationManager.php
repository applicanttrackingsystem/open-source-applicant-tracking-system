<?php

namespace App\Filament\Resources\Organizations\RelationManagers;

use App\Filament\Support\ReadOnlyUnlessEditable;
use App\Models\User;
use Filament\Actions\AttachAction;
use Filament\Actions\DetachAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TeamRelationManager extends RelationManager
{
    use ReadOnlyUnlessEditable;

    protected static string $relationship = 'team';

    protected static ?string $title = 'Team';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name')->label('Name')->formatStateUsing(fn ($state, User $record) => $record->displayName()),
                TextColumn::make('email'),
                TextColumn::make('last_login_at')->dateTime()->placeholder('Never')->label('Last login'),
            ])
            ->headerActions([
                AttachAction::make()
                    ->recordSelectOptionsQuery(fn ($query) => $query->where('account_id', auth()->user()->account_id))
                    ->preloadRecordSelect(),
            ])
            ->recordActions([
                DetachAction::make(),
            ]);
    }
}
