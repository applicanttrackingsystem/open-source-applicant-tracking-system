<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dashboard_widgets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->string('widget_code', 60);
            $table->boolean('is_enabled')->default(true);
            $table->integer('position')->default(0);
            $table->timestamps();
        });

        Schema::create('copilot_skills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->string('name', 150);
            $table->mediumText('instructions');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('copilot_conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title')->nullable();
            $table->timestamps();
        });

        Schema::create('copilot_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained('copilot_conversations')->cascadeOnDelete();
            $table->string('role', 20);
            $table->mediumText('content');
            $table->json('mentions')->nullable();
            $table->timestamps();
        });

        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->string('plan', 50);
            $table->integer('seats')->default(1);
            $table->string('status', 20);
            $table->dateTime('current_period_end')->nullable();
            $table->timestamps();
        });

        Schema::create('data_imports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 30);
            $table->string('file_path', 500)->nullable();
            $table->string('status', 20)->default('queued');
            $table->integer('row_count')->nullable();
            $table->mediumText('error_log')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('career_pages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->unique()->constrained()->cascadeOnDelete();
            $table->boolean('is_enabled')->default(false);
            $table->string('slug', 100)->nullable();
            $table->json('theme_json')->nullable();
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event', 100);
            $table->string('ip', 45)->nullable();
            $table->json('payload')->nullable();
            $table->dateTime('created_at')->useCurrent();
            $table->index(['account_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('career_pages');
        Schema::dropIfExists('data_imports');
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('copilot_messages');
        Schema::dropIfExists('copilot_conversations');
        Schema::dropIfExists('copilot_skills');
        Schema::dropIfExists('dashboard_widgets');
    }
};
