<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Profil personnel et professionnel (cahier §A.2, §A.3) : un par utilisateur.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();

            $table->string('headline', 150)->nullable()->comment('Titre professionnel, ex. Électricien bâtiment');
            $table->text('bio')->nullable();
            $table->string('avatar_path')->nullable();
            $table->date('birth_date')->nullable();

            // Localisation (Module H) : commune/quartier, ou saisie manuelle si le quartier n'est pas listé.
            $table->foreignId('city_id')->nullable()->constrained()->nullOnDelete();
            $table->string('locality', 150)->nullable();
            $table->foreignId('commune_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('quartier_id')->nullable()->constrained()->nullOnDelete();
            $table->string('quartier_name', 150)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->timestamp('location_updated_at')->nullable();

            $table->string('availability', 30)->nullable();
            $table->json('languages')->nullable();
            $table->string('website', 255)->nullable();
            $table->string('linkedin_url', 255)->nullable();

            // Visibilité par groupe d'informations : public, members, private.
            $table->json('visibility')->nullable();

            $table->timestamps();
        });

        Schema::create('skills', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 100)->unique();
            $table->timestamps();
        });

        Schema::create('skill_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('skill_id')->constrained()->cascadeOnDelete();
            $table->string('level', 20)->default('intermediate');
            $table->timestamps();

            $table->unique(['user_id', 'skill_id']);
        });

        Schema::create('experiences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('position', 150);
            $table->string('company_name', 150);
            $table->foreignId('city_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('commune_id')->nullable()->constrained()->nullOnDelete();
            $table->string('location', 150)->nullable();
            $table->string('employment_type', 30)->nullable();
            $table->text('description')->nullable();
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->boolean('is_current')->default(false);
            // Vérification par l'employeur : Module E (passeport professionnel).
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'start_date']);
        });

        Schema::create('educations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('institution', 150);
            $table->string('diploma', 150);
            $table->string('level', 30)->nullable();
            $table->string('field_of_study', 150)->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->boolean('is_current')->default(false);
            $table->text('description')->nullable();
            // Diplôme contrôlé par un agent : Module E.
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'end_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('educations');
        Schema::dropIfExists('experiences');
        Schema::dropIfExists('skill_user');
        Schema::dropIfExists('skills');
        Schema::dropIfExists('user_profiles');
    }
};
