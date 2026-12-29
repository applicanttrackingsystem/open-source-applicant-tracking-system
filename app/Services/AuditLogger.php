<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;

/** Security events: who signed in and who changed access or settings. */
class AuditLogger
{
    /** @param array<string, mixed> $payload */
    public static function write(string $event, ?User $actor, array $payload = []): void
    {
        if (! $actor?->account_id) {
            return;
        }

        AuditLog::query()->create([
            'account_id' => $actor->account_id,
            'actor_id' => $actor->id,
            'event' => $event,
            'ip' => request()->ip(),
            'payload' => $payload ?: null,
            'created_at' => now(),
        ]);
    }
}
