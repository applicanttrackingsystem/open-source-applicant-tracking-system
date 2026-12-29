<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** People hired before the status was set automatically were shown as "Not hired". */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('matches')->whereNotNull('hired_at')->whereNull('employment_status')->update(['employment_status' => 'hired']);
    }

    public function down(): void {}
};
