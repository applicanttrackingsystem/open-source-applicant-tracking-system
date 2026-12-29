<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CandidateDependent extends Model
{
    protected $table = 'candidate_dependents';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['birthdate' => 'date'];
    }

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(Candidate::class);
    }
}
