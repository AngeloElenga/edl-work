<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Journal des appels à l'IA : coût, durée, réussite. Jamais le contenu envoyé (données personnelles).
        Schema::create('ai_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('feature', 50)->index();
            $table->string('provider', 30);
            $table->string('model', 100)->nullable();
            $table->unsignedInteger('input_tokens')->default(0);
            $table->unsignedInteger('output_tokens')->default(0);
            $table->unsignedInteger('cost_micro_cents')->default(0)->comment('millionièmes de centime de dollar');
            $table->string('status', 20)->index();
            $table->string('error', 255)->nullable();
            $table->unsignedInteger('duration_ms')->default(0);
            $table->timestamp('created_at')->useCurrent()->index();
        });

        // Avis de modération sur une offre (règles + IA) : une aide pour l'équipe, jamais une sanction automatique.
        Schema::table('job_offers', function (Blueprint $table) {
            $table->string('review_risk', 10)->nullable()->index()->after('moderation_reason');
            $table->json('review_reasons')->nullable()->after('review_risk');
            $table->timestamp('reviewed_at')->nullable()->after('review_reasons');
        });
    }

    public function down(): void
    {
        Schema::table('job_offers', function (Blueprint $table) {
            $table->dropColumn(['review_risk', 'review_reasons', 'reviewed_at']);
        });
        Schema::dropIfExists('ai_requests');
    }
};
