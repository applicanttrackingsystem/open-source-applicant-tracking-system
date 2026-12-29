<?php

namespace App\Models;

use App\Enums\JobStatus;
use App\Models\Concerns\BelongsToAccount;
use App\Models\Concerns\HasEntityRelations;
use App\Models\Concerns\HasReference;
use App\Models\Concerns\HidesRestrictedClients;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;

class Job extends Model
{
    use BelongsToAccount, HasEntityRelations, HasReference, HidesRestrictedClients, SoftDeletes;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => JobStatus::class,
            'is_published' => 'boolean',
            'is_remote' => 'boolean',
            'is_archived' => 'boolean',
            'min_salary' => 'decimal:2',
            'max_salary' => 'decimal:2',
            'open_date' => 'date',
            'close_date' => 'date',
            'expected_close_date' => 'date',
            'headcount' => 'integer',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function pipeline(): BelongsTo
    {
        return $this->belongsTo(JobPipeline::class, 'pipeline_id');
    }

    public function industry(): BelongsTo
    {
        return $this->belongsTo(Industry::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function team(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'job_team');
    }

    public function matches(): HasMany
    {
        return $this->hasMany(JobMatch::class);
    }

    public function candidates(): BelongsToMany
    {
        return $this->belongsToMany(Candidate::class, 'matches')
            ->withPivot(['stage_id', 'is_dropped', 'ai_score', 'hired_at', 'employment_status'])
            ->withTimestamps();
    }

    public function publications(): HasMany
    {
        return $this->hasMany(JobPublication::class);
    }

    public function stages(): Collection
    {
        return $this->pipeline?->stages ?? collect();
    }

    public function firstStage(): ?JobPipelineStage
    {
        return $this->stages()->sortBy('position')->first();
    }

    public function placedStage(): ?JobPipelineStage
    {
        return $this->stages()->first(fn (JobPipelineStage $stage) => $stage->isPlaced());
    }

    public const PRIORITIES = [1 => 'Low priority', 2 => 'Medium priority', 3 => 'High priority'];

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'taggables', 'entity_id', 'tag_id')
            ->where('tags.entity_type', 'job');
    }

    /** The most advanced stage reached by any candidate still in the pipeline. */
    public function furthestStage(): ?JobPipelineStage
    {
        return $this->matches->reject(fn (JobMatch $match) => $match->is_dropped)
            ->map(fn (JobMatch $match) => $match->stage)
            ->filter()
            ->sortByDesc('position')
            ->first();
    }

    public function isOpen(): bool
    {
        return $this->status === JobStatus::Active && ! $this->is_archived;
    }
}
