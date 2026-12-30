<?php

/**
 * GoogleAuthController.php
 * --------------------------------------------------------------------------
 * Handles stateless Google OAuth login via Laravel Socialite and issues a
 * Sanctum Bearer token for the Next.js frontend.
 * --------------------------------------------------------------------------
 */

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class GoogleAuthController extends Controller
{
    /**
     * Redirect the user to Google's OAuth consent screen.
     * Endpoint: GET /api/auth/google/redirect
     */
    public function redirect()
    {
        /** @var \Laravel\Socialite\Two\AbstractProvider $driver */
        $driver = Socialite::driver('google');

        return $driver->stateless()->redirect();
    }

    /**
     * Handle Google OAuth callback, verify account status, and issue a token.
     * Endpoint: GET /api/auth/google/callback
     */
    public function callback()
    {
        /** @var \Laravel\Socialite\Two\AbstractProvider $driver */
        $driver = Socialite::driver('google');
        $googleUser = $driver->stateless()->user();

        $frontendUrl = rtrim(env('FRONTEND_URL', 'http://localhost:3000'), '/');

        // Find existing user by email or create a new guest account
        $user = User::firstOrCreate(
            ['email' => strtolower($googleUser->getEmail())],
            [
                'name' => $googleUser->getName(),
                'password' => Hash::make(Str::random(24)),
                'role' => 'guest',
                'provider' => 'google',
                'provider_id' => $googleUser->getId(),
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        // Block disabled accounts from signing in via Google OAuth
        if (Schema::hasColumn('users', 'is_active') && ! $user->is_active) {
            return redirect("{$frontendUrl}/login?error=account_disabled");
        }

        // Generate Sanctum API token
        $token = $user->createToken('google-auth')->plainTextToken;

        // Redirect back to Next.js frontend with token, user info, and avatar
        $query = http_build_query([
            'token' => $token,
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role ?? 'guest',
            'avatar' => $user->avatar ?? '',
        ]);

        return redirect("{$frontendUrl}/auth/google/callback?{$query}");
    }
}
