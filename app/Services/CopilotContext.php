<?php

namespace App\Services;

use App\Models\Candidate;
use App\Models\Job;
use App\Models\JobMatch;
use App\Models\Organization;
use App\Support\Options;
use App\Support\Terminology;
use Illuminate\Database\Eloquent\Model;

/**
 * Turns attached records into the text Copilot reads. Contact details, salary,
 * birth date and other private fields are deliberately left out.
 */
class CopilotContext
{
    /** type => [model, permission, name column, label] */
    public const TYPES = [
        'candidate' => [Candidate::class, 'candidates.view', 'full_name', 'Candidate'],
        'job' => [Job::class, 'jobs.view', 'position_name', 'Job'],
        'organization' => [Organization::class, 'organizations.view', 'name', 'Client'],
    ];

    /** Returns the record only if this user's account owns it and they may view it. */
    public function find(string $type, int $id): ?Model
    {
        [$model, $permission] = self::TYPES[$type] ?? [null, null];

        return $model && auth()->user()?->hasPermission($permission) ? $model::query()->find($id) : null;
    }

    /**
     * Records whose name is written in the message, so nobody has to attach them by hand.
     *
     * @return array<int, string>
     */
    public function namedIn(string $text): array
    {
        $keys = [];

        foreach (self::TYPES as $type => [$model, $permission, $column]) {
            if (! auth()->user()?->hasPermission($permission)) {
                continue;
            }

            $names = $model::query()
                ->when($type !== 'candidate', fn ($query) => $query->where('is_archived', false))
                ->whereRaw("length({$column}) >= 2 and instr(?, lower({$column})) > 0", [mb_strtolower($text)])
                ->limit(50)
                ->pluck($column, 'id');

            // Whole words only: a job called "Java" must not match "JavaScript".
            $matched = $names->filter(fn (string $name) => preg_match('/(?<![\p{L}\p{N}])'.preg_quote($name, '/').'(?![\p{L}\p{N}])/iu', $text));

            foreach ($matched->keys()->take(5) as $id) {
                $keys[] = $type.':'.$id;
            }
        }

        return $keys;
    }

    /** @param array<int, string> $keys like "candidate:3" */
    public function describe(array $keys): string
    {
        $records = collect($keys)->map(function (string $key): ?string {
            [$type, $id] = array_pad(explode(':', $key, 2), 2, 0);
            $record = $this->find($type, (int) $id);

            if (! $record) {
                return null;
            }

            $lines = match ($type) {
                'candidate' => [
                    'Name' => $record->full_name,
                    'Current position' => $record->current_position,
                    'Current company' => $record->current_company,
                    'Years of experience' => $record->years_of_experience,
                    'Location' => $record->location,
                    'Skills' => $record->skills->pluck('name')->implode(', '),
                    'Education' => $record->educations->map(fn ($e) => collect([$e->degree, $e->specialization, $e->school])->filter()->implode(', '))->filter()->implode('; '),
                    'Notice period (days)' => $record->notice_period,
                    'Experience' => $record->experiences->map(fn ($e) => collect([$e->job_title, $e->employer])->filter()->implode(' at '))->filter()->implode('; '),
                ],
                'job' => [
                    'Position' => $record->position_name,
                    Terminology::organization() => $this->find('organization', (int) $record->organization_id)?->name,
                    'Experience level' => $record->experience_level,
                    'Contract' => Options::contractTypes()[$record->contract_type] ?? null,
                    'Headcount' => $record->headcount,
                    'Location' => $record->location,
                    'Description' => strip_tags((string) $record->description),
                    'Requirements' => strip_tags((string) $record->requirements),
                ],
                'organization' => [
                    'Name' => $record->name,
                    'Location' => $record->location,
                    'Website' => $record->website,
                    'Description' => strip_tags((string) $record->description),
                ],
            };

            return self::TYPES[$type][3]."\n".collect($lines)->filter()->map(fn ($value, $label) => $label.': '.str($value)->limit(2000))->implode("\n");
        })->filter();

        return $records->merge($this->pipelineLines($keys))->implode("\n\n");
    }

    /**
     * Where each attached candidate stands: for the attached jobs, or for every
     * job they are matched to when none is attached, so a model need not guess.
     *
     * @param  array<int, string>  $keys
     * @return array<int, string>
     */
    private function pipelineLines(array $keys): array
    {
        if (! auth()->user()?->hasPermission('matches.view')) {
            return [];
        }

        $ids = fn (string $type): array => collect($keys)
            ->filter(fn (string $key) => str_starts_with($key, $type.':'))
            ->map(fn (string $key) => $this->find($type, (int) str($key)->after(':')->toString())?->getKey())
            ->filter()->values()->all();

        $candidates = $ids('candidate');
        $jobs = $ids('job');

        if ($candidates === [] || ! auth()->user()->hasPermission('jobs.view')) {
            return [];
        }

        $matches = JobMatch::query()
            ->whereIn('candidate_id', $candidates)
            ->when($jobs !== [], fn ($query) => $query->whereIn('job_id', $jobs))
            ->with(['candidate', 'job', 'stage'])
            ->limit(30)
            ->get();

        $lines = $matches->map(fn (JobMatch $match) => 'Pipeline: '.$match->candidate->full_name.' for '.$match->job?->position_name
            .' is at stage '.($match->stage?->name ?? 'none').($match->is_dropped ? ' (dropped)' : ''));

        foreach (array_diff($candidates, $matches->pluck('candidate_id')->all()) as $id) {
            $lines->push('Pipeline: '.$this->find('candidate', $id)->full_name.($jobs === [] ? ' is not matched to any job' : ' is not matched to the attached job'));
        }

        return $lines->all();
    }
}
