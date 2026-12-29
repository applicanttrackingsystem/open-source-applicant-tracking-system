<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_pipelines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->string('name', 150);
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        Schema::create('job_pipeline_stages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pipeline_id')->constrained('job_pipelines')->cascadeOnDelete();
            $table->string('name', 100);
            $table->integer('position');
            $table->string('key_stage', 20)->default('none');
            $table->timestamps();
        });

        Schema::create('organization_stages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->integer('position');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organization_stages');
        Schema::dropIfExists('job_pipeline_stages');
        Schema::dropIfExists('job_pipelines');
    }
};
