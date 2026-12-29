<?php

namespace App\Filament\Resources\Folders\Tables;

use App\Filament\Resources\Folders\FolderResource;
use App\Filament\Support\ListLayout;
use App\Models\Folder;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class FoldersTable
{
    private static function createAction(): CreateAction
    {
        return CreateAction::make()
            ->label('Create folder')
            ->icon('heroicon-o-plus')
            ->modalHeading('Create Folder')
            ->modalWidth('lg')
            ->modalSubmitActionLabel('Continue')
            ->createAnother(false)
            ->mutateDataUsing(fn (array $data): array => $data + ['owner_id' => auth()->id(), 'account_id' => auth()->user()->account_id]);
    }

    public static function configure(Table $table): Table
    {
        return ListLayout::apply($table
            ->heading('All Folders')
            ->modifyQueryUsing(fn ($query) => $query->with(['owner', 'shares'])->withCount('candidates'))
            ->columns([
                IconColumn::make('is_favorite')
                    ->label('')
                    ->state(fn (Folder $record): bool => (bool) $record->shares->firstWhere('id', auth()->id())?->pivot?->is_favorite)
                    ->icon(fn (bool $state): Heroicon => $state ? Heroicon::Star : Heroicon::OutlinedStar)
                    ->color(fn (bool $state): string => $state ? 'warning' : 'gray')
                    ->action(function (Folder $record): void {
                        $current = (bool) $record->shares->firstWhere('id', auth()->id())?->pivot?->is_favorite;
                        $record->shares()->syncWithoutDetaching([auth()->id() => ['is_favorite' => ! $current]]);
                    })
                    ->width('3rem'),
                TextColumn::make('name')
                    ->label('Folder name')
                    ->searchable()
                    ->sortable()
                    ->color('primary')
                    ->description(fn (Folder $record): string => $record->candidates_count.' '.str('Candidate')->plural($record->candidates_count)),
                TextColumn::make('owner.name')
                    ->label('Owner')
                    ->icon('heroicon-o-user-circle')
                    ->color('primary')
                    ->state(fn (Folder $record): string => $record->owner?->displayName() ?? '—'),
                TextColumn::make('shared_to')
                    ->label('Shared to')
                    ->icon('heroicon-o-user-circle')
                    ->color('primary')
                    ->state(fn (Folder $record): string => $record->shares->isEmpty()
                        ? ($record->owner?->displayName() ?? '—')
                        : $record->shares->map(fn ($user): string => $user->displayName())->implode(', ')),
            ])
            ->defaultSort('name')
            ->searchPlaceholder('Search')
            ->recordUrl(fn (Folder $record): string => FolderResource::getUrl('view', ['record' => $record]))
            ->headerActions([
                self::createAction(),
            ])
            ->emptyStateIcon('heroicon-o-folder')
            ->emptyStateHeading('You have not created any folders yet')
            ->emptyStateDescription('Folders organise candidates in your database, and you can share them with your team.')
            ->emptyStateActions([self::createAction()])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),
                    DeleteAction::make(),
                ])->icon('heroicon-o-ellipsis-vertical')->label(''),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]), 'folders');
    }
}
