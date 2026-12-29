<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;

trait HasHumanReadableCode
{
    protected static function bootHasHumanReadableCode(): void
    {
        static::created(function (Model $model): void {
            if (blank($model->code)) {
                $model->forceFill([
                    'code' => sprintf('%s-%06d', static::$humanReadableCodePrefix, $model->getKey()),
                ])->saveQuietly();
            }
        });
    }
}
