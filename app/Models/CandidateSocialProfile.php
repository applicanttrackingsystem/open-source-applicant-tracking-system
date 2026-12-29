<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CandidateSocialProfile extends Model
{
    protected $table = 'candidate_social_profiles';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['enriched_json' => 'array'];
    }

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(Candidate::class);
    }
}
