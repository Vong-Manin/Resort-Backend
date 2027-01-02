<?php

/**
 * app/Models/Staff.php
 * --------------------------------------------------------------------------
 * Eloquent model for resort staff directory (`staff` table).
 * --------------------------------------------------------------------------
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Staff extends Model
{
    protected $table = 'staff';

    protected $fillable = [
        'code',
        'name',
        'role',
        'department',
        'email',
        'phone',
        'salary',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'salary' => 'float',
        ];
    }
}
