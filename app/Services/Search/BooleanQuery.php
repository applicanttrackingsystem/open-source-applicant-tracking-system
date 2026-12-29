<?php

namespace App\Services\Search;

use Illuminate\Database\Eloquent\Builder;

/**
 * Turns `"Project Manager" AND (Finance OR Accounting) NOT Intern` into a query.
 * Words next to each other count as AND. A stray bracket or operator is ignored
 * rather than reported, so a half-typed search still returns something.
 */
class BooleanQuery
{
    /** @var array<int, string> */
    private array $tokens;

    private int $position = 0;

    private function __construct(string $expression)
    {
        preg_match_all('/"[^"]*"|\(|\)|[^\s()"]+/u', str_replace(['“', '”'], '"', $expression), $matches);
        $this->tokens = array_slice($matches[0], 0, 100);
    }

    public static function apply(Builder $query, string $expression): Builder
    {
        $tree = (new self($expression))->parseOr();

        return $tree ? $query->where(fn (Builder $inner) => self::build($inner, $tree)) : $query;
    }

    private function peek(): ?string
    {
        return $this->tokens[$this->position] ?? null;
    }

    private function parseOr(): ?array
    {
        $parts = array_filter([$this->parseAnd()]);

        while ($this->peek() !== null && strtoupper($this->peek()) === 'OR') {
            $this->position++;
            $parts = [...$parts, ...array_filter([$this->parseAnd()])];
        }

        return count($parts) > 1 ? ['or', array_values($parts)] : ($parts ? reset($parts) : null);
    }

    private function parseAnd(): ?array
    {
        $parts = [];

        while (($token = $this->peek()) !== null && $token !== ')' && strtoupper($token) !== 'OR') {
            if (strtoupper($token) === 'AND') {
                $this->position++;

                continue;
            }

            if ($part = $this->parseTerm()) {
                $parts[] = $part;
            }
        }

        return count($parts) > 1 ? ['and', $parts] : ($parts[0] ?? null);
    }

    private function parseTerm(): ?array
    {
        $token = $this->tokens[$this->position++];

        if (strtoupper($token) === 'NOT') {
            $next = $this->peek() === null ? null : $this->parseTerm();

            return $next ? ['not', $next] : null;
        }

        if ($token === '(') {
            $group = $this->parseOr();

            if ($this->peek() === ')') {
                $this->position++;
            }

            return $group;
        }

        $word = trim($token, '"');

        return trim($word) === '' ? null : ['word', $word];
    }

    private static function build(Builder $query, array $node): void
    {
        [$type, $value] = $node;

        match ($type) {
            'and' => array_map(fn (array $child) => $query->where(fn (Builder $inner) => self::build($inner, $child)), $value),
            'or' => array_map(fn (array $child) => $query->orWhere(fn (Builder $inner) => self::build($inner, $child)), $value),
            'not' => $query->whereNot(fn (Builder $inner) => self::build($inner, $value)),
            default => self::word($query, $value),
        };
    }

    /** Empty columns are coalesced so that NOT does not drop candidates who left them blank. */
    private static function word(Builder $query, string $word): void
    {
        $term = '%'.addcslashes($word, '%_\\').'%';

        foreach (['full_name', 'current_position', 'current_company', 'location', 'description'] as $column) {
            $query->orWhereRaw('coalesce('.$query->getModel()->qualifyColumn($column).", '') like ?", [$term]);
        }

        $query->orWhereHas('skills', fn (Builder $skill) => $skill->where('name', 'like', $term))
            ->orWhereHas('experiences', fn (Builder $job) => $job->where('job_title', 'like', $term)->orWhere('employer', 'like', $term));
    }
}
