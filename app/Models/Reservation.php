<?php

/**
 * app/Models/Reservation.php
 * --------------------------------------------------------------------------
 * Eloquent model for guest room and package bookings (`reservations` table).
 * Automatically casts `services` JSON column to an array.
 * --------------------------------------------------------------------------
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reservation extends Model
{
    protected $fillable = [
        'booking_code',
        'user_id',
        'room_id',
        'package_id',
        'guest_name',
        'guest_email',
        'guest_phone',
        'check_in',
        'check_out',
        'nights',
        'guests',
        'services',
        'total_amount',
        'status',
        'payment_status',
        'payment_method',
    ];

    protected function casts(): array
    {
        return [
            'nights'       => 'integer',
            'guests'       => 'integer',
            'services'     => 'array',
            'total_amount' => 'float',
        ];
    }

    /**
     * The registered user who made this reservation (nullable for walk-ins).
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The suite or villa assigned to this reservation.
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    /**
     * Optional curated stay package applied to this reservation.
     */
    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }
}
