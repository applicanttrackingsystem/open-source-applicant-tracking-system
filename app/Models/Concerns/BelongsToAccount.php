<?php

namespace App\Models\Concerns;

use App\Models\Account;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

/**
 * Global tenancy scope + auto-stamp for every top-level model.
 */
trait BelongsToAccount
{
    public static function bootBelongsToAccount(): void
    {
        static::addGlobalScope('account', function (Builder $builder) {
            $accountId = Auth::user()?->account_id;

            if ($accountId) {
                $builder->where($builder->getModel()->getTable().'.account_id', $accountId);
            }
        });

        static::creating(function (Model $model) {
            if (blank($model->account_id) && ($accountId = Auth::user()?->account_id)) {
                $model->account_id = $accountId;
            }
        });
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function scopeForAccount(Builder $query, int $accountId): Builder
    {
        return $query->withoutGlobalScope('account')->where($this->getTable().'.account_id', $accountId);
    }
}
