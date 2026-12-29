<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SmsMessage extends TenantModel
{
    public function candidate(): BelongsTo
    {
        return $this->belongsTo(Candidate::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
