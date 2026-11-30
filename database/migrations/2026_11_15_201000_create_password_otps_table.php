<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * OTP lupa password. Terpisah dari reset password admin (yang langsung
 * mengganti password tanpa tabel tambahan).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('password_otps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('email');
            $table->string('otp_hash');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->dateTime('expires_at');
            $table->dateTime('verified_at')->nullable();
            $table->dateTime('used_at')->nullable();
            $table->dateTime('last_sent_at');
            $table->timestamps();

            $table->index(['user_id', 'used_at']);
            $table->index('email');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('password_otps');
    }
};
