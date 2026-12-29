<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement('DROP VIEW IF EXISTS v_placements');
        DB::statement('DROP VIEW IF EXISTS v_employees');

        DB::statement(<<<'SQL'
            CREATE VIEW v_placements AS
            SELECT c.*, m.job_id, m.id AS match_id, m.stage_id, m.hired_at, m.start_date,
                   m.probation_end_date, m.left_date, m.employment_status, m.owner_id AS match_owner_id
            FROM matches m
            JOIN candidates c ON c.id = m.candidate_id
            JOIN job_pipeline_stages s ON s.id = m.stage_id
            WHERE s.key_stage = 'placed' AND m.is_dropped = 0 AND c.deleted_at IS NULL
        SQL);

        DB::statement('CREATE VIEW v_employees AS SELECT * FROM v_placements');
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement('DROP VIEW IF EXISTS v_employees');
        DB::statement('DROP VIEW IF EXISTS v_placements');
    }
};
