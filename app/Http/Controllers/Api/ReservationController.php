<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReservationController extends Controller
{
    // GET /api/reservations (requires auth)
    public function index(Request $request)
    {
        $user = $request->user();
        $query = DB::table('reservations')
            ->join('rooms', 'reservations.room_id', '=', 'rooms.id')
            ->select('reservations.*', 'rooms.name as room_name', 'rooms.number as room_number');

        if ($user->role === 'guest') {
            $query->where('reservations.user_id', $user->id);
        }

        return response()->json([
            'data' => $query->orderByDesc('reservations.id')->get(),
        ]);
    }

    // POST /api/reservations (public or logged-in guest)
    public function store(Request $request)
    {
        $data = $request->validate([
            'room_id' => ['required', 'exists:rooms,id'],
            'guest_name' => ['required', 'string', 'max:120'],
            'guest_email' => ['nullable', 'email', 'max:150'],
            'guest_phone' => ['nullable', 'string', 'max:40'],
            'check_in' => ['required', 'date', 'after_or_equal:today'],
            'check_out' => ['required', 'date', 'after:check_in'],
            'guests' => ['required', 'integer', 'min:1'],
            'payment_method' => ['nullable', 'string', 'max:60'],
            'notes' => ['nullable', 'string'],
        ]);

        // Overlap prevention check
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

        $room = DB::table('rooms')->find($data['room_id']);
        $nights = max(1, Carbon::parse($data['check_in'])->diffInDays(Carbon::parse($data['check_out'])));
        $subtotal = $room->price * $nights;
        $vat = round($subtotal * 0.10, 2);
        $total = $subtotal + $vat;
        $code = 'SBR-' . date('Y') . '-' . random_int(1000, 9999);

        $id = DB::table('reservations')->insertGetId([
            'booking_code' => $code,
            'user_id' => $request->user()?->id,
            'room_id' => $data['room_id'],
            'guest_name' => $data['guest_name'],
            'guest_email' => $data['guest_email'] ?? null,
            'guest_phone' => $data['guest_phone'] ?? null,
            'check_in' => $data['check_in'],
            'check_out' => $data['check_out'],
            'nights' => $nights,
            'guests' => $data['guests'],
            'room_subtotal' => $subtotal,
            'food_charges' => 0,
            'vat_amount' => $vat,
            'total' => $total,
            'status' => 'Confirmed',
            'payment_status' => 'Unpaid',
            'payment_method' => $data['payment_method'] ?? 'Pay at Resort',
            'notes' => $data['notes'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'data' => DB::table('reservations')->find($id),
        ], 201);
    }

    // PATCH /api/reservations/{id} (Admin / Owner only)
    public function updateStatus(Request $request, int $id)
    {
        if (! in_array($request->user()->role, ['admin', 'owner'], true)) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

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

        return response()->json([
            'data' => DB::table('reservations')->find($id),
        ]);
    }
}
