<?php

/**
 * app/Models/ChatMessage.php
 * --------------------------------------------------------------------------
 * Eloquent model for Guest <-> Front Desk / Owner live chat messages
 * (`chat_messages` table).
 * --------------------------------------------------------------------------
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatMessage extends Model
{
    protected $fillable = [
        'guest_id',
        'sender_id',
        'sender_role',
        'message',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }

    /**
     * The guest who owns this conversation thread.
     */
    public function guest(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guest_id');
    }

    /**
     * The user (guest, admin, or owner) who sent this specific message.
     */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }
}
