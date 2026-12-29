<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('matches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('candidate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('job_id')->constrained()->cascadeOnDelete();
            $table->foreignId('stage_id')->constrained('job_pipeline_stages')->restrictOnDelete();
            $table->boolean('is_dropped')->default(false);
            $table->foreignId('drop_reason_id')->nullable()->constrained('drop_reasons')->nullOnDelete();
            $table->dateTime('dropped_at')->nullable();
            $table->decimal('ai_score', 5, 2)->nullable();
            $table->foreignId('owner_id')->constrained('users')->restrictOnDelete();
            $table->dateTime('hired_at')->nullable();
            $table->date('start_date')->nullable();
            $table->date('probation_end_date')->nullable();
            $table->date('left_date')->nullable();
            $table->string('employment_status', 20)->nullable();
            $table->timestamps();
            $table->unique(['candidate_id', 'job_id']);
            $table->index(['job_id', 'stage_id']);
        });

        Schema::create('match_stage_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('match_id')->constrained()->cascadeOnDelete();
            $table->foreignId('from_stage_id')->nullable()->constrained('job_pipeline_stages')->nullOnDelete();
            $table->foreignId('to_stage_id')->constrained('job_pipeline_stages')->restrictOnDelete();
            $table->foreignId('changed_by')->constrained('users')->restrictOnDelete();
            $table->dateTime('changed_at')->useCurrent();
            $table->index(['match_id', 'changed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('match_stage_history');
        Schema::dropIfExists('matches');
    }
};
