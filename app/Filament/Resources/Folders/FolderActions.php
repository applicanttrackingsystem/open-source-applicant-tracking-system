<?php

namespace App\Filament\Resources\Folders;

use App\Filament\Resources\Candidates\Actions\CreateCandidateActions;
use App\Models\Candidate;
use App\Models\Folder;
use App\Models\User;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Livewire\Component;

/** Used by the folder's header menu and by its two tabs. */
class FolderActions
{
    /** @param Closure(): Folder $folder */
    public static function addCandidates(Closure $folder, string $name = 'addCandidates'): Action
    {
        return Action::make($name)
            ->label('Add Candidates')
            ->icon('heroicon-o-user-plus')
            ->visible(fn (): bool => (bool) auth()->user()?->hasPermission('folders.edit'))
            ->modalHeading('Add Candidate')
            ->modalDescription('Pick people already in your database, or create new candidates below.')
            ->modalSubmitActionLabel('Add to folder')
            ->schema([
                Select::make('candidate_ids')
                    ->label('Search candidate')
                    ->multiple()
                    ->required()
                    ->searchable()
                    ->options(fn () => self::candidates($folder())->latest()->limit(20)->pluck('full_name', 'id'))
                    ->getSearchResultsUsing(fn (string $search) => self::candidates($folder())->where('full_name', 'like', '%'.addcslashes($search, '%_\\').'%')->limit(50)->pluck('full_name', 'id'))
                    ->getOptionLabelsUsing(fn (array $values) => Candidate::query()->whereKey($values)->pluck('full_name', 'id')),
            ])
            // Looked up again so that only this account's candidates can be filed.
            ->action(fn (array $data) => $folder()->candidates()->syncWithoutDetaching(Candidate::query()->whereKey($data['candidate_ids'])->pluck('id')->all()))
            ->after(fn (Component $livewire) => $livewire->dispatch('folder-changed'))
            ->extraModalFooterActions(CreateCandidateActions::options(folder: $folder));
    }

    /** @param Closure(): Folder $folder */
    public static function share(Closure $folder, string $name = 'share'): Action
    {
        $others = fn () => User::query()
            ->where('account_id', auth()->user()->account_id)
            ->whereNotIn('id', $folder()->shares()->pluck('users.id'))
            ->get()
            ->mapWithKeys(fn (User $user) => [$user->id => $user->displayName().' ('.$user->email.')']);

        return Action::make($name)
            ->label('Share')
            ->icon('heroicon-o-share')
            ->visible(fn (): bool => (bool) auth()->user()?->hasPermission('folders.edit'))
            ->modalHeading('Select User')
            ->modalDescription(fn () => $others()->isEmpty() ? 'Everyone in your account already has this folder. Invite new users under Administration.' : null)
            ->modalSubmitActionLabel('Share')
            ->schema([
                Select::make('user_ids')->label('Users')->multiple()->required()->options($others),
            ])
            ->after(fn (Component $livewire) => $livewire->dispatch('folder-changed'))
            ->action(function (array $data) use ($folder, $others): void {
                $ids = array_intersect(array_map('intval', $data['user_ids']), $others()->keys()->all());
                $folder()->shares()->syncWithoutDetaching($ids);
                Notification::make()->title('Folder shared')->success()->send();
            });
    }

    private static function candidates(Folder $folder)
    {
        return Candidate::query()->whereNotIn('id', $folder->candidates()->pluck('candidates.id'));
    }
}
