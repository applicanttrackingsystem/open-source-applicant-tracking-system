<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Automation extends TenantModel
{
    public const TRIGGERS = [
        'candidate.created' => 'A candidate is created',
        'match.created' => 'A candidate is added to a job',
        'match.stage_changed' => 'A candidate changes stage',
        'match.dropped' => 'A candidate is dropped from a job',
    ];

    public const ACTIONS = [
        'notify' => 'Notify a colleague',
        'tag' => 'Tag the candidate',
        'task' => 'Create a task',
        'email' => 'Email the candidate a template',
        'note' => 'Add a note to the candidate',
    ];

    protected function casts(): array
    {
        return ['conditions' => 'array', 'settings' => 'array', 'is_active' => 'boolean', 'last_run_at' => 'datetime'];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
