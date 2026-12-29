<?php

namespace App\Models;

use App\Enums\KeyStage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JobPipelineStage extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'key_stage' => KeyStage::class,
        ];
    }

    public function pipeline(): BelongsTo
    {
        return $this->belongsTo(JobPipeline::class, 'pipeline_id');
    }

    public function matches(): HasMany
    {
        return $this->hasMany(JobMatch::class, 'stage_id');
    }

    public function isPlaced(): bool
    {
        return $this->key_stage === KeyStage::Placed;
    }
}
