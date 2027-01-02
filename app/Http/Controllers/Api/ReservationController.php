<?php

/**
 * app/Http/Controllers/Api/ReservationController.php
 * --------------------------------------------------------------------------
 * Eloquent-powered controller for room and curated package reservations:
 *   - Inclusive date-range overlap protection
 *   - Curated package pricing, minimum nights validation, and stock tracking
 *   - Automatic post-checkout Dirty room lifecycle synchronization
 *   - Guest cancellation with automatic package stock restoration
 *   - Admin/Owner booking & payment status updates with notifications
 * --------------------------------------------------------------------------
 */

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Package;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\User;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReservationController extends Controller
{
    /**
     * Automatically transition expired stays (check_out < today) to Checked-Out
     * and mark their rooms as Dirty so Admin/Owner must confirm cleaning.
     */
    public static function syncExpiredStays(): void
    {
        $today = Carbon::today()->toDateString();

        $expired = Reservation::whereIn('status', ['Confirmed', 'Checked-In'])
            ->where('check_out', '<', $today)
            ->get(['id', 'room_id']);

        if ($expired->isEmpty()) {
            return;
        }

        Reservation::whereIn('id', $expired->pluck('id'))
            ->update(['status' => 'Checked-Out']);

        Room::whereIn('id', $expired->pluck('room_id')->unique())
            ->where('status', '!=', 'Maintenance')
            ->update(['status' => 'Dirty']);
    }

    /**
     * List reservations with eager-loaded room and optional package details.
     * Guests only see their own; Admin/Owner see all.
     * Endpoint: GET /api/reservations (auth:sanctum)
     */
    public function index(Request $request)
    {
        self::syncExpiredStays();

        $user = $request->user();
        $query = Reservation::with(['room:id,name,code,status', 'package:id,name'])
            ->orderByDesc('id');

        if ($user->role === 'guest') {
            $query->where('user_id', $user->id);
        }

        $rows = $query->get()->map(function (Reservation $res) {
            return array_merge($res->toArray(), [
                'room_name'    => $res->room?->name,
                'room_number'  => $res->room?->code,
                'room_status'  => $res->room?->status,
                'package_name' => $res->package?->name,
            ]);
        });

        return response()->json(['data' => $rows]);
    }

    /**
     * Create a new room or curated package reservation after checking
     * inclusive date-range overlaps, room readiness, and package stock.
     * Endpoint: POST /api/reservations
     */
    public function store(Request $request)
    {
        self::syncExpiredStays();

        $data = $request->validate([
            'room_id'        => ['required', 'exists:rooms,id'],
            'package_id'     => ['nullable', 'integer', 'exists:packages,id'],
            'guest_name'     => ['required', 'string', 'max:120'],
            'guest_email'    => ['nullable', 'email', 'max:150'],
            'guest_phone'    => ['nullable', 'string', 'max:40'],
            'check_in'       => ['required', 'date', 'after_or_equal:today'],
            'check_out'      => ['required', 'date', 'after:check_in'],
            'guests'         => ['required', 'integer', 'min:1'],
            'services'       => ['nullable', 'array'],
            'payment_method' => ['nullable', 'string', 'max:60'],
            'notes'          => ['nullable', 'string'],
        ]);

        $room = Room::findOrFail($data['room_id']);
        $today = Carbon::today()->toDateString();

        // Block booking if the room is under Maintenance
        if ($room->status === 'Maintenance') {
            return response()->json([
                'message' => 'This room is currently under maintenance.',
            ], 409);
        }

        // Block same-day check-in if the room is still Dirty (awaiting cleaning)
        if ($room->status === 'Dirty' && $data['check_in'] === $today) {
            return response()->json([
                'message' => 'This room is currently being cleaned and is not ready for check-in today.',
            ], 409);
        }

        // Inclusive overlap check: locks check_in through check_out
        $hasConflict = Reservation::where('room_id', $room->id)
            ->whereNotIn('status', ['Cancelled', 'Checked-Out'])
            ->where('check_in', '<=', $data['check_out'])
            ->where('check_out', '>=', $data['check_in'])
            ->exists();

        if ($hasConflict) {
            return response()->json([
                'message' => 'This room is already booked for the selected dates.',
            ], 409);
        }

        $userId = $request->user('sanctum')?->id;
        $nightlyRate = (float) ($room->price_per_night ?? 0);
        $nights = max(1, Carbon::parse($data['check_in'])->diffInDays(Carbon::parse($data['check_out'])));
        $subtotal = $nightlyRate * $nights;
        $packageName = null;

        // Apply curated package pricing and decrement stock when package_id is provided
        if (! empty($data['package_id'])) {
            $pkg = Package::where('id', $data['package_id'])
                ->where('active', true)
                ->first();

            if (! $pkg || $pkg->stock_quantity <= 0) {
                return response()->json([
                    'message' => 'The selected package is currently sold out.',
                ], 409);
            }

            $pkgNights = max(1, (int) ($pkg->nights ?? 2));
            if ($nights < $pkgNights) {
                return response()->json([
                    'message' => "The {$pkg->name} package requires at least {$pkgNights} nights.",
                ], 422);
            }

            $extraNights = max(0, $nights - $pkgNights);
            $subtotal = (float) $pkg->package_price + ($extraNights * $nightlyRate);
            $packageName = $pkg->name;

            $pkg->decrement('stock_quantity');
        }

        $vat = round($subtotal * 0.10, 2);
        $totalAmount = $subtotal + $vat;
        $code = 'SBR-' . date('Y') . '-' . random_int(1000, 9999);

        $servicesPayload = ! empty($data['services'])
            ? $data['services']
            : (! empty($data['notes']) ? [$data['notes']] : []);

        $reservation = Reservation::create([
            'booking_code'   => $code,
            'user_id'        => $userId,
            'room_id'        => $room->id,
            'package_id'     => $data['package_id'] ?? null,
            'guest_name'     => $data['guest_name'],
            'guest_email'    => $data['guest_email'] ?? null,
            'guest_phone'    => $data['guest_phone'] ?? null,
            'check_in'       => $data['check_in'],
            'check_out'      => $data['check_out'],
            'nights'         => $nights,
            'guests'         => $data['guests'],
            'services'       => $servicesPayload,
            'total_amount'   => $totalAmount,
            'status'         => 'Confirmed',
            'payment_status' => 'Unpaid',
            'payment_method' => $data['payment_method'] ?? 'Pay at Resort',
        ]);

        // Reflect Booked status immediately if check-in is today
        if ($data['check_in'] <= $today && $room->status === 'Available') {
            $room->update(['status' => 'Booked']);
        }

        $roomName = $room->name ?? 'Suite';
        $stayLabel = $packageName ? "{$roomName} · {$packageName}" : $roomName;

        // 1. Official booking confirmation for the guest
        NotificationService::createForUser(
            $userId,
            'booking',
            "Booking Confirmed #{$code}",
            "{$stayLabel} ({$data['check_in']} to {$data['check_out']}) is confirmed. Payment: Pay at Resort.",
            'account',
            'stays'
        );

        // 2. New reservation alert for Front Desk (admin) & Owner
        $staffIds = User::whereIn('role', ['admin', 'owner'])->pluck('id');
        foreach ($staffIds as $staffId) {
            NotificationService::createForUser(
                $staffId,
                'booking',
                "New Booking #{$code}",
                "{$data['guest_name']} booked {$stayLabel} ({$data['check_in']} to {$data['check_out']}).",
                'admin',
                'reservations'
            );
        }

        return response()->json(['data' => $reservation], 201);
    }

    /**
     * Cancel a reservation, release booked dates, and restore package stock.
     * Endpoint: POST /api/reservations/{id}/cancel (auth:sanctum)
     */
    public function cancel(Request $request, int $id)
    {
        $user = $request->user();
        $reservation = Reservation::find($id);

        if (! $reservation) {
            return response()->json(['message' => 'Reservation not found.'], 404);
        }

        if ($user->role === 'guest' && (int) $reservation->user_id !== (int) $user->id) {
            return response()->json(['message' => 'Unauthorized to cancel this reservation.'], 403);
        }

        if (in_array($reservation->status, ['Cancelled', 'Checked-Out'], true)) {
            return response()->json(['message' => 'This reservation is already closed.'], 422);
        }

        $wasCheckedIn = $reservation->status === 'Checked-In';
        $reservation->update(['status' => 'Cancelled']);

        // Restore package stock when cancelled before check-in
        if ($reservation->package_id && ! $wasCheckedIn) {
            Package::where('id', $reservation->package_id)->increment('stock_quantity');
        }

        $this->syncRoomStatusAfterChange($reservation->room_id, $wasCheckedIn ? 'Dirty' : 'Available');

        NotificationService::createForUser(
            $reservation->user_id,
            'booking',
            "Reservation Cancelled #{$reservation->booking_code}",
            'Your booking has been cancelled and the dates have been released.',
            'account',
            'stays'
        );

        return response()->json([
            'message' => 'Reservation cancelled successfully.',
            'data'    => $reservation->fresh(),
        ]);
    }

    /**
     * Update booking or payment status (Admin / Owner only via route middleware).
     * Endpoint: PATCH /api/reservations/{id}
     */
    public function updateStatus(Request $request, int $id)
    {
        $data = $request->validate([
            'status'         => ['nullable', 'in:Pending,Confirmed,Checked-In,Checked-Out,Cancelled'],
            'payment_status' => ['nullable', 'in:Paid,Unpaid,Pending'],
        ]);

        $reservation = Reservation::find($id);
        if (! $reservation) {
            return response()->json(['message' => 'Reservation not found.'], 404);
        }

        $previousStatus = $reservation->status;
        $previousPaymentStatus = $reservation->payment_status;

        $reservation->update(array_filter($data, fn ($v) => ! is_null($v)));

        if (! empty($data['status']) && $data['status'] !== $previousStatus) {
            if ($data['status'] === 'Checked-In') {
                $this->syncRoomStatusAfterChange($reservation->room_id, 'Occupied');
            } elseif ($data['status'] === 'Checked-Out') {
                $this->syncRoomStatusAfterChange($reservation->room_id, 'Dirty');
            } elseif ($data['status'] === 'Cancelled') {
                if ($reservation->package_id && $previousStatus !== 'Checked-In') {
                    Package::where('id', $reservation->package_id)->increment('stock_quantity');
                }
                $nextRoomStatus = $previousStatus === 'Checked-In' ? 'Dirty' : 'Available';
                $this->syncRoomStatusAfterChange($reservation->room_id, $nextRoomStatus);
            }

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

        if (! empty($data['payment_status']) && $data['payment_status'] === 'Paid' && $previousPaymentStatus !== 'Paid') {
            NotificationService::createForUser(
                $reservation->user_id,
                'payment',
                "Payment Received #{$reservation->booking_code}",
                'Your payment has been marked as Paid. Your receipt is ready in My Stays.',
                'account',
                'stays'
            );
        }

        return response()->json(['data' => $reservation->fresh()]);
    }

    /**
     * Safely update a room's status without overriding Maintenance or
     * releasing a room that still has another active stay today.
     */
    private function syncRoomStatusAfterChange(int $roomId, string $targetStatus): void
    {
        $room = Room::find($roomId);
        if (! $room || $room->status === 'Maintenance') {
            return;
        }

        if ($targetStatus === 'Available') {
            $today = Carbon::today()->toDateString();
            $hasActiveToday = Reservation::where('room_id', $roomId)
                ->whereIn('status', ['Confirmed', 'Checked-In'])
                ->where('check_in', '<=', $today)
                ->where('check_out', '>=', $today)
                ->exists();

            if ($hasActiveToday) {
                return;
            }
        }

        $room->update(['status' => $targetStatus]);
    }
}
