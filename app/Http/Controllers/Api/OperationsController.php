<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OperationsController extends Controller
{
    // --- GUEST REQUESTS ---
    // GET /api/requests (Admin / Owner)
    public function listRequests(Request $request)
    {
        if (! in_array($request->user()->role, ['admin', 'owner'], true)) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        return response()->json([
            'data' => DB::table('guest_requests')->orderByDesc('id')->get(),
        ]);
    }

    // POST /api/requests (Public contact form or guest request)
    public function storeRequest(Request $request)
    {
        $data = $request->validate([
            'guest_name' => ['required', 'string', 'max:120'],
            'guest_email' => ['nullable', 'email', 'max:150'],
            'dept' => ['nullable', 'string', 'max:60'],
            'priority' => ['nullable', 'in:Low,Normal,High,Urgent'],
            'note' => ['required', 'string'],
            'room_id' => ['nullable', 'exists:rooms,id'],
            'reservation_id' => ['nullable', 'exists:reservations,id'],
        ]);

        $id = DB::table('guest_requests')->insertGetId([
            'code' => 'REQ-' . random_int(1000, 9999),
            'reservation_id' => $data['reservation_id'] ?? null,
            'room_id' => $data['room_id'] ?? null,
            'guest_name' => $data['guest_name'],
            'guest_email' => $data['guest_email'] ?? null,
            'dept' => $data['dept'] ?? 'Front Desk',
            'priority' => $data['priority'] ?? 'Normal',
            'note' => $data['note'],
            'status' => 'Open',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['data' => DB::table('guest_requests')->find($id)], 201);
    }

    // PATCH /api/requests/{id} (Admin / Owner)
    public function updateRequest(Request $request, int $id)
    {
        if (! in_array($request->user()->role, ['admin', 'owner'], true)) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $data = $request->validate([
            'status' => ['required', 'in:Open,In Progress,Resolved'],
        ]);

        DB::table('guest_requests')->where('id', $id)->update([
            'status' => $data['status'],
            'resolved_at' => $data['status'] === 'Resolved' ? now() : null,
            'updated_at' => now(),
        ]);

        return response()->json(['data' => DB::table('guest_requests')->find($id)]);
    }

    // --- INVENTORY ---
    // GET /api/inventory (Admin / Owner)
    public function listInventory(Request $request)
    {
        if (! in_array($request->user()->role, ['admin', 'owner'], true)) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        return response()->json([
            'data' => DB::table('inventory_items')->orderBy('name')->get(),
        ]);
    }

    // PATCH /api/inventory/{id} (Admin / Owner)
    public function updateInventory(Request $request, int $id)
    {
        if (! in_array($request->user()->role, ['admin', 'owner'], true)) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $data = $request->validate([
            'qty' => ['required', 'integer', 'min:0'],
        ]);

        DB::table('inventory_items')->where('id', $id)->update([
            'qty' => $data['qty'],
            'updated_at' => now(),
        ]);

        return response()->json(['data' => DB::table('inventory_items')->find($id)]);
    }
}
