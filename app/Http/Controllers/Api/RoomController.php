<?php

/**
 * RoomController.php
 * --------------------------------------------------------------------------
 * Public catalog endpoints for browsing resort suites and private villas,
 * with optional filtering by category, tier, guest capacity, and date range.
 * --------------------------------------------------------------------------
 */

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RoomController extends Controller
{
    /**
     * List available rooms with optional filters.
     * Endpoint: GET /api/rooms?check_in=2026-12-20&check_out=2026-12-22&guests=2
     */
    public function index(Request $request)
    {
        $query = DB::table('rooms');

        if ($request->filled('category')) {
            $query->where('category', $request->string('category'));
        }

        if ($request->filled('tier')) {
            $query->where('tier', $request->string('tier'));
        }

        if ($request->filled('guests')) {
            $query->where('capacity', '>=', (int) $request->input('guests'));
        }

        // Exclude rooms that already have overlapping active bookings
        if ($request->filled('check_in') && $request->filled('check_out')) {
            $checkIn = $request->input('check_in');
            $checkOut = $request->input('check_out');

            $bookedRoomIds = DB::table('reservations')
                ->whereNotIn('status', ['Cancelled', 'Checked-Out'])
                ->where(function ($q) use ($checkIn, $checkOut) {
                    $q->where('check_in', '<', $checkOut)
                      ->where('check_out', '>', $checkIn);
                })
                ->pluck('room_id');

            $query->whereNotIn('id', $bookedRoomIds)
                  ->where('status', '!=', 'Maintenance');
        }

        $rooms = $query->orderBy('id')->get()->map(fn ($r) => $this->formatRoom($r));

        return response()->json(['data' => $rooms]);
    }

    /**
     * Retrieve a single room by numeric ID or room code.
     * Endpoint: GET /api/rooms/{idOrCode}
     */
    public function show(string $idOrCode)
    {
        $room = DB::table('rooms')
            ->where('id', $idOrCode)
            ->orWhere('code', $idOrCode)
            ->first();

        if (! $room) {
            return response()->json(['message' => 'Room not found.'], 404);
        }

        return response()->json(['data' => $this->formatRoom($room)]);
    }

    /**
     * Transform a database room row into a clean JSON object.
     */
    private function formatRoom(object $r): array
    {
        $price = (float) ($r->price_per_night ?? 0);

        return [
            'id' => $r->id,
            'code' => $r->code,
            'number' => $r->code,
            'name' => $r->name,
            'category' => $r->category,
            'capacity' => (int) $r->capacity,
            'basePrice' => $price,
            'price' => $price,
            'status' => $r->status,
            'description' => $r->description,
            'tier' => $r->tier ?? null,
            'badge' => $r->badge ?? null,
            'beds' => (int) ($r->beds ?? 0),
            'bed' => $r->bed ?? null,
            'size' => (int) ($r->size ?? 0),
            'rating' => (float) ($r->rating ?? 0),
            'view' => $r->view ?? null,
            'amenities' => json_decode($r->amenities ?? '[]', true) ?: [],
            'gallery' => json_decode($r->gallery ?? '[]', true) ?: [],
        ];
    }
}
