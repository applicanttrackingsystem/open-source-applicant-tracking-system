<?php

namespace App\Models\Concerns;

use App\Services\HistoryLogger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Writes a history row on the parent record (candidate, job, client) when a
 * note, activity or attachment is added, changed or removed by a signed-in user.
 */
trait LogsToEntityHistory
{
    /**
     * Short label used in the history sentence, e.g. "note" or "activity "Screening call"".
     */
    abstract protected function historyLabel(): string;

    /**
     * @return array<string, string>
     */
    protected function historyChangedMessages(): array
    {
        return [];
    }

    public static function bootLogsToEntityHistory(): void
    {
        static::created(fn (Model $model) => $model->writeHistory('added', 'added '.$model->historyLabel()));
        static::deleted(fn (Model $model) => $model->writeHistory('removed', 'removed '.$model->historyLabel()));
        static::updated(function (Model $model): void {
            foreach ($model->historyChangedMessages() as $attribute => $message) {
                if ($model->wasChanged($attribute)) {
                    $model->writeHistory('updated', $message);

                    return;
                }
            }

            $model->writeHistory('updated', 'edited '.$model->historyLabel());
        });
    }

    protected function writeHistory(string $action, string $sentence): void
    {
        $actor = Auth::user();
        $entity = $this->entity;

        if (! $actor || ! $entity) {
            return;
        }

        HistoryLogger::log($entity, $action, $actor->displayName().' '.$sentence, [
            'subject' => class_basename($this),
            'subject_id' => $this->getKey(),
        ], $actor);
    }
}
