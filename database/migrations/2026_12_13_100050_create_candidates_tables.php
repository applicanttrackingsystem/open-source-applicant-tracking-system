<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('candidates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->string('reference', 20);
            $table->string('full_name');
            $table->string('first_name', 100)->nullable();
            $table->string('last_name', 100)->nullable();
            $table->string('photo_path', 500)->nullable();
            $table->string('email', 254)->nullable();
            $table->string('phone', 30)->nullable();
            $table->char('phone_country', 2)->nullable();
            $table->string('skype', 100)->nullable();
            $table->string('other_contact')->nullable();
            $table->string('gender', 10)->nullable();
            $table->date('birthdate')->nullable();
            $table->string('location')->nullable();
            $table->string('address', 500)->nullable();
            $table->string('diploma', 150)->nullable();
            $table->string('university')->nullable();
            $table->date('graduation_date')->nullable();
            $table->string('current_company')->nullable();
            $table->string('current_position')->nullable();
            $table->string('current_department')->nullable();
            $table->foreignId('industry_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedTinyInteger('years_of_experience')->nullable();
            $table->decimal('current_salary', 14, 2)->nullable();
            $table->char('current_salary_currency', 3)->default('USD');
            $table->string('current_salary_frequency', 20)->nullable();
            $table->string('current_work_type', 20)->nullable();
            $table->text('current_benefits')->nullable();
            $table->decimal('expected_salary', 14, 2)->nullable();
            $table->char('expected_salary_currency', 3)->default('USD');
            $table->string('expected_salary_frequency', 20)->nullable();
            $table->string('expected_work_type', 20)->nullable();
            $table->text('expected_benefits')->nullable();
            $table->unsignedSmallInteger('notice_period')->nullable();
            $table->json('nationalities')->nullable();
            $table->json('languages')->nullable();
            $table->string('reference_name')->nullable();
            $table->string('referrer_name')->nullable();
            $table->string('vendor_name')->nullable();
            $table->string('source', 100)->default('Sourced via Form');
            $table->string('detailed_source')->nullable();
            $table->string('medium', 100)->nullable();
            $table->boolean('is_internal')->default(false);
            $table->mediumText('description')->nullable();
            $table->string('gdpr_consent', 20)->default('pending');
            $table->date('gdpr_consent_date')->nullable();
            $table->string('email_consent', 20)->default('pending');
            $table->string('duplicate_status', 30)->nullable();
            $table->foreignId('owner_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['account_id', 'reference']);
            $table->index(['account_id', 'email']);
            $table->index(['account_id', 'full_name']);
        });

        Schema::create('candidate_experiences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_id')->constrained()->cascadeOnDelete();
            $table->string('job_title')->nullable();
            $table->string('employer')->nullable();
            $table->string('location')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->boolean('is_current')->default(false);
            $table->text('description')->nullable();
            $table->decimal('salary', 14, 2)->nullable();
            $table->char('salary_currency', 3)->default('USD');
            $table->string('salary_frequency', 20)->nullable();
            $table->timestamps();
        });

        Schema::create('candidate_educations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_id')->constrained()->cascadeOnDelete();
            $table->string('school')->nullable();
            $table->string('degree')->nullable();
            $table->string('specialization')->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->string('final_grade', 50)->nullable();
            $table->string('score_type', 50)->nullable();
            $table->string('location')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('skills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->timestamps();
            $table->unique(['account_id', 'name']);
        });

        Schema::create('candidate_skills', function (Blueprint $table) {
            $table->foreignId('candidate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('skill_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('rating')->nullable();
            $table->primary(['candidate_id', 'skill_id']);
        });

        Schema::create('candidate_addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_id')->constrained()->cascadeOnDelete();
            $table->string('address_type', 20)->nullable();
            $table->string('line1')->nullable();
            $table->string('line2')->nullable();
            $table->string('sub_district', 100)->nullable();
            $table->string('district', 100)->nullable();
            $table->string('province', 100)->nullable();
            $table->string('country', 100)->nullable();
            $table->string('postcode', 20)->nullable();
            $table->string('landline_fax', 30)->nullable();
            $table->timestamps();
        });

        Schema::create('candidate_dependents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_id')->constrained()->cascadeOnDelete();
            $table->string('name')->nullable();
            $table->string('relationship', 100)->nullable();
            $table->string('gender', 10)->nullable();
            $table->date('birthdate')->nullable();
            $table->string('mobile_number', 30)->nullable();
            $table->string('address')->nullable();
            $table->timestamps();
        });

        Schema::create('candidate_emergency_contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_id')->constrained()->cascadeOnDelete();
            $table->string('name')->nullable();
            $table->string('relationship', 100)->nullable();
            $table->string('mobile_number', 30)->nullable();
            $table->string('office_number', 30)->nullable();
            $table->string('landline_number', 30)->nullable();
            $table->string('email', 254)->nullable();
            $table->string('address')->nullable();
            $table->timestamps();
        });

        Schema::create('candidate_social_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_id')->constrained()->cascadeOnDelete();
            $table->string('network', 50)->nullable();
            $table->string('url', 500)->nullable();
            $table->json('enriched_json')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('candidate_social_profiles');
        Schema::dropIfExists('candidate_emergency_contacts');
        Schema::dropIfExists('candidate_dependents');
        Schema::dropIfExists('candidate_addresses');
        Schema::dropIfExists('candidate_skills');
        Schema::dropIfExists('skills');
        Schema::dropIfExists('candidate_educations');
        Schema::dropIfExists('candidate_experiences');
        Schema::dropIfExists('candidates');
    }
};
