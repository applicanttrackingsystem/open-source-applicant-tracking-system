<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Folder extends Model
{
    use BelongsToAccount;

    protected $guarded = ['id'];

    protected static function booted(): void
    {
        // The owner is the first member of the folder's team.
        static::created(fn (self $folder) => $folder->shares()->syncWithoutDetaching([$folder->owner_id]));
    }

    /** A folder is seen by its owner, the people it is shared with, and admins. */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $user->isAdmin() ? $query : $query->where(fn (Builder $q) => $q
            ->where($this->qualifyColumn('owner_id'), $user->id)
            ->orWhereHas('shares', fn (Builder $share) => $share->whereKey($user->id)));
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function candidates(): BelongsToMany
    {
        return $this->belongsToMany(Candidate::class, 'folder_candidates')->withPivot('added_at');
    }

    public function shares(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'folder_shares')->withPivot('is_favorite');
    }
}
