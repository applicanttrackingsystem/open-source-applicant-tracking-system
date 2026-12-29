<?php

namespace App\Services;

use App\Models\Candidate;
use App\Models\Job;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Ranks candidates not yet on a job by what their record shares with it. Plain
 * matching with no AI model, so every point shown can be checked.
 */
class JobRecommendations
{
    /** Characters of description and requirements needed before ranking. */
    public const MINIMUM_TEXT = 250;

    public function isReady(Job $job): bool
    {
        return mb_strlen($this->text($job)) >= self::MINIMUM_TEXT && (filled($job->location) || $job->is_remote);
    }

    /** @return Collection<int, array{candidate: Candidate, score: int, reasons: array<int, string>}> */
    public function for(Job $job, int $limit = 20): Collection
    {
        $text = $this->text($job).' '.$job->position_name;
        $title = $this->words($job->position_name);
        $city = Str::lower(trim(Str::before((string) $job->location, ',')));

        return Candidate::query()
            ->whereDoesntHave('matches', fn ($query) => $query->where('job_id', $job->id))
            ->with('skills')
            ->limit(1000)
            ->get()
            ->map(function (Candidate $candidate) use ($text, $title, $city): array {
                $skills = $candidate->skills->pluck('name')
                    ->filter(fn (string $skill) => preg_match('/(?<![\p{L}\p{N}])'.preg_quote($skill, '/').'(?![\p{L}\p{N}])/iu', $text))
                    ->values();
                $shared = array_values(array_intersect($this->words((string) $candidate->current_position), $title));
                $sameCity = $city !== '' && str_contains(Str::lower((string) $candidate->location), $city);

                return [
                    'candidate' => $candidate,
                    'score' => min(100, $skills->count() * 20 + count($shared) * 15 + ($sameCity ? 20 : 0)),
                    'reasons' => array_values(array_filter([
                        $skills->isNotEmpty() ? 'Skills: '.$skills->implode(', ') : null,
                        $shared !== [] ? 'Similar title: '.$candidate->current_position : null,
                        $sameCity ? 'Same city: '.$candidate->location : null,
                    ])),
                ];
            })
            ->filter(fn (array $row) => $row['score'] > 0)
            ->sortByDesc('score')
            ->take($limit)
            ->values();
    }

    /** @return Collection<int, array{job: Job, score: int, reasons: array<int, string>}> */
    public function jobsFor(Candidate $candidate, int $limit = 10): Collection
    {
        $skillNames = $candidate->skills()->pluck('name');
        $title = $this->words((string) $candidate->current_position);
        $location = Str::lower((string) $candidate->location);

        return Job::query()
            ->where('is_archived', false)
            ->whereDoesntHave('matches', fn ($query) => $query->where('candidate_id', $candidate->id))
            ->limit(500)
            ->get()
            ->map(function (Job $job) use ($skillNames, $title, $location): array {
                $text = $this->text($job).' '.$job->position_name;
                $skills = $skillNames->filter(fn (string $skill) => preg_match('/(?<![\p{L}\p{N}])'.preg_quote($skill, '/').'(?![\p{L}\p{N}])/iu', $text))->values();
                $shared = array_values(array_intersect($this->words($job->position_name), $title));
                $city = Str::lower(trim(Str::before((string) $job->location, ',')));
                $sameCity = $city !== '' && str_contains($location, $city);

                return [
                    'job' => $job,
                    'score' => min(100, $skills->count() * 20 + count($shared) * 15 + ($sameCity ? 20 : 0)),
                    'reasons' => array_values(array_filter([
                        $skills->isNotEmpty() ? 'Skills: '.$skills->implode(', ') : null,
                        $shared !== [] ? 'Similar title' : null,
                        $sameCity ? 'Same city: '.$job->location : null,
                    ])),
                ];
            })
            ->filter(fn (array $row) => $row['score'] > 0)
            ->sortByDesc('score')
            ->take($limit)
            ->values();
    }

    private function text(Job $job): string
    {
        return trim(html_entity_decode(strip_tags($job->description.' '.$job->requirements)));
    }

    /** @return array<int, string> */
    private function words(string $value): array
    {
        return array_values(array_filter(
            preg_split('/[^\p{L}\p{N}+#]+/u', Str::lower($value)) ?: [],
            fn (string $word) => mb_strlen($word) > 2,
        ));
    }
}
