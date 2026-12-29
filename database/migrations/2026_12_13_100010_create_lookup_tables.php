<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('industries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('name', 150);
            $table->timestamps();
        });

        Schema::create('tags', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->string('entity_type', 30);
            $table->string('name', 100);
            $table->string('color', 9)->nullable();
            $table->timestamps();
            $table->unique(['account_id', 'entity_type', 'name']);
        });

        Schema::create('taggables', function (Blueprint $table) {
            $table->foreignId('tag_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('entity_id');
            $table->primary(['tag_id', 'entity_id']);
        });

        Schema::create('drop_reasons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->string('name', 150);
            $table->timestamps();
        });

        Schema::create('saved_views', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->string('page', 30);
            $table->string('name', 150);
            $table->json('filter_json');
            $table->json('column_json')->nullable();
            $table->boolean('is_favorite')->default(false);
            $table->json('shared_with')->nullable();
            $table->timestamps();
        });

        Schema::create('custom_field_definitions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->string('entity_type', 30);
            $table->string('category', 100);
            $table->string('name', 150);
            $table->string('field_type', 30);
            $table->string('description')->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_required')->default(false);
            $table->boolean('show_on_creation_form')->default(false);
            $table->timestamps();
        });

        Schema::create('custom_field_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('definition_id')->constrained('custom_field_definitions')->cascadeOnDelete();
            $table->string('label', 150);
            $table->integer('sort_order')->default(0);
        });

        Schema::create('custom_field_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('definition_id')->constrained('custom_field_definitions')->cascadeOnDelete();
            $table->unsignedBigInteger('entity_id');
            $table->text('value_text')->nullable();
            $table->decimal('value_number', 20, 4)->nullable();
            $table->dateTime('value_date')->nullable();
            $table->boolean('value_bool')->nullable();
            $table->unsignedBigInteger('value_option_id')->nullable();
            $table->json('value_json')->nullable();
            $table->unique(['definition_id', 'entity_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('custom_field_values');
        Schema::dropIfExists('custom_field_options');
        Schema::dropIfExists('custom_field_definitions');
        Schema::dropIfExists('saved_views');
        Schema::dropIfExists('drop_reasons');
        Schema::dropIfExists('taggables');
        Schema::dropIfExists('tags');
        Schema::dropIfExists('industries');
    }
};
