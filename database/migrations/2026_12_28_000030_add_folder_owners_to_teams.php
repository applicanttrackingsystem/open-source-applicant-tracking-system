<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Folders made before the Team tab existed get their owner as a member. */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('folder_shares')->insertOrIgnoreUsing(['folder_id', 'user_id'], DB::table('folders')->select('id', 'owner_id'));
    }

    public function down(): void {}
};
