<?php

/**
 * app/Models/Room.php
 * --------------------------------------------------------------------------
 * Eloquent model for resort suites and private villas (`rooms` table).
 * Automatically casts JSON `amenities` and `gallery` columns to PHP arrays.
 * --------------------------------------------------------------------------
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Room extends Model
{
    protected $fillable = [
        'code',
        'name',
        'category',
        'capacity',
        'price_per_night',
        'status',
        'description',
        'tier',
        'badge',
        'beds',
        'bed',
        'size',
        'rating',
        'view',
        'amenities',
        'gallery',
    ];

    protected function casts(): array
    {
        return [
            'capacity'        => 'integer',
            'price_per_night' => 'float',
            'beds'            => 'integer',
            'size'            => 'integer',
            'rating'          => 'float',
            'amenities'       => 'array',
            'gallery'         => 'array',
        ];
    }

    /**
     * All reservations booked for this room.
     */
    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }
}
