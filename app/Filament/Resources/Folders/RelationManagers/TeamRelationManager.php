<?php

namespace App\Filament\Resources\Folders\RelationManagers;

use App\Filament\Resources\Folders\FolderActions;
use App\Filament\Support\ReadOnlyUnlessEditable;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class TeamRelationManager extends RelationManager
{
    use ReadOnlyUnlessEditable;

    protected static string $relationship = 'shares';

    protected static ?string $title = 'Team';

    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        return (string) $ownerRecord->shares()->count();
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('display_name')->label('Name')->state(fn (User $record) => $record->displayName())->weight('bold'),
                TextColumn::make('email'),
                TextColumn::make('role')->label('')->badge()->state(fn (User $record) => $record->id === $this->getOwnerRecord()->owner_id ? 'Owner' : null),
            ])
            ->headerActions([FolderActions::share(fn () => $this->getOwnerRecord())])
            ->recordActions([
                Action::make('removeMember')->authorize(fn (): bool => ! $this->isReadOnly())
                    ->label('Delete')
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (User $record): bool => $record->id !== $this->getOwnerRecord()->owner_id && (bool) auth()->user()?->hasPermission('folders.edit'))
                    ->after(fn () => $this->dispatch('folder-changed'))
                    ->action(fn (User $record) => $this->getOwnerRecord()->shares()->detach($record->id)),
            ]);
    }
}
