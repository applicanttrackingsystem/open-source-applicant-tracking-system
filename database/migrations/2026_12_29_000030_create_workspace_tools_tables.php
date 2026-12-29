<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_requisitions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->string('position_name');
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('location')->nullable();
            $table->unsignedInteger('headcount')->default(1);
            $table->string('contract_type', 50)->nullable();
            $table->decimal('min_salary', 14, 2)->nullable();
            $table->decimal('max_salary', 14, 2)->nullable();
            $table->char('currency', 3)->default('USD');
            $table->date('needed_by')->nullable();
            $table->text('reason');
            $table->mediumText('description')->nullable();
            $table->string('status', 20)->default('pending');
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('decided_at')->nullable();
            $table->text('decision_note')->nullable();
            $table->foreignId('job_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->index(['account_id', 'status']);
        });

        Schema::create('referrals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('job_id')->constrained()->cascadeOnDelete();
            $table->foreignId('candidate_id')->constrained()->cascadeOnDelete();
            $table->string('referrer_name');
            $table->string('referrer_email', 254);
            $table->text('message')->nullable();
            $table->timestamps();
            $table->unique(['job_id', 'candidate_id']);
        });

        Schema::table('api_tokens', function (Blueprint $table) {
            $table->foreignId('account_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
            $table->boolean('can_write')->default(false)->after('token_hash');
            $table->dateTime('expires_at')->nullable()->after('last_used_at');
        });

        Schema::create('webhooks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('url', 500);
            $table->text('secret');
            $table->json('events');
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('last_status')->nullable();
            $table->string('last_error', 500)->nullable();
            $table->dateTime('last_sent_at')->nullable();
            $table->timestamps();
        });

        Schema::create('automations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('trigger', 40);
            $table->json('conditions')->nullable();
            $table->string('action', 40);
            $table->json('settings')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('run_count')->default(0);
            $table->dateTime('last_run_at')->nullable();
            $table->string('last_error', 500)->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['account_id', 'trigger']);
        });

        Schema::table('data_imports', function (Blueprint $table) {
            $table->string('file_name')->nullable()->after('kind');
            $table->integer('created_count')->nullable()->after('row_count');
            $table->integer('skipped_count')->nullable()->after('created_count');
        });
    }

    public function down(): void
    {
        Schema::table('data_imports', fn (Blueprint $table) => $table->dropColumn(['file_name', 'created_count', 'skipped_count']));

        Schema::table('api_tokens', function (Blueprint $table) {
            $table->dropConstrainedForeignId('account_id');
            $table->dropColumn(['can_write', 'expires_at']);
        });

        foreach (['automations', 'webhooks', 'referrals', 'job_requisitions'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
