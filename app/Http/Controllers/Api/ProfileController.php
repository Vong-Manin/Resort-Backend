<?php

/**
 * ProfileController.php
 * --------------------------------------------------------------------------
 * Manages authenticated user profile updates:
 * - General profile updates (name, country, phone)
 * - Cloudinary avatar upload with automatic overwrite
 * - Phone number OTP verification (cached for 5 minutes)
 * - Email address OTP verification (cached for 10 minutes)
 *
 * All routes are protected by auth:sanctum in routes/api/guest.php.
 * --------------------------------------------------------------------------
 */

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Cloudinary\Cloudinary;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class ProfileController extends Controller
{
    /**
     * Update authenticated user's basic profile information.
     * Endpoint: PUT /api/profile
     */
    public function update(Request $request)
    {
        $data = $request->validate([
            'name'    => ['required', 'string', 'max:255'],
            'country' => ['nullable', 'string', 'max:100'],
            'phone'   => ['nullable', 'string', 'max:30'],
        ]);

        $user = $request->user();
        $normalizedPhone = isset($data['phone']) && $data['phone'] !== ''
            ? preg_replace('/\s+/', '', $data['phone'])
            : null;

        // If the phone number changed, clear previous verification timestamp
        $phoneChanged = $normalizedPhone !== $user->phone;

        $user->forceFill([
            'name'    => trim($data['name']),
            'country' => $data['country'] ?? $user->country,
            'phone'   => $normalizedPhone,
            ...($phoneChanged ? ['phone_verified_at' => null] : []),
        ])->save();

        return response()->json([
            'message' => 'Profile updated successfully.',
            'user'    => $user->fresh(),
        ]);
    }

    /**
     * Upload and resize user avatar to Cloudinary.
     * Endpoint: POST /api/profile/avatar
     */
    public function uploadAvatar(Request $request)
    {
        $request->validate([
            'avatar' => 'required|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        $user = $request->user();
        $cloudinary = new Cloudinary(env('CLOUDINARY_URL'));

        // Upload to "sea-breeze/avatars/user_{id}" and overwrite previous image
        $result = $cloudinary->uploadApi()->upload(
            $request->file('avatar')->getRealPath(),
            [
                'folder' => 'sea-breeze/avatars',
                'public_id' => 'user_' . $user->id,
                'overwrite' => true,
                'invalidate' => true,
                'transformation' => [
                    'width' => 400,
                    'height' => 400,
                    'crop' => 'fill',
                    'quality' => 'auto',
                    'fetch_format' => 'auto',
                ],
            ]
        );

        $user->forceFill([
            'avatar' => $result['secure_url'],
            'avatar_public_id' => $result['public_id'],
        ])->save();

        return response()->json([
            'message' => 'Avatar updated successfully',
            'avatar' => $user->avatar,
            'user' => $user,
        ]);
    }

    /**
     * Generate and send a 6-digit phone verification OTP.
     * Endpoint: POST /api/profile/phone/send-otp
     */
    public function sendPhoneOtp(Request $request)
    {
        $request->validate([
            'phone' => 'required|string|min:8|max:20',
        ]);

        $phone = preg_replace('/\s+/', '', $request->phone);
        $otp = (string) random_int(100000, 999999);

        // Store OTP in cache for 5 minutes
        Cache::put("phone_otp_{$request->user()->id}_{$phone}", $otp, now()->addMinutes(5));

        // TODO: Integrate SMS provider (Twilio / PlasGate / MekongSMS) for production
        Log::info("OTP for {$phone}: {$otp}");

        return response()->json([
            'message' => 'Verification code sent.',
            'phone' => $phone,
        ]);
    }

    /**
     * Verify the 6-digit phone OTP and save the verified phone number.
     * Endpoint: POST /api/profile/phone/verify-otp
     */
    public function verifyPhoneOtp(Request $request)
    {
        $request->validate([
            'phone' => 'required|string|min:8|max:20',
            'code' => 'required|string|size:6',
        ]);

        $phone = preg_replace('/\s+/', '', $request->phone);
        $cacheKey = "phone_otp_{$request->user()->id}_{$phone}";
        $savedOtp = Cache::get($cacheKey);

        if (! $savedOtp || $savedOtp !== $request->code) {
            return response()->json([
                'message' => 'Invalid or expired verification code.',
            ], 422);
        }

        Cache::forget($cacheKey);

        $user = $request->user();
        $user->phone = $phone;
        $user->phone_verified_at = now();
        $user->save();

        return response()->json([
            'message' => 'Phone number verified successfully.',
            'phone' => $user->phone,
            'phone_verified_at' => $user->phone_verified_at,
        ]);
    }

    /**
     * Generate and email a 6-digit verification code.
     * Endpoint: POST /api/profile/send-email-otp
     */
    public function sendEmailOtp(Request $request)
    {
        $user = $request->user();
        $email = $request->input('email', $user->email);

        if (! $email || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return response()->json(['message' => 'Please enter a valid email address.'], 422);
        }

        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $cacheKey = 'email_otp_' . $user->id;

        // Store OTP in cache for 10 minutes
        Cache::put($cacheKey, [
            'code' => $otp,
            'email' => $email,
        ], now()->addMinutes(10));

        Mail::raw(
            "Your Sea Breeze Resort verification code is: {$otp}\n\nThis code will expire in 10 minutes.",
            function ($message) use ($email) {
                $message->to($email)
                    ->subject('Sea Breeze Resort - Your Verification Code');
            }
        );

        return response()->json([
            'message' => 'Verification code sent to ' . $email,
        ]);
    }

    /**
     * Verify the 6-digit email OTP and update the user's verified email.
     * Endpoint: POST /api/profile/verify-email-otp
     */
    public function verifyEmailOtp(Request $request)
    {
        $request->validate([
            'otp' => 'required|digits:6',
        ]);

        $user = $request->user();
        $cacheKey = 'email_otp_' . $user->id;
        $data = Cache::get($cacheKey);

        if (! $data || $data['code'] !== $request->input('otp')) {
            return response()->json(['message' => 'Invalid or expired verification code.'], 422);
        }

        $user->email = $data['email'];
        $user->email_verified_at = now();
        $user->save();

        Cache::forget($cacheKey);

        return response()->json([
            'message' => 'Email verified successfully!',
            'user' => $user,
        ]);
    }
}
