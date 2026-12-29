<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use App\Models\Concerns\HasEntityRelations;
use App\Models\Concerns\HidesRestrictedClients;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Organization extends Model
{
    use BelongsToAccount, HasEntityRelations, HidesRestrictedClients, SoftDeletes;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_archived' => 'boolean',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function industry(): BelongsTo
    {
        return $this->belongsTo(Industry::class);
    }

    public function stage(): BelongsTo
    {
        return $this->belongsTo(OrganizationStage::class, 'stage_id');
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
        return $this->belongsToMany(User::class, 'organizations_team');
    }

    public function jobs(): HasMany
    {
        return $this->hasMany(Job::class);
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(Contact::class);
    }

    public function guests(): HasMany
    {
        return $this->hasMany(Contact::class)->where('guest_status', '!=', 'not_converted');
    }

    public function stageHistory(): HasMany
    {
        return $this->hasMany(OrganizationStageHistory::class)->latest('changed_at');
    }
}
