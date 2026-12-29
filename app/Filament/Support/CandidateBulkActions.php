<?php

namespace App\Filament\Support;

use App\Models\Candidate;
use App\Models\Folder;
use App\Models\Job;
use App\Models\Tag;
use App\Models\User;
use App\Services\MatchService;
use App\Support\Options;
use Closure;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

/**
 * What can be done to several candidates at once. Lists of placements pass a
 * closure that turns their selected rows into candidates.
 */
class CandidateBulkActions
{
    /** Fields that may be set on many candidates at once. */
    private const FIELDS = [
        'location' => 'Location',
        'current_position' => 'Current position',
        'current_company' => 'Current company',
        'current_department' => 'Current department',
        'source' => 'Source',
    ];

    /**
     * @param  (Closure(Collection): Collection)|null  $candidates
     * @param  int|null  $except  folder to leave out of "Add to Folder"
     * @return array<int, BulkAction>
     */
    public static function make(?Closure $candidates = null, ?int $except = null): array
    {
        $candidates ??= fn (Collection $records): Collection => $records;
        $can = fn (string $permission) => fn (): bool => (bool) auth()->user()?->hasPermission($permission);
        $folders = fn () => Folder::query()->visibleTo(auth()->user())->when($except, fn ($query) => $query->whereKeyNot($except));

        return [
            BulkAction::make('addToJob')->label('Add to Job')->icon('heroicon-o-briefcase')->visible($can('matches.create'))
                ->schema([Select::make('job_id')->label('Job')->options(fn () => Job::query()->orderBy('position_name')->pluck('position_name', 'id'))->searchable()->required()])
                ->action(function (Collection $records, array $data) use ($candidates): void {
                    $job = Job::query()->findOrFail($data['job_id']);

                    foreach ($candidates($records) as $candidate) {
                        try {
                            app(MatchService::class)->addToJob($candidate->id, $job);
                        } catch (ValidationException) {
                            // Already on the job.
                        }
                    }
                })->deselectRecordsAfterCompletion(),
            BulkAction::make('addToFolder')->label('Add to Folder')->icon('heroicon-o-folder-plus')->visible($can('folders.edit'))
                ->schema([Select::make('folder_id')->label('Folder')->options(fn () => $folders()->orderBy('name')->pluck('name', 'id'))->required()])
                ->action(fn (Collection $records, array $data) => $folders()->findOrFail($data['folder_id'])->candidates()->syncWithoutDetaching($candidates($records)->modelKeys()))
                ->deselectRecordsAfterCompletion(),
            BulkAction::make('owner')->label('Edit owner')->icon('heroicon-o-user')->visible($can('candidates.edit'))
                ->schema([Select::make('owner_id')->label('Owner')->options(fn () => User::query()->where('account_id', auth()->user()->account_id)->get()->mapWithKeys(fn (User $user) => [$user->id => $user->displayName()]))->required()])
                ->action(fn (Collection $records, array $data) => $candidates($records)->each(fn (Candidate $candidate) => $candidate->forceFill(['owner_id' => $data['owner_id']])->save()))
                ->deselectRecordsAfterCompletion(),
            BulkAction::make('tag')->label('Add a tag')->icon('heroicon-o-tag')->visible($can('candidates.edit'))
                ->schema([TagsInput::make('tags')->required()->suggestions(fn () => Tag::query()->where('entity_type', 'candidate')->pluck('name')->all())->nestedRecursiveRules(['max:100'])])
                ->action(function (Collection $records, array $data) use ($candidates): void {
                    $ids = array_map(fn (string $name) => Tag::query()->firstOrCreate(['account_id' => auth()->user()->account_id, 'entity_type' => 'candidate', 'name' => trim($name)])->id, $data['tags']);
                    $candidates($records)->each(fn (Candidate $candidate) => $candidate->tags()->syncWithoutDetaching($ids));
                })->deselectRecordsAfterCompletion(),
            BulkAction::make('updateField')->label('Update field')->icon('heroicon-o-pencil-square')->visible($can('candidates.edit'))
                ->schema([
                    Select::make('field')->options(self::FIELDS)->required()->live(),
                    Select::make('source_value')->label('New value')->options(Options::sources())->required()->visible(fn (Get $get) => $get('field') === 'source'),
                    TextInput::make('value')->label('New value')->required()->maxLength(255)->visible(fn (Get $get) => $get('field') !== 'source'),
                ])
                ->action(function (Collection $records, array $data) use ($candidates): void {
                    abort_unless(array_key_exists($data['field'], self::FIELDS), 422);
                    $value = $data['field'] === 'source' ? $data['source_value'] : $data['value'];
                    $candidates($records)->each(fn (Candidate $candidate) => $candidate->forceFill([$data['field'] => $value])->save());
                })->deselectRecordsAfterCompletion(),
        ];
    }
}
