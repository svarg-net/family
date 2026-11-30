<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->uuid('idempotency_key')->nullable()->unique()->after('id');

            if (!Schema::hasColumn('transactions', 'family_id')) {
                $table->foreignId('family_id')->nullable()->after('user_id')->constrained()->nullOnDelete();
            }

            $table->string('fiscal_fingerprint')->nullable()->after('type');
            $table->unique(['fiscal_fingerprint'], 'tx_fiscal_fingerprint_unique');
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropUnique('tx_fiscal_fingerprint_unique');
            $table->dropUnique(['idempotency_key']);
            $table->dropColumn(['idempotency_key', 'fiscal_fingerprint']);
            // family_id не удаляем, если он нужен для других связей
        });
    }
};
