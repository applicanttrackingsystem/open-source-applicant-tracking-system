<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('activities', function (Blueprint $table) {
            $table->string('context_type', 30)->nullable()->after('entity_id');
            $table->string('meeting_url', 500)->nullable()->after('description');
            $table->string('meeting_provider', 30)->nullable()->after('meeting_url');
            $table->string('location')->nullable()->after('meeting_provider');
            $table->boolean('is_visible_to_guests')->default(false)->after('location');
        });
    }

    public function down(): void
    {
        Schema::table('activities', function (Blueprint $table) {
            $table->dropColumn(['context_type', 'meeting_url', 'meeting_provider', 'location', 'is_visible_to_guests']);
        });
    }
};
