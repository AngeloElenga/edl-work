<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->string('edl_id', 13)->unique()->comment('Identifiant public EDL-XXXX-XXXX');

            $table->string('first_name', 100);
            $table->string('last_name', 100);

            // Au moins l'un des deux est obligatoire (contrôlé par la validation).
            $table->string('email')->nullable()->unique();
            $table->string('phone', 20)->nullable()->unique()->comment('Format international E.164, ex. +243812345678');
            $table->timestamp('email_verified_at')->nullable();
            $table->timestamp('phone_verified_at')->nullable();

            // Nullable : un compte peut se connecter uniquement par OTP.
            $table->string('password')->nullable();
            $table->rememberToken();

            $table->string('status', 20)->default('active')->index();
            $table->unsignedTinyInteger('trust_level')->default(1)->comment('1 à 5, voir App\Enums\TrustLevel');
            $table->string('locale', 5)->default('fr');

            $table->timestamp('terms_accepted_at')->nullable();
            $table->timestamp('last_login_at')->nullable();
            $table->timestamp('suspended_at')->nullable();

            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
