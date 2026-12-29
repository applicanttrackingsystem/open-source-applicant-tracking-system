<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class JobPipeline extends TenantModel
{
    protected $guarded = ['id'];

    public function stages(): HasMany
    {
        return $this->hasMany(JobPipelineStage::class, 'pipeline_id')->orderBy('position');
    }

    public function jobs(): HasMany
    {
        return $this->hasMany(Job::class, 'pipeline_id');
    }

    public static function default(): ?self
    {
        return static::query()->where('is_default', true)->first() ?? static::query()->first();
    }
}
