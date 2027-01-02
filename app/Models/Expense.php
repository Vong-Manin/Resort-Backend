<?php

/**
 * app/Models/Expense.php
 * --------------------------------------------------------------------------
 * Eloquent model for resort operational expenses (`expenses` table).
 * --------------------------------------------------------------------------
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Expense extends Model
{
    protected $fillable = [
        'code',
        'expense_date',
        'title',
        'category',
        'vendor',
        'amount',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'float',
        ];
    }

    /**
     * The owner or admin user who recorded this expense.
     */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
