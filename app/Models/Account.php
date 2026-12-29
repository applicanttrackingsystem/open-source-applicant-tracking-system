<?php

namespace App\Models;

use App\Support\Terminology;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Account extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'trial_ends_at' => 'datetime',
            'settings' => 'array',
        ];
    }

    protected static function booted(): void
    {
        // Labels follow the system type, so a change must not wait for the cache.
        static::updated(function (Account $account): void {
            if ($account->wasChanged('account_type')) {
                Terminology::flush($account->id);
            }
        });
    }

    public function setting(string $key, mixed $default = null): mixed
    {
        return data_get($this->settings ?? [], $key, $default);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function roles(): HasMany
    {
        return $this->hasMany(Role::class);
    }

    public function groups(): HasMany
    {
        return $this->hasMany(UserGroup::class);
    }

    public function terminology(): HasMany
    {
        return $this->hasMany(AccountTerminology::class);
    }

    public function isAgency(): bool
    {
        return $this->account_type === 'agency';
    }

    public function isOnTrial(): bool
    {
        return $this->trial_ends_at !== null && $this->trial_ends_at->isFuture();
    }
}
