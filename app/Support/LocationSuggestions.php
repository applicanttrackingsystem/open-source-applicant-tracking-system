<?php

namespace App\Support;

use App\Models\Candidate;
use App\Models\Job;

/** Locations already used in this account, offered while typing a new one. */
class LocationSuggestions
{
    /** @return array<int, string> */
    public static function all(): array
    {
        return Job::query()->whereNotNull('location')->distinct()->limit(200)->pluck('location')
            ->merge(Candidate::query()->whereNotNull('location')->distinct()->limit(200)->pluck('location'))
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->all();
    }
}
