<?php

/**
 * database/migrations/2026_12_29_000002_create_wishlists_table.php
 * Stores saved Suites/Villas ("room") and Dining/Activities ("service") per user.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('wishlists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // "room" maps to rooms.id; "service" maps to services.id
            $table->string('item_type', 20);
            $table->unsignedBigInteger('item_id');
            $table->timestamps();

            // Prevent duplicate saves of the same item by the same user
            $table->unique(['user_id', 'item_type', 'item_id']);
            $table->index(['user_id', 'item_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wishlists');
    }
};
