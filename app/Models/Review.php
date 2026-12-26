<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Review extends Model
{
    protected $fillable = [
        'user_id',
        'code',
        'initials',
        'quote',
        'author',
        'country',
        'suite',
        'rating',
        'review_date',
        'categories',
    ];

    protected $casts = [
        'categories' => 'array',
        'rating' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
