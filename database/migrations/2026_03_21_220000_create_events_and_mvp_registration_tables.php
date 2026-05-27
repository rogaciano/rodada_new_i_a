<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('event_editions', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('edition_code', 20);
            $table->unsignedSmallInteger('year');
            $table->string('venue')->nullable();
            $table->date('starts_at')->nullable();
            $table->date('ends_at')->nullable();
            $table->boolean('is_active')->default(false);
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['event_id', 'edition_code']);
        });

        Schema::create('company_groups', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('event_edition_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->boolean('is_default')->default(false);
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['event_edition_id', 'slug']);
        });

        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('cnpj', 14)->unique();
            $table->string('legal_name');
            $table->string('trade_name')->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 60)->nullable();
            $table->string('type', 20)->default('buyer');
            $table->string('zip_code', 8)->nullable();
            $table->string('street')->nullable();
            $table->string('number', 20)->nullable();
            $table->string('complement')->nullable();
            $table->string('neighborhood')->nullable();
            $table->string('city')->nullable();
            $table->string('state', 2)->nullable();
            $table->string('source', 30)->default('manual');
            $table->jsonb('external_payload')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('people', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('cpf', 11)->unique();
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('phone', 60)->nullable();
            $table->string('zip_code', 8)->nullable();
            $table->string('street')->nullable();
            $table->string('number', 20)->nullable();
            $table->string('complement')->nullable();
            $table->string('neighborhood')->nullable();
            $table->string('city')->nullable();
            $table->string('state', 2)->nullable();
            $table->boolean('is_present')->default(false);
            $table->string('source', 30)->default('manual');
            $table->jsonb('external_payload')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('company_group_companies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_group_id')->constrained()->cascadeOnDelete();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['company_group_id', 'company_id']);
            $table->unique('company_id');
        });

        Schema::create('company_group_people', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_group_id')->constrained()->cascadeOnDelete();
            $table->foreignId('person_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['company_group_id', 'person_id']);
            $table->unique('person_id');
        });

        Schema::create('company_people', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('person_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_primary')->default(false);
            $table->boolean('participates_in_round')->default(false);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['company_id', 'person_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('company_people');
        Schema::dropIfExists('company_group_people');
        Schema::dropIfExists('company_group_companies');
        Schema::dropIfExists('people');
        Schema::dropIfExists('companies');
        Schema::dropIfExists('company_groups');
        Schema::dropIfExists('event_editions');
        Schema::dropIfExists('events');
    }
};
