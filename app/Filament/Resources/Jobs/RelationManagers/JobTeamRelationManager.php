<?php

namespace App\Filament\Resources\Jobs\RelationManagers;

use App\Filament\Support\ReadOnlyUnlessEditable;
use App\Models\User;
use App\Support\Terminology;
use Filament\Actions\AttachAction;
use Filament\Actions\DetachAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class JobTeamRelationManager extends RelationManager
{
    use ReadOnlyUnlessEditable;

    protected static string $relationship = 'team';

    protected static ?string $title = 'Team';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->heading('Job team')
            ->description(function (): string {
                $client = $this->getOwnerRecord()->organization?->team->map(fn (User $user) => $user->displayName())->implode(', ');

                return 'Members can see this job and add, move or remove its candidates. '.Terminology::organization().' team: '.($client ?: 'nobody yet').'.';
            })
            ->columns([
                TextColumn::make('name')->label('Name')->formatStateUsing(fn ($state, User $record) => $record->displayName()),
                TextColumn::make('email'),
            ])
            ->headerActions([
                AttachAction::make()
                    ->recordSelectOptionsQuery(fn ($query) => $query->where('account_id', auth()->user()->account_id))
                    ->preloadRecordSelect(),
            ])
            ->recordActions([DetachAction::make()]);
    }
}
