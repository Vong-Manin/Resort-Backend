<?php

/**
 * User.php
 * --------------------------------------------------------------------------
 * Authenticated user model for Sea Breeze Resort (Guest, Admin, Owner).
 * Persists contact details (`country`, `phone`, `phone_verified_at`),
 * Cloudinary avatar metadata, and 2FA / OAuth fields.
 * --------------------------------------------------------------------------
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'country',
        'phone',
        'avatar',
        'avatar_public_id',
        'role',
        'provider',
        'two_fa_enabled',
        'is_active',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'last_login_at'     => 'datetime',
            'password'          => 'hashed',
            'two_fa_enabled'    => 'boolean',
            'is_active'         => 'boolean',
        ];
    }
}
