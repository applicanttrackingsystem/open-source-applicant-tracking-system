<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VendorSubmission extends TenantModel
{
    protected function casts(): array
    {
        return ['was_known' => 'boolean'];
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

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
        return JobMatch::query()->where('job_id', $this->job_id)->where('candidate_id', $this->candidate_id)->with('stage')->first();
    }
}
