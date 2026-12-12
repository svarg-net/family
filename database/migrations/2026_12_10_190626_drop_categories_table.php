<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Удаляем внешние ключи из зависимых таблиц
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropForeign(['category_id']);
        });

        Schema::table('accounts', function (Blueprint $table) {
            $table->dropForeign(['category_id']);
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->dropForeign(['category_id']);
        });

        Schema::table('shopping_items', function (Blueprint $table) {
            $table->dropForeign(['category_id']);
        });

        // 2. Теперь удаляем саму таблицу
        Schema::dropIfExists('categories');
    }

    public function down(): void
    {
        // Откат не нужен, так как мы создаём новые таблицы
    }
};
