<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('activities', function (Blueprint $table) {
            // Every relation manager filters activities by the record they belong to.
            $table->index(['entity_type', 'entity_id', 'starts_at'], 'activities_entity_starts_at_index');
            $table->index(['context_type', 'context_id'], 'activities_context_index');
        });

        Schema::table('email_messages', function (Blueprint $table) {
            $table->index('external_id', 'email_messages_external_id_index');
        });

        Schema::table('activity_participants', function (Blueprint $table) {
            $table->index(['participant_type', 'participant_id'], 'activity_participants_participant_index');
        });

        Schema::table('custom_field_values', function (Blueprint $table) {
            $table->foreign('value_option_id')->references('id')->on('custom_field_options')->nullOnDelete();
            $table->index('entity_id', 'custom_field_values_entity_id_index');
        });
    }

    public function down(): void
    {
        Schema::table('custom_field_values', function (Blueprint $table) {
            $table->dropForeign(['value_option_id']);
            $table->dropIndex('custom_field_values_entity_id_index');
        });

        Schema::table('activity_participants', function (Blueprint $table) {
            $table->dropIndex('activity_participants_participant_index');
        });

        Schema::table('email_messages', function (Blueprint $table) {
            $table->dropIndex('email_messages_external_id_index');
        });

        Schema::table('activities', function (Blueprint $table) {
            $table->dropIndex('activities_entity_starts_at_index');
            $table->dropIndex('activities_context_index');
        });
    }
};
