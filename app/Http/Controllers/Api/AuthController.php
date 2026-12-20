<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => strtolower($data['email']),
            'password' => Hash::make($data['password']),
            'role' => 'guest', // Enforce guest role server-side
            'provider' => 'local',
            'two_fa_enabled' => false,
            'is_active' => true,
        ]);

        $token = $user->createToken('web')->plainTextToken;

        return response()->json([
            'requires_2fa' => false,
            'user' => $this->formatUser($user),
            'token' => $token,
        ], 201);
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', strtolower($data['email']))->first();

        if (! $user || ! $user->password || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Invalid email or password.'],
            ]);
        }

        if (! $user->is_active) {
            return response()->json(['message' => 'Account is disabled.'], 403);
        }

        // 2-Step Verification for Admin & Owner
        if ($user->two_fa_enabled) {
            $code = (string) random_int(100000, 999999);
            $challengeToken = Str::random(64);

            DB::table('auth_otps')->insert([
                'user_id' => $user->id,
                'challenge_token' => $challengeToken,
                'code_hash' => Hash::make($code),
                'attempts' => 0,
                'expires_at' => now()->addMinutes(10),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $response = [
                'requires_2fa' => true,
                'challenge_token' => $challengeToken,
                'email' => $user->email,
                'expires_in' => 600,
            ];

            // Expose OTP only in local dev so you can test without SMTP
            if (app()->environment('local')) {
                $response['dev_otp'] = $code;
            }

            return response()->json($response);
        }

        $user->update(['last_login_at' => now()]);
        $token = $user->createToken('web')->plainTextToken;

        return response()->json([
            'requires_2fa' => false,
            'user' => $this->formatUser($user),
            'token' => $token,
        ]);
    }

    public function verify2fa(Request $request)
    {
        $data = $request->validate([
            'challenge_token' => ['required', 'string'],
            'code' => ['required', 'digits:6'],
        ]);

        $otp = DB::table('auth_otps')
            ->where('challenge_token', $data['challenge_token'])
            ->whereNull('consumed_at')
            ->first();

        if (! $otp || now()->greaterThan($otp->expires_at)) {
            return response()->json(['message' => 'Verification code expired or invalid.'], 422);
        }

        if ($otp->attempts >= 5) {
            return response()->json(['message' => 'Too many attempts. Please sign in again.'], 429);
        }

        if (! Hash::check($data['code'], $otp->code_hash)) {
            DB::table('auth_otps')->where('id', $otp->id)->increment('attempts');
            return response()->json(['message' => 'Invalid verification code.'], 422);
        }

        DB::table('auth_otps')->where('id', $otp->id)->update([
            'consumed_at' => now(),
            'updated_at' => now(),
        ]);

        $user = User::findOrFail($otp->user_id);
        $user->update(['last_login_at' => now()]);
        $token = $user->createToken('web')->plainTextToken;

        return response()->json([
            'user' => $this->formatUser($user),
            'token' => $token,
        ]);
    }

    public function me(Request $request)
    {
        return response()->json([
            'user' => $this->formatUser($request->user()),
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'Signed out successfully.']);
    }

    private function formatUser(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'role' => $user->role,
            'provider' => $user->provider,
            'twoFaEnabled' => (bool) $user->two_fa_enabled,
        ];
    }
}
