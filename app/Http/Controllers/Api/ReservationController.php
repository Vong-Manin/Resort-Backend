<?php

/**
 * ReservationController.php
 * --------------------------------------------------------------------------
 * Handles room reservation listing, booking creation with overlap checks,
 * real MySQL notifications, and status updates.
 * Matches exact `reservations` table columns:
 * id, booking_code, user_id, room_id, package_id, guest_name, guest_email,
 * guest_phone, check_in, check_out, nights, guests, services, total_amount,
 * status, payment_status, payment_method, created_at, updated_at.
 * --------------------------------------------------------------------------
 */

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReservationController extends Controller
{
    /**
     * List reservations. Guests only see their own; Admin/Owner see all.
     * Endpoint: GET /api/reservations (auth:sanctum)
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $query = DB::table('reservations')
            ->join('rooms', 'reservations.room_id', '=', 'rooms.id')
            ->select('reservations.*', 'rooms.name as room_name', 'rooms.code as room_number');

        if ($user->role === 'guest') {
            $query->where('reservations.user_id', $user->id);
        }

        return response()->json([
            'data' => $query->orderByDesc('reservations.id')->get(),
        ]);
    }

    /**
     * Create a new room reservation after checking for date overlaps.
     * Endpoint: POST /api/reservations
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'room_id' => ['required', 'exists:rooms,id'],
            'package_id' => ['nullable', 'integer'],
            'guest_name' => ['required', 'string', 'max:120'],
            'guest_email' => ['nullable', 'email', 'max:150'],
            'guest_phone' => ['nullable', 'string', 'max:40'],
            'check_in' => ['required', 'date', 'after_or_equal:today'],
            'check_out' => ['required', 'date', 'after:check_in'],
            'guests' => ['required', 'integer', 'min:1'],
            'services' => ['nullable', 'array'],
            'payment_method' => ['nullable', 'string', 'max:60'],
            'notes' => ['nullable', 'string'],
        ]);

        // Prevent double-booking on overlapping dates
        $hasConflict = DB::table('reservations')
            ->where('room_id', $data['room_id'])
            ->whereNotIn('status', ['Cancelled', 'Checked-Out'])
            ->where('check_in', '<', $data['check_out'])
            ->where('check_out', '>', $data['check_in'])
            ->exists();

        if ($hasConflict) {
            return response()->json([
                'message' => 'This room is already booked for the selected dates.',
            ], 409);
        }

        // Resolve logged-in user even on public routes via sanctum guard
        $userId = $request->user('sanctum')?->id;

        $room = DB::table('rooms')->find($data['room_id']);
        $nightlyRate = (float) ($room->price_per_night ?? $room->price ?? 0);
        $nights = max(1, Carbon::parse($data['check_in'])->diffInDays(Carbon::parse($data['check_out'])));
        $subtotal = $nightlyRate * $nights;
        $vat = round($subtotal * 0.10, 2);
        $totalAmount = $subtotal + $vat;
        $code = 'SBR-' . date('Y') . '-' . random_int(1000, 9999);

        // Store selected services (or note) as JSON in the `services` column
        $servicesPayload = ! empty($data['services'])
            ? $data['services']
            : (! empty($data['notes']) ? [$data['notes']] : []);

        $id = DB::table('reservations')->insertGetId([
            'booking_code' => $code,
            'user_id' => $userId,
            'room_id' => $data['room_id'],
            'package_id' => $data['package_id'] ?? null,
            'guest_name' => $data['guest_name'],
            'guest_email' => $data['guest_email'] ?? null,
            'guest_phone' => $data['guest_phone'] ?? null,
            'check_in' => $data['check_in'],
            'check_out' => $data['check_out'],
            'nights' => $nights,
            'guests' => $data['guests'],
            'services' => json_encode($servicesPayload),
            'total_amount' => $totalAmount,
            'status' => 'Confirmed',
            'payment_status' => 'Unpaid',
            'payment_method' => $data['payment_method'] ?? 'Pay at Resort',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $roomName = $room->name ?? 'Suite';

        // 1. Official booking confirmation for the guest
        NotificationService::createForUser(
            $userId,
            'booking',
            "Booking Confirmed #{$code}",
            "{$roomName} ({$data['check_in']} to {$data['check_out']}) is confirmed.",
            'account',
            'stays'
        );

        // 2. New reservation alert for Front Desk (admin) & Owner
        $staffIds = DB::table('users')
            ->whereIn('role', ['admin', 'owner'])
            ->pluck('id');

        foreach ($staffIds as $staffId) {
            NotificationService::createForUser(
                $staffId,
                'booking',
                "New Booking #{$code}",
                "{$data['guest_name']} booked {$roomName} ({$data['check_in']} to {$data['check_out']}).",
                'admin',
                'reservations'
            );
        }

        return response()->json([
            'data' => DB::table('reservations')->find($id),
        ], 201);
    }

    /**
     * Update booking or payment status (Admin / Owner only via route middleware).
     * Endpoint: PATCH /api/reservations/{id}
     */
    public function updateStatus(Request $request, int $id)
    {
        $data = $request->validate([
            'status' => ['nullable', 'in:Pending,Confirmed,Checked-In,Checked-Out,Cancelled'],
            'payment_status' => ['nullable', 'in:Paid,Unpaid,Pending'],
        ]);

        $reservation = DB::table('reservations')->find($id);
        if (! $reservation) {
            return response()->json(['message' => 'Reservation not found.'], 404);
        }

        DB::table('reservations')->where('id', $id)->update(array_merge(
            array_filter($data, fn ($v) => ! is_null($v)),
            ['updated_at' => now()]
        ));

        // Notify the guest who owns this booking on status changes
        if (! empty($data['status']) && $data['status'] !== $reservation->status) {
            $statusMessages = [
                'Confirmed'   => ["Booking Confirmed #{$reservation->booking_code}", 'Your reservation has been confirmed by our Front Desk.'],
                'Checked-In'  => ["Welcome to Sea Breeze #{$reservation->booking_code}", 'You are now checked in. Enjoy your stay at Kep Bay.'],
                'Checked-Out' => ["Thank You for Staying #{$reservation->booking_code}", 'You have checked out. We hope to welcome you back soon.'],
                'Cancelled'   => ["Reservation Cancelled #{$reservation->booking_code}", 'Your booking has been cancelled. Contact concierge if you need assistance.'],
            ];

            if (isset($statusMessages[$data['status']])) {
                [$title, $body] = $statusMessages[$data['status']];
                NotificationService::createForUser(
                    $reservation->user_id,
                    'booking',
                    $title,
                    $body,
                    'account',
                    'stays'
                );
            }
        }

        if (! empty($data['payment_status']) && $data['payment_status'] === 'Paid' && $reservation->payment_status !== 'Paid') {
            NotificationService::createForUser(
                $reservation->user_id,
                'payment',
                "Payment Received #{$reservation->booking_code}",
                'Your payment has been marked as Paid. Your receipt is ready in My Stays.',
                'account',
                'stays'
            );
        }

        return response()->json([
            'data' => DB::table('reservations')->find($id),
        ]);
    }
}
