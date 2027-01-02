<?php

/**
 * app/Models/Payroll.php
 * --------------------------------------------------------------------------
 * Eloquent model for staff payroll records (`payrolls` table).
 * --------------------------------------------------------------------------
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payroll extends Model
{
    protected $fillable = [
        'staff_id',
        'period',
        'base_salary',
        'bonus',
        'deductions',
        'net_amount',
        'status',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'base_salary' => 'float',
            'bonus'       => 'float',
            'deductions'  => 'float',
            'net_amount'  => 'float',
            'paid_at'     => 'datetime',
        ];
    }
}
