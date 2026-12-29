<?php

namespace App\Models;

use App\Enums\EmploymentStatus;
use App\Models\Concerns\BelongsToAccount;
use App\Models\Concerns\HidesRestrictedClients;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JobMatch extends Model
{
    use BelongsToAccount, HidesRestrictedClients;

    protected $table = 'matches';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_dropped' => 'boolean',
            'dropped_at' => 'datetime',
            'hired_at' => 'datetime',
            'start_date' => 'date',
            'probation_end_date' => 'date',
            'left_date' => 'date',
            'ai_score' => 'decimal:2',
            'employment_status' => EmploymentStatus::class,
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(Candidate::class);
    }

    public function job(): BelongsTo
    {
        return $this->belongsTo(Job::class);
    }

    public function stage(): BelongsTo
    {
        return $this->belongsTo(JobPipelineStage::class, 'stage_id');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function dropReason(): BelongsTo
    {
        return $this->belongsTo(DropReason::class);
    }

    public function stageHistory(): HasMany
    {
        return $this->hasMany(MatchStageHistory::class, 'match_id')->latest('changed_at');
    }

    public function isPlaced(): bool
    {
        return (bool) $this->stage?->isPlaced() && ! $this->is_dropped;
    }

    public function daysInStage(): int
    {
        $moved = $this->stageHistory()->first()?->changed_at ?? $this->created_at;

        return (int) $moved?->diffInDays(now());
    }
}
