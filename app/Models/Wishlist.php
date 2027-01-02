<?php

/**
 * app/Models/Wishlist.php
 * --------------------------------------------------------------------------
 * Eloquent model for user-saved rooms and services (`wishlists` table).
 * --------------------------------------------------------------------------
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Wishlist extends Model
{
    protected $fillable = [
        'user_id',
        'item_type',
        'item_id',
    ];

    protected function casts(): array
    {
        return [
            'item_id' => 'integer',
        ];
    }

    /**
     * The user who saved this wishlist item.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
