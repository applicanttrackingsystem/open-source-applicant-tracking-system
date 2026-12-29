<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('full_name');
            $table->string('display_name');
            $table->string('email', 254)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('location')->nullable();
            $table->string('gender', 10)->nullable();
            $table->string('linkedin_url', 500)->nullable();
            $table->string('email_consent', 20)->default('pending');
            $table->mediumText('description')->nullable();
            $table->foreignId('linked_candidate_id')->nullable()->constrained('candidates')->nullOnDelete();
            $table->string('guest_status', 20)->default('not_converted');
            $table->foreignId('owner_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('guest_access', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contact_id')->constrained()->cascadeOnDelete();
            $table->foreignId('job_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('access_level', 20)->default('all');
            $table->boolean('can_see_notes')->default(true);
            $table->boolean('can_see_attachments')->default(true);
            $table->dateTime('invited_at')->nullable();
            $table->dateTime('last_login_at')->nullable();
            $table->timestamps();
        });

        Schema::create('folders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->foreignId('owner_id')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('folder_candidates', function (Blueprint $table) {
            $table->foreignId('folder_id')->constrained()->cascadeOnDelete();
            $table->foreignId('candidate_id')->constrained()->cascadeOnDelete();
            $table->dateTime('added_at')->useCurrent();
            $table->primary(['folder_id', 'candidate_id']);
        });

        Schema::create('folder_shares', function (Blueprint $table) {
            $table->foreignId('folder_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_favorite')->default(false);
            $table->primary(['folder_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('folder_shares');
        Schema::dropIfExists('folder_candidates');
        Schema::dropIfExists('folders');
        Schema::dropIfExists('guest_access');
        Schema::dropIfExists('contacts');
    }
};
