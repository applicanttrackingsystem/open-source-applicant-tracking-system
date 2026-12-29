<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('email_integrations', function (Blueprint $table) {
            $table->unsignedBigInteger('last_uid')->default(0);
            $table->unsignedBigInteger('uid_validity')->nullable();
            $table->dateTime('last_checked_at')->nullable();
            $table->string('last_error', 500)->nullable();
        });

        // Mail sent by a rule or to many people belongs to no personal mailbox.
        Schema::table('email_messages', function (Blueprint $table) {
            $table->unsignedBigInteger('integration_id')->nullable()->change();
        });

        Schema::table('interviews', function (Blueprint $table) {
            $table->string('mode', 10)->default('written');
        });

        Schema::create('sms_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('candidate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('to_number', 20);
            $table->text('body');
            $table->string('status', 20);
            $table->string('external_id', 64)->nullable();
            $table->string('error', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('vendors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('contact_name')->nullable();
            $table->string('email', 254)->nullable();
            $table->string('phone', 50)->nullable();
            $table->decimal('fee_percent', 5, 2)->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->text('portal_key');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('job_vendor', function (Blueprint $table) {
            $table->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $table->foreignId('job_id')->constrained()->cascadeOnDelete();
            $table->primary(['vendor_id', 'job_id']);
        });

        Schema::create('vendor_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $table->foreignId('job_id')->constrained()->cascadeOnDelete();
            $table->foreignId('candidate_id')->constrained()->cascadeOnDelete();
            $table->string('submitted_name');
            $table->boolean('was_known')->default(false);
            $table->text('message')->nullable();
            $table->timestamps();
            $table->unique(['vendor_id', 'job_id', 'candidate_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vendor_submissions');
        Schema::dropIfExists('job_vendor');
        Schema::dropIfExists('vendors');
        Schema::dropIfExists('sms_messages');
        Schema::table('interviews', fn (Blueprint $table) => $table->dropColumn('mode'));
        Schema::table('email_integrations', fn (Blueprint $table) => $table->dropColumn(['last_uid', 'uid_validity', 'last_checked_at', 'last_error']));
    }
};
