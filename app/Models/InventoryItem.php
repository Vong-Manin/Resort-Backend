<?php

/**
 * app/Models/InventoryItem.php
 * --------------------------------------------------------------------------
 * Eloquent model for resort housekeeping and operational inventory
 * (`inventory_items` table).
 * --------------------------------------------------------------------------
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InventoryItem extends Model
{
    protected $fillable = [
        'code',
        'name',
        'category',
        'qty',
        'unit',
        'reorder_level',
    ];

    protected function casts(): array
    {
        return [
            'qty'           => 'integer',
            'reorder_level' => 'integer',
        ];
    }
}
