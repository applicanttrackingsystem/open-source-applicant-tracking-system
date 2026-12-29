<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Referral extends TenantModel
{
    public function job(): BelongsTo
    {
        return $this->belongsTo(Job::class);
    }

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(Candidate::class);
    }

    public function match(): ?JobMatch
    {
        return JobMatch::query()->with('stage')->where('job_id', $this->job_id)->where('candidate_id', $this->candidate_id)->first();
    }
}
