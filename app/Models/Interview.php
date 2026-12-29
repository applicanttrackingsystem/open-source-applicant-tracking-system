<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A set of questions a candidate answers on their own, in writing or by voice. */
class Interview extends TenantModel
{
    protected function casts(): array
    {
        return [
            'questions' => 'array',
            'answers' => 'array',
            'submitted_at' => 'datetime',
            'transcribed_at' => 'datetime',
        ];
    }

    public function match(): BelongsTo
    {
        return $this->belongsTo(JobMatch::class, 'match_id');
    }
}
