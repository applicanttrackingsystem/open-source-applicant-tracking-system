<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jobs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->string('reference', 20);
            $table->string('position_name');
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $table->foreignId('pipeline_id')->constrained('job_pipelines')->restrictOnDelete();
            $table->string('status', 20)->default('planning');
            $table->boolean('is_published')->default(false);
            $table->string('location')->nullable();
            $table->boolean('is_remote')->default(false);
            $table->string('office_address', 500)->nullable();
            $table->unsignedInteger('headcount')->default(1);
            $table->string('experience_level', 50)->nullable();
            $table->decimal('min_salary', 14, 2)->nullable();
            $table->decimal('max_salary', 14, 2)->nullable();
            $table->char('currency', 3)->default('USD');
            $table->string('salary_frequency', 20)->nullable();
            $table->string('contract_type', 50)->nullable();
            $table->date('open_date')->nullable();
            $table->date('close_date')->nullable();
            $table->date('expected_close_date')->nullable();
            $table->foreignId('industry_id')->nullable()->constrained()->nullOnDelete();
            $table->mediumText('description')->nullable();
            $table->mediumText('requirements')->nullable();
            $table->mediumText('package_details')->nullable();
            $table->foreignId('owner_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->boolean('is_archived')->default(false);
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['account_id', 'reference']);
            $table->index('organization_id');
        });

        Schema::create('job_team', function (Blueprint $table) {
            $table->foreignId('job_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['job_id', 'user_id']);
        });

        Schema::create('job_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->json('template_json');
            $table->timestamps();
        });

        Schema::create('job_publications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_id')->constrained()->cascadeOnDelete();
            $table->string('channel', 20);
            $table->string('board_name', 100)->nullable();
            $table->string('external_ref')->nullable();
            $table->dateTime('published_at')->nullable();
            $table->dateTime('unpublished_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_publications');
        Schema::dropIfExists('job_templates');
        Schema::dropIfExists('job_team');
        Schema::dropIfExists('jobs');
    }
};
