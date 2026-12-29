<?php

namespace App\Services\Search;

use App\Models\Candidate;
use Illuminate\Database\Eloquent\Builder;

/**
 * Candidate search by criteria. Values inside one criterion are alternatives
 * (any location), except required skills, which a candidate must all have.
 * Different criteria are all required. Preferred skills only change the order.
 */
class CandidateSearch
{
    /** criterion => whether it holds a list */
    public const CRITERIA = [
        'boolean' => false,
        'skills_required' => true, 'skills_preferred' => true,
        'location' => true, 'location_not' => true,
        'job_titles' => true, 'employers' => true, 'industries' => true, 'job_locations' => true,
        'years_min' => false, 'years_max' => false,
        'schools' => true, 'degrees' => true, 'fields_of_study' => true,
        'name' => false, 'email' => false, 'gender' => false, 'languages' => true, 'nationalities' => true,
        'current_salary_min' => false, 'current_salary_max' => false,
        'expected_salary_min' => false, 'expected_salary_max' => false,
        'sources' => true, 'owners' => true, 'tags' => true,
    ];

    /**
     * Keeps known criteria with usable values, so nothing else reaches the query.
     *
     * @param  array<string, mixed>  $criteria
     * @return array<string, mixed>
     */
    public static function clean(array $criteria): array
    {
        $clean = [];

        foreach (self::CRITERIA as $key => $isList) {
            $value = $criteria[$key] ?? null;

            if ($isList) {
                $value = array_values(array_unique(array_filter(array_map(
                    fn ($item) => is_scalar($item) ? mb_substr(trim((string) $item), 0, 100) : '',
                    array_slice((array) $value, 0, 20),
                ), fn (string $item) => $item !== '')));
            } else {
                $value = is_scalar($value) ? mb_substr(trim((string) $value), 0, 500) : '';
                $value = preg_match('/_(min|max)$/', $key) && ! is_numeric($value) ? '' : $value;
            }

            if ($value !== [] && $value !== '') {
                $clean[$key] = $value;
            }
        }

        return $clean;
    }

    /** @param array<string, mixed> $criteria */
    public static function query(array $criteria): Builder
    {
        $criteria = self::clean($criteria);
        $query = Candidate::query()->with(['skills', 'owner']);
        $like = fn (string $value): string => '%'.addcslashes($value, '%_\\').'%';
        $any = fn (Builder $query, array $values, callable $where) => $query->where(function (Builder $group) use ($values, $where): void {
            foreach ($values as $value) {
                $group->orWhere(fn (Builder $one) => $where($one, $value));
            }
        });

        if (isset($criteria['boolean'])) {
            BooleanQuery::apply($query, $criteria['boolean']);
        }

        foreach ($criteria['skills_required'] ?? [] as $skill) {
            $query->whereHas('skills', fn (Builder $q) => $q->where('name', 'like', addcslashes($skill, '%_\\')));
        }

        foreach ($criteria as $key => $value) {
            match ($key) {
                'location' => $any($query, $value, fn (Builder $q, string $v) => $q->where('location', 'like', $like($v))),
                'location_not' => collect($value)->each(fn (string $v) => $query->where(fn (Builder $q) => $q->whereNull('location')->orWhere('location', 'not like', $like($v)))),
                'job_titles' => $any($query, $value, fn (Builder $q, string $v) => $q->where('current_position', 'like', $like($v))->orWhereHas('experiences', fn (Builder $e) => $e->where('job_title', 'like', $like($v)))),
                'employers' => $any($query, $value, fn (Builder $q, string $v) => $q->where('current_company', 'like', $like($v))->orWhereHas('experiences', fn (Builder $e) => $e->where('employer', 'like', $like($v)))),
                // Most records have no industry set, so the description counts too.
                'industries' => $any($query, $value, fn (Builder $q, string $v) => $q->whereHas('industry', fn (Builder $i) => $i->where('name', 'like', $like($v)))->orWhere('description', 'like', $like($v))),
                'job_locations' => $any($query, $value, fn (Builder $q, string $v) => $q->whereHas('experiences', fn (Builder $e) => $e->where('location', 'like', $like($v)))),
                'years_min' => $query->where('years_of_experience', '>=', (int) $value),
                'years_max' => $query->where('years_of_experience', '<=', (int) $value),
                'schools' => $any($query, $value, fn (Builder $q, string $v) => $q->where('university', 'like', $like($v))->orWhereHas('educations', fn (Builder $e) => $e->where('school', 'like', $like($v)))),
                'degrees' => $query->whereHas('educations', fn (Builder $e) => $e->whereIn('degree', $value)),
                'fields_of_study' => $any($query, $value, fn (Builder $q, string $v) => $q->whereHas('educations', fn (Builder $e) => $e->where('specialization', 'like', $like($v)))),
                'name' => $query->where('full_name', 'like', $like($value)),
                'email' => $query->where('email', 'like', $like($value)),
                'gender' => $query->where('gender', $value),
                'languages' => $any($query, $value, fn (Builder $q, string $v) => $q->where('languages', 'like', $like($v))),
                'nationalities' => $any($query, $value, fn (Builder $q, string $v) => $q->where('nationalities', 'like', $like($v))),
                'current_salary_min' => $query->where('current_salary', '>=', $value),
                'current_salary_max' => $query->where('current_salary', '<=', $value),
                'expected_salary_min' => $query->where('expected_salary', '>=', $value),
                'expected_salary_max' => $query->where('expected_salary', '<=', $value),
                'sources' => $query->whereIn('source', $value),
                'owners' => $query->whereIn('owner_id', $value),
                'tags' => $query->whereHas('tags', fn (Builder $t) => $t->whereIn('tags.name', $value)),
                default => null,
            };
        }

        if ($preferred = $criteria['skills_preferred'] ?? []) {
            $query->withCount(['skills as preferred_count' => fn (Builder $q) => $q->whereIn('name', $preferred)])
                ->orderByDesc('preferred_count');
        }

        return $query;
    }
}
