<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One interviewer's rating of one candidate for one job. */
class Scorecard extends TenantModel
{
    public const CRITERIA = ['skills' => 'Skills for the job', 'experience' => 'Relevant experience', 'problem_solving' => 'Problem solving', 'communication' => 'Communication'];

    public const RECOMMENDATIONS = ['strong_yes' => 'Strong yes', 'yes' => 'Yes', 'no' => 'No', 'strong_no' => 'Strong no'];

    protected function casts(): array
    {
        return ['ratings' => 'array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function average(): float
    {
        return round(collect($this->ratings)->avg() ?? 0, 1);
    }
}
