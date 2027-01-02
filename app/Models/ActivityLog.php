<?php

/**
 * app/Models/ActivityLog.php
 * --------------------------------------------------------------------------
 * Eloquent model for system audit and activity logs (`activity_logs` table).
 * --------------------------------------------------------------------------
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    protected $fillable = [
        'user_id',
        'action',
        'module',
        'description',
        'ip_address',
    ];
}
