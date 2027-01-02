<?php

/**
 * app/Models/Service.php
 * --------------------------------------------------------------------------
 * Eloquent model for resort services such as Dining, Spa, and Excursions
 * (`services` table).
 * --------------------------------------------------------------------------
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    protected $fillable = [
        'code',
        'name',
        'category',
        'unit_type',
        'stock_quantity',
        'capacity_per_unit',
        'price',
        'duration',
        'duration_minutes',
        'active',
        'description',
        'image',
    ];

    protected function casts(): array
    {
        return [
            'stock_quantity'    => 'integer',
            'capacity_per_unit' => 'integer',
            'price'             => 'float',
            'duration_minutes'  => 'integer',
            'active'            => 'boolean',
        ];
    }
}
