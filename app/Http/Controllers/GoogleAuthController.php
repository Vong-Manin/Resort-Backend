<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class GoogleAuthController extends Controller
{
    // Redirect user to Google OAuth consent screen
    public function redirect()
    {
        /** @var \Laravel\Socialite\Two\AbstractProvider $driver */
        $driver = Socialite::driver('google');

        return $driver->stateless()->redirect();
    }

    // Handle callback from Google and issue Sanctum token
    public function callback()
    {
        /** @var \Laravel\Socialite\Two\AbstractProvider $driver */
        $driver = Socialite::driver('google');
        $googleUser = $driver->stateless()->user();

        // Find existing user by email or create a new guest account
        $user = User::firstOrCreate(
            ['email' => $googleUser->getEmail()],
            [
                'name' => $googleUser->getName(),
                'password' => Hash::make(Str::random(24)),
                'role' => 'guest',
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        // Generate Sanctum API token
        $token = $user->createToken('google-auth')->plainTextToken;

        // Redirect back to Next.js frontend with token and user info
        $frontendUrl = env('FRONTEND_URL', 'http://localhost:3000');
        $query = http_build_query([
            'token' => $token,
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role ?? 'guest',
        ]);

        return redirect("{$frontendUrl}/auth/google/callback?{$query}");
    }
}
