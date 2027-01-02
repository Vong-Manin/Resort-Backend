<?php

/**
 * app/Models/GuestRequest.php
 * --------------------------------------------------------------------------
 * Eloquent model for guest concierge and contact inquiries
 * (`guest_requests` table).
 * --------------------------------------------------------------------------
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GuestRequest extends Model
{
    protected $fillable = [
        'code',
        'reservation_id',
        'room_id',
        'guest_name',
        'guest_email',
        'dept',
        'priority',
        'note',
        'status',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'resolved_at' => 'datetime',
        ];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }
}
