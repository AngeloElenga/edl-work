<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Interrupteurs de fonctionnalités : état choisi par l'administration
 * (les valeurs par défaut sont dans config/features.php) et comptes pilotes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('feature_flags', function (Blueprint $table) {
            $table->id();
            $table->string('key', 60)->unique();
            $table->string('mode', 10);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Comptes ou organisations qui voient une fonctionnalité en mode « pilote ».
        Schema::create('feature_flag_targets', function (Blueprint $table) {
            $table->id();
            $table->string('feature_key', 60);
            $table->string('target_type', 30);   // user (organization avec le module entreprises)
            $table->unsignedBigInteger('target_id');
            $table->foreignId('added_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['feature_key', 'target_type', 'target_id']);
            $table->index(['target_type', 'target_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feature_flag_targets');
        Schema::dropIfExists('feature_flags');
    }
};
