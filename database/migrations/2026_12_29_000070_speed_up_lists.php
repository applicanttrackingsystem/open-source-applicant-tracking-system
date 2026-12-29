<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** The main lists sort by date inside one account. Without these the database sorts every row first. */
return new class extends Migration
{
    private const INDEXES = [
        'candidates' => [
            'candidates_list_index' => ['account_id', 'deleted_at', 'created_at'],
            'candidates_phone_index' => ['account_id', 'phone'],
        ],
        'matches' => [
            'matches_list_index' => ['account_id', 'created_at'],
            'matches_hired_index' => ['account_id', 'hired_at'],
        ],
        'email_messages' => [
            'email_messages_folder_index' => ['integration_id', 'folder', 'sent_at'],
        ],
    ];

    public function up(): void
    {
        foreach (self::INDEXES as $table => $indexes) {
            Schema::table($table, function (Blueprint $blueprint) use ($indexes): void {
                foreach ($indexes as $name => $columns) {
                    $blueprint->index($columns, $name);
                }
            });
        }

        // Nothing reads these views, and they made the database hard to copy to another server.
        DB::statement('DROP VIEW IF EXISTS v_employees');
        DB::statement('DROP VIEW IF EXISTS v_placements');
    }

    public function down(): void
    {
        // The foreign keys need an index of their own again before these go.
        Schema::table('matches', fn (Blueprint $table) => $table->index('account_id', 'matches_account_id_foreign'));
        Schema::table('email_messages', fn (Blueprint $table) => $table->index('integration_id', 'email_messages_integration_id_foreign'));

        foreach (self::INDEXES as $table => $indexes) {
            Schema::table($table, function (Blueprint $blueprint) use ($indexes): void {
                foreach (array_keys($indexes) as $name) {
                    $blueprint->dropIndex($name);
                }
            });
        }
    }
};
