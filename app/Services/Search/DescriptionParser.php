<?php

namespace App\Services\Search;

use App\Models\Skill;
use App\Support\AiSettings;
use App\Support\LocationSuggestions;
use Illuminate\Support\Str;
use Throwable;

/**
 * Turns "Backend developers in Pune with 3-7 years and PHP" into search criteria.
 * With an AI provider set, the model reads the sentence; only that sentence is
 * sent, never candidate data. Without one, or if it fails, plain rules are used.
 */
class DescriptionParser
{
    private const KEYS = ['job_titles', 'skills_required', 'skills_preferred', 'location', 'industries', 'employers', 'schools', 'languages', 'years_min', 'years_max'];

    private const INSTRUCTIONS = 'You turn a recruiter\'s description of candidates into search filters. '
        .'Reply with one JSON object and nothing else. Allowed keys: job_titles, skills_required, skills_preferred, location, industries, employers, schools, languages (all arrays of short strings), years_min, years_max (integers). '
        .'Use only what the description says. Leave a key out when the description does not mention it. Write job titles in the singular. Copy skills, industries, places and company names letter for letter as written.';

    /** @return array{criteria: array<string, mixed>, by_ai: bool} */
    public function parse(string $description): array
    {
        $config = AiSettings::resolve(auth()->user()?->account);

        if ($config) {
            try {
                $reply = AiSettings::ask($config, self::INSTRUCTIONS, [], $description);
                preg_match('/\{.*\}/s', $reply, $json);
                $criteria = CandidateSearch::clean(array_intersect_key((array) json_decode($json[0] ?? '', true), array_flip(self::KEYS)));

                if ($criteria) {
                    return ['criteria' => $criteria, 'by_ai' => true];
                }
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        return ['criteria' => $this->byRules($description), 'by_ai' => false];
    }

    /** @return array<string, mixed> */
    private function byRules(string $text): array
    {
        $found = fn (string $value): bool => (bool) preg_match('/(?<![\p{L}\p{N}])'.preg_quote($value, '/').'(?![\p{L}\p{N}])/iu', $text);
        $criteria = [];

        if (preg_match('/(\d{1,2})\s*(?:-|–|to)\s*(\d{1,2})\s*\+?\s*years?/i', $text, $range)) {
            $criteria += ['years_min' => $range[1], 'years_max' => $range[2]];
        } elseif (preg_match('/(\d{1,2})\s*\+?\s*years?/i', $text, $years)) {
            $criteria['years_min'] = $years[1];
        }

        $criteria['skills_required'] = Skill::query()->pluck('name')->filter($found)->values()->all();
        $criteria['location'] = collect(LocationSuggestions::all())
            ->map(fn (string $location) => trim(Str::before($location, ',')))
            ->unique()->filter($found)->values()->all();

        // The words before "with", "who", "in" and the like are usually the job title.
        $title = trim((string) preg_split('/\b(with|who|experienced|skilled|working|in|from|having|for)\b|[,.]/i', $text)[0]);

        if ($title !== '' && str_word_count($title) <= 4) {
            $criteria['job_titles'] = [Str::singular($title)];
        }

        return CandidateSearch::clean($criteria);
    }
}
