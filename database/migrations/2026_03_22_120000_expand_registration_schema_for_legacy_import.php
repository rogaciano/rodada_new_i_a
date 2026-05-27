<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('participant_functions', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('legacy_function_id')->nullable()->unique();
            $table->string('name', 100);
            $table->string('slug')->unique();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('participant_statuses', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('legacy_status_id')->nullable()->unique();
            $table->string('name', 120);
            $table->string('code', 20)->nullable();
            $table->string('slug')->unique();
            $table->boolean('is_active')->default(true);
            $table->boolean('can_buy')->default(false);
            $table->boolean('is_representative')->default(false);
            $table->boolean('is_buyer')->default(false);
            $table->boolean('is_seller')->default(false);
            $table->unsignedInteger('badge_start')->nullable();
            $table->unsignedInteger('badge_end')->nullable();
            $table->unsignedInteger('badge_current')->nullable();
            $table->boolean('prints_badge')->default(false);
            $table->boolean('tracks_presence')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('company_categories', function (Blueprint $table) {
            $table->id();
            $table->string('legacy_code', 10)->nullable()->unique();
            $table->string('name', 100);
            $table->string('slug')->unique();
            $table->boolean('sells')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('company_operating_modes', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('legacy_operating_mode_id')->nullable()->unique();
            $table->string('name', 120);
            $table->string('slug')->unique();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('segments', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('legacy_segment_id')->nullable()->unique();
            $table->string('name', 120);
            $table->string('slug')->unique();
            $table->string('color', 30)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::table('event_editions', function (Blueprint $table) {
            $table->unsignedInteger('legacy_event_id')->nullable()->unique()->after('uuid');
        });

        Schema::table('company_groups', function (Blueprint $table) {
            $table->unsignedInteger('legacy_team_id')->nullable()->after('uuid');
            $table->string('team_type', 20)->default('mixed')->after('slug');
            $table->foreignId('primary_company_id')->nullable()->after('event_edition_id')->constrained('companies')->nullOnDelete();
            $table->foreignId('primary_person_id')->nullable()->after('primary_company_id')->constrained('people')->nullOnDelete();
            $table->decimal('expected_business_volume', 15, 2)->nullable()->after('is_default');
            $table->decimal('historical_business_volume', 15, 2)->nullable()->after('expected_business_volume');
        });

        Schema::table('company_groups', function (Blueprint $table) {
            $table->unique(['event_edition_id', 'legacy_team_id']);
        });

        Schema::table('companies', function (Blueprint $table) {
            $table->unsignedInteger('legacy_company_id')->nullable()->unique()->after('uuid');
            $table->foreignId('company_category_id')->nullable()->after('type')->constrained('company_categories')->nullOnDelete();
            $table->foreignId('company_operating_mode_id')->nullable()->after('company_category_id')->constrained('company_operating_modes')->nullOnDelete();
            $table->foreignId('primary_segment_id')->nullable()->after('company_operating_mode_id')->constrained('segments')->nullOnDelete();
            $table->string('state_registration', 30)->nullable()->after('trade_name');
            $table->string('website')->nullable()->after('email');
            $table->text('main_activity_description')->nullable()->after('state');
            $table->string('cnae_code', 20)->nullable()->after('main_activity_description');
            $table->decimal('capital_stock', 15, 2)->nullable()->after('cnae_code');
            $table->string('legal_nature')->nullable()->after('capital_stock');
            $table->string('company_size', 50)->nullable()->after('legal_nature');
            $table->string('registration_status', 50)->nullable()->after('company_size');
            $table->string('establishment_type', 50)->nullable()->after('registration_status');
            $table->date('opened_at')->nullable()->after('establishment_type');
            $table->boolean('is_active')->default(true)->after('opened_at');
            $table->text('notes')->nullable()->after('is_active');
        });

        Schema::table('people', function (Blueprint $table) {
            $table->unsignedInteger('legacy_participant_id')->nullable()->unique()->after('uuid');
            $table->string('identity_document', 30)->nullable()->after('cpf');
            $table->string('mobile_phone', 20)->nullable()->after('phone');
            $table->string('whatsapp', 20)->nullable()->after('mobile_phone');
            $table->boolean('is_blocked')->default(false)->after('state');
            $table->date('birth_date')->nullable()->after('is_blocked');
            $table->string('gender', 1)->nullable()->after('birth_date');
            $table->unsignedInteger('legacy_last_event_id')->nullable()->after('gender');
            $table->text('notes')->nullable()->after('legacy_last_event_id');
        });

        Schema::table('company_group_companies', function (Blueprint $table) {
            $table->dropUnique('company_group_companies_company_id_unique');
        });

        Schema::table('company_group_people', function (Blueprint $table) {
            $table->dropUnique('company_group_people_person_id_unique');
            $table->foreignId('participant_status_id')->nullable()->after('person_id')->constrained('participant_statuses')->nullOnDelete();
            $table->boolean('is_present')->default(false)->after('participant_status_id');
            $table->string('badge_code', 30)->nullable()->after('is_present');
            $table->string('rfid_tag', 50)->nullable()->after('badge_code');
            $table->text('notes')->nullable()->after('rfid_tag');
        });

        Schema::table('company_people', function (Blueprint $table) {
            $table->foreignId('participant_function_id')->nullable()->after('person_id')->constrained('participant_functions')->nullOnDelete();
            $table->string('legacy_badge_code', 30)->nullable()->after('participates_in_round');
            $table->date('started_at')->nullable()->after('legacy_badge_code');
            $table->date('ended_at')->nullable()->after('started_at');
        });

        Schema::create('company_segments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('segment_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
            $table->unique(['company_id', 'segment_id']);
        });

        Schema::create('event_edition_companies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_edition_id')->constrained()->cascadeOnDelete();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['event_edition_id', 'company_id']);
        });

        Schema::create('event_edition_people', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_edition_id')->constrained()->cascadeOnDelete();
            $table->foreignId('person_id')->constrained()->cascadeOnDelete();
            $table->foreignId('participant_status_id')->nullable()->constrained('participant_statuses')->nullOnDelete();
            $table->boolean('is_present')->default(false);
            $table->string('badge_code', 30)->nullable();
            $table->timestamp('checked_in_at')->nullable();
            $table->timestamp('checked_out_at')->nullable();
            $table->timestamps();
            $table->unique(['event_edition_id', 'person_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_edition_people');
        Schema::dropIfExists('event_edition_companies');
        Schema::dropIfExists('company_segments');

        Schema::table('company_people', function (Blueprint $table) {
            $table->dropConstrainedForeignId('participant_function_id');
            $table->dropColumn(['legacy_badge_code', 'started_at', 'ended_at']);
        });

        Schema::table('company_group_people', function (Blueprint $table) {
            $table->dropConstrainedForeignId('participant_status_id');
            $table->dropColumn(['is_present', 'badge_code', 'rfid_tag', 'notes']);
            $table->unique('person_id');
        });

        Schema::table('company_group_companies', function (Blueprint $table) {
            $table->unique('company_id');
        });

        Schema::table('people', function (Blueprint $table) {
            $table->dropColumn([
                'legacy_participant_id',
                'identity_document',
                'mobile_phone',
                'whatsapp',
                'is_blocked',
                'birth_date',
                'gender',
                'legacy_last_event_id',
                'notes',
            ]);
        });

        Schema::table('companies', function (Blueprint $table) {
            $table->dropConstrainedForeignId('company_category_id');
            $table->dropConstrainedForeignId('company_operating_mode_id');
            $table->dropConstrainedForeignId('primary_segment_id');
            $table->dropColumn([
                'legacy_company_id',
                'state_registration',
                'website',
                'main_activity_description',
                'cnae_code',
                'capital_stock',
                'legal_nature',
                'company_size',
                'registration_status',
                'establishment_type',
                'opened_at',
                'is_active',
                'notes',
            ]);
        });

        Schema::table('company_groups', function (Blueprint $table) {
            $table->dropUnique('company_groups_event_edition_id_legacy_team_id_unique');
            $table->dropConstrainedForeignId('primary_company_id');
            $table->dropConstrainedForeignId('primary_person_id');
            $table->dropColumn([
                'legacy_team_id',
                'team_type',
                'expected_business_volume',
                'historical_business_volume',
            ]);
        });

        Schema::table('event_editions', function (Blueprint $table) {
            $table->dropColumn('legacy_event_id');
        });

        Schema::dropIfExists('segments');
        Schema::dropIfExists('company_operating_modes');
        Schema::dropIfExists('company_categories');
        Schema::dropIfExists('participant_statuses');
        Schema::dropIfExists('participant_functions');
    }
};
