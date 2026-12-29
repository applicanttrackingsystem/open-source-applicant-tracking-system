<?php

namespace App\Models;

use App\Enums\GuestStatus;
use App\Models\Concerns\BelongsToAccount;
use App\Models\Concerns\HasEntityRelations;
use App\Models\Concerns\HidesRestrictedClients;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Contact extends Model
{
    use BelongsToAccount, HasEntityRelations, HidesRestrictedClients, SoftDeletes;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'guest_status' => GuestStatus::class,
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

    public function linkedCandidate(): BelongsTo
    {
        return $this->belongsTo(Candidate::class, 'linked_candidate_id');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function guestAccess(): HasMany
    {
        return $this->hasMany(GuestAccess::class);
    }

    public function isGuest(): bool
    {
        return $this->guest_status !== GuestStatus::NotConverted;
    }
}
