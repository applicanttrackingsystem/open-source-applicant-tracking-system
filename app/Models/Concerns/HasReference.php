<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Human-readable reference, e.g. 7X785445 / 595XV995R.
 */
trait HasReference
{
    protected static function bootHasReference(): void
    {
        static::creating(function (Model $model) {
            if (blank($model->reference)) {
                $model->reference = static::generateReference();
            }
        });
    }

    public static function generateReference(): string
    {
        do {
            $reference = Str::upper(Str::random(4)).random_int(1000, 9999);
        } while (static::withoutGlobalScopes()->where('reference', $reference)->exists());

        return $reference;
    }
}
