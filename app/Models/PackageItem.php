<?php

/**
 * app/Models/PackageItem.php
 * --------------------------------------------------------------------------
 * Eloquent model for individual items/perks inside a curated stay package
 * (`package_items` table).
 * --------------------------------------------------------------------------
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PackageItem extends Model
{
    protected $fillable = [
        'package_id',
        'item_type',
        'item_id',
        'quantity',
    ];

    protected function casts(): array
    {
        return [
            'package_id' => 'integer',
            'item_id'    => 'integer',
            'quantity'   => 'integer',
        ];
    }

    /**
     * The parent package that owns this item.
     */
    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }
}
