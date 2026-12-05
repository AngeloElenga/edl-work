<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Formations (cahier §D) : catalogue, contenus en ligne, quiz et examens, séances en présentiel
 * ou en classe virtuelle, inscriptions, présence QR, attestations vérifiables, avis, favoris,
 * formations internes des organisations.
 *
 * Aucun paiement en ligne ici (module Finances, après validation juridique et partenaire) :
 * l'organisme confirme lui-même les règlements reçus.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('course_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 100)->unique();
            $table->timestamps();
        });

        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('course_categories')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();

            $table->string('title', 150);
            $table->string('slug', 190)->unique();
            $table->string('summary', 300);
            $table->text('description');
            $table->text('objectives')->nullable();
            $table->text('prerequisites')->nullable();
            $table->text('audience')->nullable();

            $table->string('level', 20)->default('all');
            $table->string('language', 5)->default('fr');
            $table->string('format', 20);
            $table->string('visibility', 20)->default('public');
            $table->unsignedSmallInteger('duration_hours')->nullable();
            $table->unsignedSmallInteger('capacity')->nullable();
            $table->date('enrollment_deadline')->nullable();

            // Prix en unités entières de la devise ; null = gratuite.
            $table->unsignedInteger('price_amount')->nullable();
            $table->string('price_currency', 3)->nullable();

            $table->string('certificate_type', 20)->default('none');
            $table->unsignedTinyInteger('pass_score')->default(70);
            $table->unsignedTinyInteger('attendance_threshold')->default(80);

            $table->string('cover_path')->nullable();
            $table->string('status', 20)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->string('moderation_reason', 1000)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'visibility', 'published_at']);
        });

        Schema::create('course_skill', function (Blueprint $table) {
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('skill_id')->constrained()->cascadeOnDelete();
            $table->primary(['course_id', 'skill_id']);
        });

        Schema::create('course_instructors', function (Blueprint $table) {
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['course_id', 'user_id']);
        });

        Schema::create('course_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->string('title', 150);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('lessons', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('section_id')->nullable()->constrained('course_sections')->nullOnDelete();
            $table->string('title', 150);
            $table->string('type', 20);
            $table->longText('content')->nullable();
            $table->string('video_url', 500)->nullable();
            $table->string('external_url', 500)->nullable();
            $table->string('file_path')->nullable();
            $table->string('file_name')->nullable();
            $table->unsignedSmallInteger('duration_minutes')->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->boolean('is_preview')->default(false);
            $table->boolean('is_final_exam')->default(false);
            $table->unsignedTinyInteger('pass_score')->nullable();
            $table->unsignedTinyInteger('max_attempts')->nullable();
            $table->timestamps();
        });

        Schema::create('quiz_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lesson_id')->constrained()->cascadeOnDelete();
            $table->text('prompt');
            $table->string('kind', 20)->default('single');
            $table->json('options');
            $table->json('correct');
            $table->text('explanation')->nullable();
            $table->unsignedTinyInteger('points')->default(1);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('course_sessions', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->string('title', 150)->nullable();
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->string('mode', 20)->default('in_person');
            $table->string('meeting_url', 500)->nullable();
            $table->foreignId('city_id')->nullable()->constrained()->nullOnDelete();
            $table->string('locality', 150)->nullable();
            $table->foreignId('commune_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('quartier_id')->nullable()->constrained()->nullOnDelete();
            $table->string('quartier_name', 150)->nullable();
            $table->string('address', 255)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('status', 20)->default('scheduled');
            $table->string('cancel_reason', 500)->nullable();
            $table->timestamp('reminder_sent_at')->nullable();
            $table->timestamps();

            $table->index(['course_id', 'starts_at']);
        });

        Schema::create('enrollments', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20);
            $table->string('payment_status', 20);
            $table->unsignedInteger('amount')->nullable();
            $table->string('currency', 3)->nullable();
            $table->string('payment_reference', 100)->nullable();
            $table->foreignId('payment_confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('payment_confirmed_at')->nullable();
            $table->unsignedTinyInteger('progress_percent')->default(0);
            $table->unsignedTinyInteger('final_score')->nullable();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('due_at')->nullable();
            $table->timestamp('enrolled_at');
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancel_reason', 500)->nullable();
            $table->timestamps();

            $table->unique(['course_id', 'user_id']);
            $table->index(['user_id', 'status']);
        });

        Schema::create('lesson_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enrollment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lesson_id')->constrained()->cascadeOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->unsignedTinyInteger('best_score')->nullable();
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->timestamps();

            $table->unique(['enrollment_id', 'lesson_id']);
        });

        Schema::create('quiz_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enrollment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lesson_id')->constrained()->cascadeOnDelete();
            $table->json('answers');
            $table->unsignedTinyInteger('score');
            $table->boolean('passed');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('session_attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('session_id')->constrained('course_sessions')->cascadeOnDelete();
            $table->foreignId('enrollment_id')->constrained()->cascadeOnDelete();
            $table->timestamp('checked_in_at');
            $table->string('method', 10);
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['session_id', 'enrollment_id']);
        });

        Schema::create('certificates', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->foreignId('enrollment_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);
            // Copies figées au moment de la délivrance : l'attestation ne change pas si la fiche change.
            $table->string('holder_name', 200);
            $table->string('course_title', 150);
            $table->string('issuer_name', 200);
            $table->string('result', 100)->nullable();
            $table->timestamp('issued_at');
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('revoked_at')->nullable();
            $table->foreignId('revoked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('revoke_reason', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('course_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->text('comment')->nullable();
            $table->timestamp('hidden_at')->nullable();
            $table->timestamps();

            $table->unique(['course_id', 'user_id']);
        });

        Schema::create('saved_courses', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->timestamp('created_at')->nullable();
            $table->primary(['user_id', 'course_id']);
        });
    }

    public function down(): void
    {
        foreach (['saved_courses', 'course_reviews', 'certificates', 'session_attendances', 'quiz_attempts', 'lesson_progress', 'enrollments', 'course_sessions', 'quiz_questions', 'lessons', 'course_sections', 'course_instructors', 'course_skill', 'courses', 'course_categories'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
