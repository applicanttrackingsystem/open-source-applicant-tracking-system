<?php

namespace App\Services;

use App\Models\HistoryLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class HistoryLogger
{
    public static function log(Model $entity, string $action, string $message, array $extra = [], ?User $actor = null): HistoryLog
    {
        $actor ??= Auth::user();

        return HistoryLog::query()->create([
            'account_id' => $entity->account_id ?? $actor?->account_id,
            'entity_type' => $entity->getMorphClass(),
            'entity_id' => $entity->getKey(),
            'action' => $action,
            'details' => array_merge(['message' => $message], $extra),
            'actor_id' => $actor?->getKey(),
            'created_at' => now(),
        ]);
    }

    public static function forEntity(Model $entity, string $action, string $message, array $extra = [], ?User $actor = null): HistoryLog
    {
        return static::log($entity, $action, $message, $extra, $actor);
    }
}
