<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Транзакции: разделяем на категории доходов и расходов
        Schema::table('transactions', function (Blueprint $table) {
            // Внешний ключ уже удалён в предыдущей миграции, просто удаляем колонку
            $table->dropColumn('category_id');

            $table->foreignId('expense_category_id')->nullable()->constrained('expense_categories')->nullOnDelete();
            $table->foreignId('income_category_id')->nullable()->constrained('income_categories')->nullOnDelete();
        });

        // 2. Товары в списках покупок: используем shopping категории
        Schema::table('shopping_items', function (Blueprint $table) {
            $table->dropColumn('category_id');

            $table->foreignId('shopping_category_id')->nullable()->constrained('shopping_categories')->nullOnDelete();
        });

        // 3. Задачи: используем task категории
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropColumn('category_id');

            $table->foreignId('task_category_id')->nullable()->constrained('task_categories')->nullOnDelete();
        });

        // 4. Счета: удаляем category_id (счета — это самостоятельная сущность)
        Schema::table('accounts', function (Blueprint $table) {
            $table->dropColumn('category_id');
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropForeign(['expense_category_id']);
            $table->dropForeign(['income_category_id']);
            $table->dropColumn(['expense_category_id', 'income_category_id']);

            $table->foreignId('category_id')->nullable();
        });

        Schema::table('shopping_items', function (Blueprint $table) {
            $table->dropForeign(['shopping_category_id']);
            $table->dropColumn('shopping_category_id');

            $table->foreignId('category_id')->nullable();
        });

        Schema::table('tasks', function (Blueprint $table) {
            $table->dropForeign(['task_category_id']);
            $table->dropColumn('task_category_id');

            $table->foreignId('category_id')->nullable();
        });

        Schema::table('accounts', function (Blueprint $table) {
            $table->foreignId('category_id')->nullable();
        });
    }
};
