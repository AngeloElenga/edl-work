<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Entretiens (cahier §B.4) : créneaux proposés, confirmation, check-in QR, compte rendu et évaluation.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('interviews', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('application_id')->constrained()->cascadeOnDelete();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();

            $table->string('type', 20);
            $table->string('status', 30)->default('proposed')->index();
            $table->timestamp('scheduled_at')->nullable()->index();
            $table->unsignedSmallInteger('duration_minutes')->default(45);

            $table->string('location', 255)->nullable();
            $table->foreignId('commune_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('video_link', 500)->nullable();
            $table->text('instructions')->nullable();
            $table->text('candidate_message')->nullable();

            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('cancel_reason')->nullable();

            $table->timestamp('checked_in_at')->nullable();
            $table->foreignId('checked_in_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamp('completed_at')->nullable();
            $table->text('report')->nullable();
            $table->unsignedTinyInteger('rating')->nullable();
            $table->string('recommendation', 20)->nullable();

            $table->timestamp('reminder_24h_sent_at')->nullable();
            $table->timestamp('reminder_2h_sent_at')->nullable();
            $table->timestamps();
        });

        Schema::create('interview_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('interview_id')->constrained()->cascadeOnDelete();
            $table->timestamp('starts_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('interview_slots');
        Schema::dropIfExists('interviews');
    }
};
