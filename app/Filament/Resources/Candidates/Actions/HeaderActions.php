<?php

namespace App\Filament\Resources\Candidates\Actions;

use App\Filament\Resources\Candidates\CandidateResource;
use App\Models\Candidate;
use App\Services\CandidateMerge;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Illuminate\Support\Str;

/** The menu on a candidate's profile. */
class HeaderActions
{
    private static function may(string $what): bool
    {
        return (bool) auth()->user()?->hasPermission('candidates.'.$what);
    }

    private static function others(Candidate $record, ?string $search = null): array
    {
        return Candidate::query()->whereKeyNot($record->id)
            ->when($search, fn ($query, $text) => $query->where(fn ($either) => $either->where('full_name', 'like', "%{$text}%")->orWhere('email', 'like', "%{$text}%")))
            ->orderByRaw('case when full_name = ? then 0 else 1 end', [$record->full_name])->orderBy('full_name')->limit(30)->get()
            ->mapWithKeys(fn (Candidate $other) => [$other->id => $other->full_name.' — '.($other->email ?? $other->phone ?? 'no contact').' ('.$other->reference.')'])->all();
    }

    public static function merge(): Action
    {
        return Action::make('mergeCandidate')->label('Merge')->icon('heroicon-o-arrows-right-left')
            ->authorize(fn (): bool => self::may('delete'))
            ->overlayParentActions()
            ->modalHeading(fn (Candidate $record): string => 'Merge into '.$record->full_name)
            ->modalDescription('Jobs, notes, files and history of the other record move here, and empty fields are filled. The other record is archived. This cannot be undone automatically.')
            ->schema(fn (Candidate $record): array => [
                Select::make('other')->label('Record to merge in')->required()->searchable()
                    ->options(self::others($record))
                    ->getSearchResultsUsing(fn (string $search): array => self::others($record, $search))
                    ->getOptionLabelUsing(fn ($value): ?string => Candidate::query()->find($value)?->full_name),
            ])
            ->modalSubmitActionLabel('Merge')
            ->action(function (Candidate $record, array $data) {
                app(CandidateMerge::class)->merge($record, Candidate::query()->findOrFail($data['other']));
                Notification::make()->title('Records merged')->success()->send();

                return redirect(CandidateResource::getUrl('view', ['record' => $record]));
            });
    }

    public static function archive(): Action
    {
        return Action::make('archiveCandidate')->label('Archive')->icon('heroicon-o-archive-box')->color('danger')
            ->authorize(fn (): bool => self::may('delete'))
            ->overlayParentActions()
            ->requiresConfirmation()
            ->modalDescription('An administrator can bring it back from Administration > Archived data.')
            ->action(function (Candidate $record) {
                $record->delete();
                Notification::make()->title('Candidate archived')->success()->send();

                return redirect(CandidateResource::getUrl());
            });
    }

    /** Everything we hold about this person, also useful when they ask for their data. */
    public static function export(): Action
    {
        return Action::make('exportCandidate')->label('Export')->icon('heroicon-o-arrow-down-tray')
            ->authorize(fn (): bool => self::may('export'))
            ->action(function (Candidate $record) {
                $hide = ['id', 'account_id', 'candidate_id', 'entity_type', 'entity_id', 'owner_id', 'created_by', 'uploaded_by', 'user_id', 'storage_path', 'parsed_text', 'deleted_at', 'industry_id'];
                $rows = fn (string $relation): array => $record->{$relation}()->get()->map(fn ($row) => array_filter(array_diff_key($row->attributesToArray(), array_flip($hide)), 'filled'))->values()->all();
                $data = [
                    'candidate' => array_filter(array_diff_key($record->attributesToArray(), array_flip($hide)), 'filled'),
                    'skills' => $record->skills()->pluck('name')->all(),
                    'jobs' => $record->matches()->with(['job', 'stage'])->get()->map(fn ($match) => ['job' => $match->job?->position_name, 'stage' => $match->stage?->name, 'dropped' => (bool) $match->is_dropped, 'added' => $match->created_at?->toDateString()])->all(),
                ];

                foreach (['experiences', 'educations', 'addresses', 'socialProfiles', 'dependents', 'emergencyContacts', 'smsMessages', 'attachments'] as $relation) {
                    $data[Str::snake($relation)] = $rows($relation);
                }

                return response()->streamDownload(
                    fn () => print (json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE)),
                    Str::slug($record->full_name).'-data.json', ['Content-Type' => 'application/json']);
            });
    }
}
