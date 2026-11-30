<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('operator')->after('password');
            $table->boolean('is_active')->default(true)->after('role');
        });

        Schema::create('stations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('folio_prefix', 6)->unique();
            $table->string('logo_path')->nullable();
            $table->string('color_primary', 7)->default('#1d1aa8');
            $table->string('color_secondary', 7)->default('#e11d48');
            $table->string('whatsapp_number', 13)->nullable();
            $table->timestamps();
        });

        Schema::create('event_types', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('default_duplicate_rule', 20)->default('per_event');
            $table->json('default_questions')->nullable();
            $table->timestamps();
        });

        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('station_id')->constrained();
            $table->foreignId('event_type_id')->constrained();
            $table->foreignId('manager_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('image_path')->nullable();
            $table->dateTime('event_date')->nullable();
            $table->dateTime('registration_opens_at');
            $table->dateTime('registration_closes_at');
            $table->boolean('is_published')->default(false);
            $table->string('duplicate_rule', 20)->default('per_event');
            $table->string('whatsapp_number', 13)->nullable();
            $table->text('whatsapp_template')->nullable();
            $table->timestamps();
            $table->index(['is_published', 'registration_opens_at', 'registration_closes_at'], 'events_window_idx');
        });

        Schema::create('event_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->string('key', 60);
            $table->string('label');
            $table->string('type', 20);
            $table->json('options')->nullable();
            $table->boolean('required')->default(false);
            $table->string('help_text')->nullable();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
            $table->unique(['event_id', 'key']);
        });

        Schema::create('sponsors', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('logo_path')->nullable();
            $table->string('contact_name')->nullable();
            $table->string('contact_phone', 13)->nullable();
            $table->timestamps();
        });

        Schema::create('event_sponsor', function (Blueprint $table) {
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sponsor_id')->constrained()->cascadeOnDelete();
            $table->primary(['event_id', 'sponsor_id']);
        });

        Schema::create('people', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('phone', 13)->unique();
            $table->string('full_name')->nullable();
            $table->string('email')->nullable()->index();
            $table->string('social_handle')->nullable();
            $table->boolean('promo_consent')->default(false);
            $table->timestamp('promo_consent_at')->nullable();
            $table->timestamps();
        });

        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('folio', 20)->unique();
            $table->foreignId('event_id')->constrained();
            $table->foreignId('person_id')->constrained();
            $table->foreignId('sponsor_id')->nullable()->constrained()->nullOnDelete();
            $table->string('full_name');
            $table->string('email')->nullable();
            $table->json('answers')->nullable();
            $table->string('source', 10)->default('web');
            $table->string('dedupe_key', 40)->nullable();
            $table->timestamp('whatsapp_clicked_at')->nullable();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamps();
            $table->unique(['event_id', 'dedupe_key']);
            $table->index(['event_id', 'created_at']);
        });

        Schema::create('consent_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('person_id')->constrained()->cascadeOnDelete();
            $table->foreignId('event_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 20);
            $table->string('notice_version', 20);
            $table->string('channel', 10);
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('blocked_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('person_id')->nullable()->constrained()->nullOnDelete();
            $table->string('phone', 13);
            $table->timestamp('created_at')->useCurrent();
            $table->index(['event_id', 'created_at']);
        });
    }

    public function down(): void
    {
        foreach (['blocked_attempts', 'consent_logs', 'tickets', 'people', 'event_sponsor', 'sponsors', 'event_questions', 'events', 'event_types', 'stations'] as $t) {
            Schema::dropIfExists($t);
        }

        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['role', 'is_active']));
    }
};
