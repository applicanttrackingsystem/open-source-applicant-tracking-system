<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/** A key for the open API. Only its hash is kept, so a lost key cannot be read back. */
class ApiToken extends TenantModel
{
    protected $hidden = ['token_hash'];

    protected function casts(): array
    {
        return ['can_write' => 'boolean', 'last_used_at' => 'datetime', 'expires_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return array{0: self, 1: string} the record and the key to show once */
    public static function issue(User $user, string $name, bool $canWrite, mixed $expiresAt = null): array
    {
        $plain = 'oats_'.Str::random(48);

        return [self::query()->create([
            'account_id' => $user->account_id,
            'user_id' => $user->id,
            'name' => $name,
            'token_hash' => hash('sha256', $plain),
            'can_write' => $canWrite,
            'expires_at' => $expiresAt,
        ]), $plain];
    }

    public static function findValid(?string $plain): ?self
    {
        if (blank($plain)) {
            return null;
        }

        return self::query()->withoutGlobalScope('account')->with('user.account')
            ->where('token_hash', hash('sha256', $plain))
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->first();
    }
}
