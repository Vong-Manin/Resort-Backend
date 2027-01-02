<?php

/**
 * app/Http/Controllers/Api/RoomController.php
 * --------------------------------------------------------------------------
 * Eloquent-powered catalog and housekeeping endpoints for resort suites and
 * private villas.
 *   1. index()       - GET   /api/rooms            (Filtered list + bookedDates)
 *   2. show()        - GET   /api/rooms/{idOrCode} (Single room + bookedDates)
 *   3. markCleaned() - PATCH /api/rooms/{id}/clean (Dirty -> Available)
 * --------------------------------------------------------------------------
 */

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\Room;
use Illuminate\Http\Request;

class RoomController extends Controller
{
    /**
     * List rooms with optional filters and live `bookedDates` via eager loading.
     * Endpoint: GET /api/rooms?check_in=2026-12-20&check_out=2026-12-22&guests=2
     */
    public function index(Request $request)
    {
        $today = now()->toDateString();

        $query = Room::query()->with([
            'reservations' => function ($q) use ($today) {
                $q->select('id', 'room_id', 'check_in', 'check_out')
                    ->whereNotIn('status', ['Cancelled', 'Checked-Out'])
                    ->where('check_out', '>=', $today)
                    ->orderBy('check_in');
            },
        ]);

        if ($request->filled('category')) {
            $query->where('category', $request->string('category'));
        }

        if ($request->filled('tier')) {
            $query->where('tier', $request->string('tier'));
        }

        if ($request->filled('guests')) {
            $query->where('capacity', '>=', (int) $request->input('guests'));
        }

        // Exclude rooms with inclusive overlapping active bookings when dates are queried
        if ($request->filled('check_in') && $request->filled('check_out')) {
            $checkIn = $request->input('check_in');
            $checkOut = $request->input('check_out');

            $query->where('status', '!=', 'Maintenance')
                ->whereDoesntHave('reservations', function ($q) use ($checkIn, $checkOut) {
                    $q->whereNotIn('status', ['Cancelled', 'Checked-Out'])
                        ->where('check_in', '<=', $checkOut)
                        ->where('check_out', '>=', $checkIn);
                });
        }

        $rooms = $query->orderBy('id')->get()->map(fn (Room $room) => $this->formatRoom($room));

        return response()->json(['data' => $rooms]);
    }

    /**
     * Retrieve a single room by numeric ID or room code, including `bookedDates`.
     * Endpoint: GET /api/rooms/{idOrCode}
     */
    public function show(string $idOrCode)
    {
        $today = now()->toDateString();

        $room = Room::with([
            'reservations' => function ($q) use ($today) {
                $q->select('id', 'room_id', 'check_in', 'check_out')
                    ->whereNotIn('status', ['Cancelled', 'Checked-Out'])
                    ->where('check_out', '>=', $today)
                    ->orderBy('check_in');
            },
        ])
            ->where('id', $idOrCode)
            ->orWhere('code', $idOrCode)
            ->first();

        if (! $room) {
            return response()->json(['message' => 'Room not found.'], 404);
        }

        return response()->json(['data' => $this->formatRoom($room)]);
    }

    /**
     * Mark a Dirty room as cleaned so it returns to Available (or Booked if a
     * confirmed reservation starts today).
     * Endpoint: PATCH /api/rooms/{id}/clean (Admin / Owner only)
     */
    public function markCleaned(int $id)
    {
        $room = Room::find($id);

        if (! $room) {
            return response()->json(['message' => 'Room not found.'], 404);
        }

        if ($room->status === 'Maintenance') {
            return response()->json([
                'message' => 'Room is under maintenance and cannot be marked as cleaned.',
            ], 422);
        }

        $today = now()->toDateString();
        $hasConfirmedToday = Reservation::where('room_id', $room->id)
            ->where('status', 'Confirmed')
            ->where('check_in', '<=', $today)
            ->where('check_out', '>=', $today)
            ->exists();

        $room->update([
            'status' => $hasConfirmedToday ? 'Booked' : 'Available',
        ]);

        return response()->json([
            'message' => 'Room marked as cleaned.',
            'data'    => $this->formatRoom($room->fresh()),
        ]);
    }

    /**
     * Transform a Room Eloquent model into the frontend JSON contract.
     */
    private function formatRoom(Room $r): array
    {
        $bookedDates = $r->relationLoaded('reservations')
            ? $r->reservations->map(fn ($b) => [
                'check_in'  => substr((string) $b->check_in, 0, 10),
                'check_out' => substr((string) $b->check_out, 0, 10),
            ])->values()->all()
            : [];

        $price = (float) ($r->price_per_night ?? 0);

        return [
            'id'          => $r->id,
            'code'        => $r->code,
            'number'      => $r->code,
            'name'        => $r->name,
            'category'    => $r->category,
            'capacity'    => (int) $r->capacity,
            'basePrice'   => $price,
            'price'       => $price,
            'status'      => $r->status,
            'description' => $r->description,
            'tier'        => $r->tier ?? null,
            'badge'       => $r->badge ?? null,
            'beds'        => (int) ($r->beds ?? 0),
            'bed'         => $r->bed ?? null,
            'size'        => (int) ($r->size ?? 0),
            'rating'      => (float) ($r->rating ?? 0),
            'view'        => $r->view ?? null,
            'amenities'   => is_array($r->amenities) ? $r->amenities : [],
            'gallery'     => is_array($r->gallery) ? $r->gallery : [],
            'bookedDates' => $bookedDates,
        ];
    }
}
