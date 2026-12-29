<?php

namespace App\Services;

use App\Models\Candidate;
use App\Models\Job;
use App\Models\JobMatch;
use App\Models\Organization;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** What the API and the AI-assistant connection may read, and in what shape. */
class ApiRecords
{
    /** type => [permission, model] */
    private const TYPES = [
        'candidates' => ['candidates.view', Candidate::class],
        'jobs' => ['jobs.view', Job::class],
        'clients' => ['organizations.view', Organization::class],
        'matches' => ['matches.view', JobMatch::class],
    ];

    public static function query(string $type, ?string $search = null): Builder
    {
        [$permission, $model] = self::TYPES[$type] ?? abort(404);
        abort_unless(auth()->user()->hasPermission($permission), 403, 'You do not have permission to read this.');

        $query = $model::query()->with(match ($type) {
            'candidates' => ['skills'],
            'jobs' => ['organization'],
            'matches' => ['candidate', 'job', 'stage'],
            default => ['industry'],
        });

        if (filled($search)) {
            $columns = ['candidates' => ['full_name', 'email', 'current_position', 'location'], 'jobs' => ['position_name', 'reference', 'location'], 'clients' => ['name', 'location'], 'matches' => []][$type];
            $query->where(function (Builder $query) use ($columns, $search, $type): void {
                foreach ($columns as $column) {
                    $query->orWhere($column, 'like', "%{$search}%");
                }

                if ($type === 'candidates') {
                    $query->orWhereHas('skills', fn ($query) => $query->where('name', 'like', "%{$search}%"));
                }

                if ($type === 'matches') {
                    $query->whereHas('candidate', fn ($query) => $query->where('full_name', 'like', "%{$search}%"));
                }
            });
        }

        return $query;
    }

    /** @return array<string, mixed> */
    public static function present(Model $record): array
    {
        return match (true) {
            $record instanceof Candidate => [
                'id' => $record->id, 'reference' => $record->reference, 'full_name' => $record->full_name, 'email' => $record->email,
                'phone' => $record->phone, 'location' => $record->location, 'current_position' => $record->current_position,
                'current_company' => $record->current_company, 'years_of_experience' => $record->years_of_experience,
                'skills' => $record->skills->pluck('name')->all(), 'source' => $record->source, 'created_at' => $record->created_at?->toIso8601String(),
            ],
            $record instanceof Job => [
                'id' => $record->id, 'reference' => $record->reference, 'position_name' => $record->position_name, 'client_id' => $record->organization_id,
                'client' => $record->organization?->name, 'status' => $record->status?->value, 'location' => $record->location,
                'headcount' => $record->headcount, 'is_published' => $record->is_published,
                'description' => trim(strip_tags((string) $record->description)), 'created_at' => $record->created_at?->toIso8601String(),
            ],
            $record instanceof Organization => [
                'id' => $record->id, 'name' => $record->name, 'website' => $record->website, 'location' => $record->location,
                'industry' => $record->industry?->name, 'status' => $record->status, 'created_at' => $record->created_at?->toIso8601String(),
            ],
            $record instanceof JobMatch => [
                'id' => $record->id, 'candidate_id' => $record->candidate_id, 'candidate' => $record->candidate?->full_name, 'job_id' => $record->job_id,
                'job' => $record->job?->position_name, 'stage' => $record->stage?->name, 'is_dropped' => $record->is_dropped,
                'hired_at' => $record->hired_at?->toIso8601String(), 'created_at' => $record->created_at?->toIso8601String(),
            ],
        };
    }
}
