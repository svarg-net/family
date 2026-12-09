<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('shopping_list_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shopping_list_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // Тип события: item_added, item_updated, item_deleted, item_toggled, list_updated, list_completed
            $table->string('event_type', 50);
            $table->string('description', 255);
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->index(['shopping_list_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shopping_list_events');
    }
};
