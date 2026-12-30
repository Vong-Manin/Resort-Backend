<?php

/**
 * database/migrations/2026_12_29_000001_create_notifications_table.php
 * Stores per-user notifications with smart deep-link targets for the frontend.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            // Cascade delete removes notifications automatically if a user account is deleted
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // Category for UI icon/badge styling: booking | service | inquiry | profile | system
            $table->string('type', 32)->default('system');
            $table->string('title', 160);
            $table->text('body');
            // Optional deep-link targets used by NotificationBellMenu click handler
            $table->string('target_page', 40)->nullable(); // e.g. "account", "suites"
            $table->string('target_tab', 40)->nullable();  // e.g. "stays", "wishlist", "profile"
            $table->timestamp('read_at')->nullable()->index();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
