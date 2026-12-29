<?php

namespace App\Filament\Resources\Folders\RelationManagers;

use App\Filament\Resources\Candidates\CandidateResource;
use App\Filament\Resources\Folders\FolderActions;
use App\Filament\Support\CandidateBulkActions;
use App\Filament\Support\ListLayout;
use App\Filament\Support\ReadOnlyUnlessEditable;
use App\Models\Candidate;
use App\Models\User;
use App\Support\Options;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class CandidatesRelationManager extends RelationManager
{
    use ReadOnlyUnlessEditable;

    protected static string $relationship = 'candidates';

    protected static ?string $title = 'Candidates';

    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        return (string) $ownerRecord->candidates()->count();
    }

    public function table(Table $table): Table
    {
        $can = fn (string $permission) => fn (): bool => (bool) auth()->user()?->hasPermission($permission);
        $owners = fn () => User::query()->where('account_id', auth()->user()->account_id)->get()->mapWithKeys(fn (User $user) => [$user->id => $user->displayName()]);

        return ListLayout::apply($table
            ->recordTitleAttribute('full_name')
            ->modifyQueryUsing(fn ($query) => $query->with('owner'))
            ->columns([
                TextColumn::make('full_name')->label('Candidate name')->searchable(['full_name', 'email', 'phone'])->sortable()->weight('bold')->color('primary'),
                TextColumn::make('reference')->label('Candidate reference')->sortable()->placeholder('—'),
                TextColumn::make('location')->label('Candidate location')->sortable()->placeholder('—'),
                TextColumn::make('current_position')->label('Current position')->sortable()->placeholder('—'),
                TextColumn::make('current_company')->label('Current company')->sortable()->placeholder('—'),
                TextColumn::make('notice_period')->label('Notice period')->suffix(' days')->placeholder('—'),
                TextColumn::make('current_salary')->label('Current salary')->money(fn ($record) => $record->current_salary_currency ?: 'USD')->sortable()->placeholder('—'),
                TextColumn::make('expected_salary')->label('Expected salary')->money(fn ($record) => $record->expected_salary_currency ?: 'USD')->sortable()->placeholder('—'),
                TextColumn::make('owner.display_name')->label('Candidate owner')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('pivot.added_at')->label('Added')->date()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('owner_id')->label('Owner')->options($owners),
                SelectFilter::make('source')->options(Options::sources()),
                SelectFilter::make('location')->options(fn () => Candidate::query()->whereNotNull('location')->distinct()->orderBy('location')->pluck('location', 'location')),
            ])
            ->headerActions([FolderActions::addCandidates(fn () => $this->getOwnerRecord(), 'addToThisFolder')])
            ->emptyStateHeading('You do not have any candidates in this folder yet.')
            ->emptyStateActions([FolderActions::addCandidates(fn () => $this->getOwnerRecord(), 'addFirst')])
            ->recordUrl(fn (Candidate $record) => CandidateResource::getUrl('view', ['record' => $record]))
            ->recordActions([
                Action::make('viewCandidate')->label('View')->icon('heroicon-o-eye')->iconButton()
                    ->url(fn (Candidate $record) => CandidateResource::getUrl('view', ['record' => $record])),
                ActionGroup::make([
                    Action::make('remove')->authorize(fn (): bool => ! $this->isReadOnly())
                        ->label('Remove')
                        ->icon('heroicon-o-trash')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalDescription('The candidate leaves this folder but stays in your database.')
                        ->visible($can('folders.edit'))
                        ->after(fn () => $this->dispatch('folder-changed'))
                        ->action(fn (Candidate $record) => $this->getOwnerRecord()->candidates()->detach($record->id)),
                ])->icon('heroicon-o-ellipsis-vertical')->label(''),
            ], position: RecordActionsPosition::BeforeColumns)
            ->toolbarActions([
                BulkActionGroup::make([
                    ...CandidateBulkActions::make(except: $this->getOwnerRecord()->getKey()),
                    BulkAction::make('removeFromFolder')->authorize(fn (): bool => ! $this->isReadOnly())->label('Remove from folder')->icon('heroicon-o-trash')->color('danger')->visible($can('folders.edit'))
                        ->requiresConfirmation()
                        ->after(fn () => $this->dispatch('folder-changed'))
                        ->action(fn (Collection $records) => $this->getOwnerRecord()->candidates()->detach($records->modelKeys()))
                        ->deselectRecordsAfterCompletion(),
                ]),
            ]), 'candidates');
    }
}
