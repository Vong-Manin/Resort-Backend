<?php

/**
 * Migration: create_chat_messages_table
 * --------------------------------------------------------------------------
 * Persists real Guest <-> Front Desk / Owner chat conversations in MySQL.
 * - guest_id:    Identifies which guest conversation thread this message belongs to.
 * - sender_id:   The actual authenticated user who sent the message.
 * - sender_role: 'guest' | 'admin' | 'owner' for quick UI alignment & unread counts.
 * - read_at:     Timestamp when the opposite party opened and read the message.
 * --------------------------------------------------------------------------
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('chat_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guest_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $table->string('sender_role', 20);
            $table->text('message');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['guest_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_messages');
    }
};
