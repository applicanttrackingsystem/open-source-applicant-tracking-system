<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A request to open a job, waiting for someone in charge to say yes. */
class JobRequisition extends TenantModel
{
    public const STATUSES = ['pending' => 'Waiting for approval', 'approved' => 'Approved', 'rejected' => 'Rejected'];

    protected function casts(): array
    {
        return ['decided_at' => 'datetime', 'needed_by' => 'date', 'headcount' => 'integer'];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function job(): BelongsTo
    {
        return $this->belongsTo(Job::class);
    }
}
