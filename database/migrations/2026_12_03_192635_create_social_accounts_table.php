<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('social_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('provider'); // vk, google, yandex
            $table->string('provider_user_id')->unique(); // ID пользователя в VK/Google/Yandex
            $table->string('avatar')->nullable();
            $table->timestamps();

            // Один пользователь может иметь несколько аккаунтов от разных провайдеров
            $table->unique(['provider', 'provider_user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('social_accounts');
    }
};
