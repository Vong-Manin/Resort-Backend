<?php

/**
 * app/Models/Package.php
 * --------------------------------------------------------------------------
 * Eloquent model for curated resort stay packages (`packages` table).
 * Linked to `package_items` and `reservations`.
 * --------------------------------------------------------------------------
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Package extends Model
{
    protected $fillable = [
        'code',
        'name',
        'slug',
        'description',
        'image',
        'image_public_id',
        'original_price',
        'package_price',
        'nights',
        'max_guests',
        'stock_quantity',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'original_price' => 'float',
            'package_price'  => 'float',
            'nights'         => 'integer',
            'max_guests'     => 'integer',
            'stock_quantity' => 'integer',
            'active'         => 'boolean',
        ];
    }

    /**
     * Individual inclusions bundled inside this package.
     */
    public function items(): HasMany
    {
        return $this->hasMany(PackageItem::class);
    }

    /**
     * Reservations that selected this curated package.
     */
    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }
}
