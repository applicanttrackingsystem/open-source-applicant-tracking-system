<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organizations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('photo_path', 500)->nullable();
            $table->string('website')->nullable();
            $table->foreignId('industry_id')->nullable()->constrained()->nullOnDelete();
            $table->string('location')->nullable();
            $table->string('address', 500)->nullable();
            $table->mediumText('description')->nullable();
            $table->foreignId('stage_id')->nullable()->constrained('organization_stages')->nullOnDelete();
            $table->string('status', 20)->default('active');
            $table->string('visibility', 20)->default('public');
            $table->foreignId('owner_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->boolean('is_archived')->default(false);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['account_id', 'name']);
        });

        Schema::create('organizations_team', function (Blueprint $table) {
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['organization_id', 'user_id']);
        });

        Schema::create('organizations_stage_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('from_stage_id')->nullable()->constrained('organization_stages')->nullOnDelete();
            $table->foreignId('to_stage_id')->constrained('organization_stages')->restrictOnDelete();
            $table->foreignId('changed_by')->constrained('users')->restrictOnDelete();
            $table->dateTime('changed_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organizations_stage_history');
        Schema::dropIfExists('organizations_team');
        Schema::dropIfExists('organizations');
    }
};
