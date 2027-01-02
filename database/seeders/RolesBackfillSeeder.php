<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Services\WorkspaceInstaller;
use Illuminate\Database\Seeder;

/**
 * Backfill the new permission catalogue and default roles onto existing workspaces,
 * without dropping any table or re-seeding demo data.
 *
 * For every account it:
 *   - creates any permission code added since the account was installed,
 *   - creates any missing default role (e.g. Consultant, Account Manager),
 *   - resyncs each default role to its intended permission set.
 *
 * It never deletes a role, never touches custom roles, and never changes which
 * roles a user holds. Safe to run repeatedly.
 *
 * Run with:  php artisan db:seed --class=RolesBackfillSeeder
 */
class RolesBackfillSeeder extends Seeder
{
    public function run(): void
    {
        $installer = app(WorkspaceInstaller::class);

        Account::query()->each(function (Account $account) use ($installer): void {
            $installer->syncDefaultRoles($account);
            $this->command?->info("Synced roles for account #{$account->id}: {$account->name}");
        });
    }
}
