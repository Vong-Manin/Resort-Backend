<?php

/**
 * Migration: Add country, phone, and phone_verified_at columns to users table
 * --------------------------------------------------------------------------
 * Persists guest contact details from:
 * - PUT /api/profile                    (ProfileController@update)
 * - POST /api/profile/phone/verify-otp  (ProfileController@verifyPhoneOtp)
 *
 * Uses Schema::hasColumn() guards so re-running or rolling back this
 * migration will never fail if some columns already exist in MySQL.
 * --------------------------------------------------------------------------
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Safely adds each missing column to the `users` table.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Country / region selector label (defaults to Cambodia)
            if (! Schema::hasColumn('users', 'country')) {
                $table->string('country', 100)
                    ->nullable()
                    ->default('Cambodia (+855)')
                    ->after('email');
            }

            // Guest phone number stored without spaces (e.g., "+85512345678")
            if (! Schema::hasColumn('users', 'phone')) {
                $table->string('phone', 30)
                    ->nullable()
                    ->after('country');
            }

            // Timestamp set when the user completes 6-digit phone OTP verification
            if (! Schema::hasColumn('users', 'phone_verified_at')) {
                $table->timestamp('phone_verified_at')
                    ->nullable()
                    ->after('phone');
            }
        });
    }

    /**
     * Reverse the migrations.
     * Only drops columns that currently exist to avoid SQL 1091 errors.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $columnsToDrop = array_values(array_filter(
                ['country', 'phone', 'phone_verified_at'],
                fn (string $column) => Schema::hasColumn('users', $column)
            ));

            if (! empty($columnsToDrop)) {
                $table->dropColumn($columnsToDrop);
            }
        });
    }
};
