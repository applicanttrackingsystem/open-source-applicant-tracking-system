<?php

namespace App\Models\Concerns;

use App\Models\Job;
use App\Models\JobMatch;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * A client that is not "Public" is only for its owner and, unless it is
 * "Private", its team. Its jobs, contacts and matches follow it. Admins see all.
 */
trait HidesRestrictedClients
{
    public const CLIENT_SCOPE = 'restricted_clients';

    public static function bootHidesRestrictedClients(): void
    {
        static::addGlobalScope(self::CLIENT_SCOPE, function (Builder $builder): void {
            $user = Auth::user();

            if (! $user instanceof User || $user->isAdmin()) {
                return;
            }

            $model = $builder->getModel();
            $table = $model->getTable();

            $hiddenClients = fn () => DB::table('organizations as hidden_clients')->select('hidden_clients.id')
                ->where('hidden_clients.account_id', $user->account_id)
                ->where('hidden_clients.visibility', '!=', 'public')
                ->where('hidden_clients.owner_id', '!=', $user->id)
                ->where('hidden_clients.created_by', '!=', $user->id)
                ->where(fn ($query) => $query->where('hidden_clients.visibility', 'private')
                    ->orWhereNotIn('hidden_clients.id', DB::table('organizations_team')->select('organization_id')->where('user_id', $user->id)));

            // Being put on a job is an invitation to that job, whatever its client.
            $hiddenJobs = fn () => DB::table('jobs as hidden_jobs')->select('hidden_jobs.id')
                ->whereIn('hidden_jobs.organization_id', $hiddenClients())
                ->where('hidden_jobs.owner_id', '!=', $user->id)
                ->whereNotIn('hidden_jobs.id', DB::table('job_team')->select('job_id')->where('user_id', $user->id));

            match (true) {
                $model instanceof Organization => $builder->whereNotIn("{$table}.id", $hiddenClients()),
                $model instanceof Job => $builder->whereNotIn("{$table}.id", $hiddenJobs()),
                $model instanceof JobMatch => $builder->whereNotIn("{$table}.job_id", $hiddenJobs()),
                default => $builder->whereNotIn("{$table}.organization_id", $hiddenClients()),
            };
        });
    }
}
