<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Services : sous-traitance et prestations (cahier §C).
 *
 * Prestataires et réalisations, missions publiées par des particuliers ou des organisations,
 * devis comparables, contrat numérique signé par les deux parties, jalons, livrables,
 * corrections, réception, pointage sur place par QR, messagerie, litiges avec médiation, avis.
 *
 * Aucun argent ne transite par la plateforme ici (module Finances, après validation juridique et
 * partenaire) : le client déclare un règlement, le prestataire confirme l'avoir reçu.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 100)->unique();
            $table->string('icon', 40)->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('provider_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('headline', 150);
            $table->text('bio')->nullable();
            $table->unsignedTinyInteger('years_experience')->nullable();
            // Tarif indicatif, en unités entières de la devise.
            $table->unsignedInteger('rate_amount')->nullable();
            $table->string('rate_currency', 3)->nullable();
            $table->string('rate_unit', 20)->nullable();
            $table->string('availability', 20)->default('available');
            $table->boolean('works_remotely')->default(false);
            $table->unsignedSmallInteger('travel_radius_km')->nullable();

            $table->foreignId('city_id')->nullable()->constrained()->nullOnDelete();
            $table->string('locality', 150)->nullable();
            $table->foreignId('commune_id')->nullable()->constrained()->nullOnDelete();

            $table->boolean('is_listed')->default(true);
            $table->unsignedInteger('completed_contracts')->default(0);
            $table->decimal('rating_avg', 3, 2)->nullable();
            $table->unsignedInteger('rating_count')->default(0);
            $table->timestamps();

            $table->index(['is_listed', 'availability']);
        });

        Schema::create('provider_service_category', function (Blueprint $table) {
            $table->foreignId('provider_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_category_id')->constrained()->cascadeOnDelete();
            $table->primary(['provider_profile_id', 'service_category_id'], 'provider_category_primary');
        });

        Schema::create('portfolio_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('provider_profile_id')->constrained()->cascadeOnDelete();
            $table->string('title', 150);
            $table->text('description')->nullable();
            $table->string('image_path')->nullable();
            $table->string('url', 500)->nullable();
            $table->date('completed_on')->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('missions', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->string('reference', 20)->unique();
            $table->foreignId('client_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('organization_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('service_categories')->nullOnDelete();

            $table->string('title', 150);
            $table->string('slug', 190)->unique();
            $table->text('description');
            $table->text('deliverables')->nullable();

            $table->string('budget_type', 20)->default('fixed');
            $table->unsignedInteger('budget_min')->nullable();
            $table->unsignedInteger('budget_max')->nullable();
            $table->string('currency', 3)->default('USD');

            $table->string('workplace', 20)->default('on_site');
            $table->foreignId('city_id')->nullable()->constrained()->nullOnDelete();
            $table->string('locality', 150)->nullable();
            $table->foreignId('commune_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('quartier_id')->nullable()->constrained()->nullOnDelete();
            $table->string('quartier_name', 150)->nullable();
            // Adresse et position précises : communiquées au seul prestataire retenu.
            $table->string('address', 255)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();

            $table->date('starts_on')->nullable();
            $table->date('deadline_on')->nullable();
            $table->unsignedSmallInteger('duration_days')->nullable();
            $table->boolean('is_urgent')->default(false);
            $table->string('visibility', 20)->default('public');
            $table->date('quotes_until')->nullable();

            $table->string('status', 20)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->timestamp('awarded_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancel_reason', 1000)->nullable();
            $table->string('moderation_reason', 1000)->nullable();
            $table->string('review_risk', 10)->nullable();
            $table->json('review_reasons')->nullable();
            $table->unsignedInteger('views_count')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'visibility', 'published_at']);
        });

        Schema::create('mission_skill', function (Blueprint $table) {
            $table->foreignId('mission_id')->constrained()->cascadeOnDelete();
            $table->foreignId('skill_id')->constrained()->cascadeOnDelete();
            $table->primary(['mission_id', 'skill_id']);
        });

        Schema::create('mission_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mission_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->string('name', 200);
            $table->unsignedInteger('size')->default(0);
            $table->timestamps();
        });

        Schema::create('mission_invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mission_id')->constrained()->cascadeOnDelete();
            $table->foreignId('provider_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('invited_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['mission_id', 'provider_id']);
        });

        Schema::create('quotes', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('mission_id')->constrained()->cascadeOnDelete();
            $table->foreignId('provider_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedInteger('amount');
            $table->string('currency', 3);
            $table->unsignedSmallInteger('delivery_days');
            $table->date('starts_on')->nullable();
            $table->text('message');
            $table->json('milestones');
            $table->text('warranty')->nullable();
            $table->text('conditions')->nullable();
            $table->date('valid_until')->nullable();
            $table->boolean('ai_assisted')->default(false);
            $table->string('status', 20)->default('submitted');
            $table->boolean('shortlisted')->default(false);
            $table->string('decision_reason', 1000)->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();

            $table->unique(['mission_id', 'provider_id']);
            $table->index(['provider_id', 'status']);
        });

        Schema::create('contracts', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->string('reference', 20)->unique();
            $table->foreignId('mission_id')->constrained()->cascadeOnDelete();
            $table->foreignId('quote_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('provider_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('organization_id')->nullable()->constrained()->nullOnDelete();

            // Contenu figé au moment de la signature (cahier §C.4).
            $table->string('title', 150);
            $table->text('scope');
            $table->unsignedInteger('amount');
            $table->string('currency', 3);
            $table->date('starts_on')->nullable();
            $table->date('due_on')->nullable();
            $table->text('payment_terms');
            $table->text('acceptance_terms');
            $table->text('warranty_terms')->nullable();
            $table->text('cancellation_terms');
            $table->text('dispute_terms');
            $table->string('terms_hash', 64);

            $table->string('status', 20)->default('pending_signature');
            $table->timestamp('client_signed_at')->nullable();
            $table->string('client_signed_ip', 45)->nullable();
            $table->foreignId('client_signed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('provider_signed_at')->nullable();
            $table->string('provider_signed_ip', 45)->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('cancel_reason', 1000)->nullable();
            $table->timestamps();

            $table->index(['client_id', 'status']);
            $table->index(['provider_id', 'status']);
        });

        Schema::create('contract_milestones', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('contract_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position')->default(0);
            $table->string('title', 150);
            $table->text('description')->nullable();
            $table->unsignedInteger('amount');
            $table->date('due_on')->nullable();
            $table->string('status', 20)->default('pending');
            $table->unsignedSmallInteger('revision_count')->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('reminded_at')->nullable();

            $table->string('payment_status', 20)->default('unpaid');
            $table->string('payment_method', 30)->nullable();
            $table->string('payment_reference', 100)->nullable();
            $table->timestamp('payment_declared_at')->nullable();
            $table->timestamp('payment_confirmed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('deliverables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('milestone_id')->constrained('contract_milestones')->cascadeOnDelete();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('message');
            $table->json('links')->nullable();
            $table->string('status', 20)->default('submitted');
            $table->text('review_note')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('deliverable_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('deliverable_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->string('name', 200);
            $table->unsignedInteger('size')->default(0);
            $table->timestamps();
        });

        Schema::create('contract_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contract_id')->constrained()->cascadeOnDelete();
            // Sans auteur : événement du contrat écrit par la plateforme (signature, livraison…).
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('body');
            $table->string('file_path')->nullable();
            $table->string('file_name', 200)->nullable();
            $table->timestamps();

            $table->index(['contract_id', 'id']);
        });

        Schema::create('mission_check_ins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contract_id')->constrained()->cascadeOnDelete();
            $table->foreignId('provider_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('checked_in_at');
            // Position facultative, avec l'accord du prestataire, au moment du pointage seulement.
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->unsignedInteger('distance_m')->nullable();
            $table->timestamps();
        });

        Schema::create('disputes', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->string('reference', 20)->unique();
            $table->foreignId('contract_id')->constrained()->cascadeOnDelete();
            $table->foreignId('milestone_id')->nullable()->constrained('contract_milestones')->nullOnDelete();
            $table->foreignId('opened_by')->constrained('users')->cascadeOnDelete();
            $table->string('reason', 30);
            $table->text('description');
            $table->text('desired_outcome');
            $table->string('status', 20)->default('open');
            $table->string('outcome', 30)->nullable();
            $table->string('contract_action', 20)->nullable();
            $table->text('resolution')->nullable();
            $table->foreignId('mediator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('mediation_started_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->string('previous_contract_status', 20)->nullable();
            $table->timestamps();

            $table->index('status');
        });

        Schema::create('dispute_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dispute_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('is_mediator')->default(false);
            $table->text('body');
            $table->string('file_path')->nullable();
            $table->string('file_name', 200)->nullable();
            $table->timestamps();
        });

        Schema::create('service_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contract_id')->constrained()->cascadeOnDelete();
            $table->foreignId('author_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('users')->cascadeOnDelete();
            // Rôle de la personne évaluée dans le contrat : provider ou client.
            $table->string('subject_role', 20);
            $table->unsignedTinyInteger('rating');
            $table->unsignedTinyInteger('quality')->nullable();
            $table->unsignedTinyInteger('timeliness')->nullable();
            $table->unsignedTinyInteger('communication')->nullable();
            $table->text('comment')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->boolean('is_hidden')->default(false);
            $table->timestamps();

            $table->unique(['contract_id', 'author_id']);
            $table->index(['subject_id', 'subject_role', 'published_at']);
        });
    }

    public function down(): void
    {
        foreach (['service_reviews', 'dispute_messages', 'disputes', 'mission_check_ins', 'contract_messages', 'deliverable_files', 'deliverables',
            'contract_milestones', 'contracts', 'quotes', 'mission_invitations', 'mission_attachments', 'mission_skill', 'missions',
            'portfolio_items', 'provider_service_category', 'provider_profiles', 'service_categories'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
