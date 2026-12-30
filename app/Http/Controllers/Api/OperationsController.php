<?php

/**
 * OperationsController.php
 * --------------------------------------------------------------------------
 * Handles Front Desk guest requests and resort inventory management.
 * Notification rules:
 * - Guest submits /contact inquiry -> Notify Admin & Owner (NOT the guest).
 * - Admin/Owner updates inquiry status -> Notify the Guest who submitted it.
 * --------------------------------------------------------------------------
 */

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OperationsController extends Controller
{
    /**
     * List all guest requests (Admin / Owner only via route middleware).
     * Endpoint: GET /api/requests
     */
    public function listRequests()
    {
        return response()->json([
            'data' => DB::table('guest_requests')->orderByDesc('id')->get(),
        ]);
    }

    /**
     * Submit a new guest concierge or contact request (Public).
     * Endpoint: POST /api/requests
     */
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

        $code = 'REQ-' . random_int(1000, 9999);
        $id = DB::table('guest_requests')->insertGetId([
            'code' => $code,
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

        // Notify Front Desk (admin) & Owner — never notify the guest about their own inquiry
        $staffIds = DB::table('users')
            ->whereIn('role', ['admin', 'owner'])
            ->pluck('id');

        foreach ($staffIds as $staffId) {
            NotificationService::createForUser(
                $staffId,
                'inquiry',
                "New Inquiry from {$data['guest_name']} ({$code})",
                $data['note'],
                'admin',
                'requests'
            );
        }

        return response()->json(['data' => DB::table('guest_requests')->find($id)], 201);
    }

    /**
     * Update the status of a guest request (Admin / Owner only via route middleware).
     * Endpoint: PATCH /api/requests/{id}
     */
    public function updateRequest(Request $request, int $id)
    {
        $data = $request->validate([
            'status' => ['required', 'in:Open,In Progress,Resolved'],
        ]);

        $existing = DB::table('guest_requests')->find($id);
        if (! $existing) {
            return response()->json(['message' => 'Request not found.'], 404);
        }

        DB::table('guest_requests')->where('id', $id)->update([
            'status' => $data['status'],
            'resolved_at' => $data['status'] === 'Resolved' ? now() : null,
            'updated_at' => now(),
        ]);

        // Notify the guest when Front Desk updates their inquiry status
        if ($existing->status !== $data['status'] && ! empty($existing->guest_email)) {
            $guestUserId = DB::table('users')
                ->where('email', $existing->guest_email)
                ->value('id');

            NotificationService::createForUser(
                $guestUserId,
                'inquiry',
                "Inquiry {$data['status']} ({$existing->code})",
                "Our Front Desk updated your inquiry to: {$data['status']}.",
                'contact',
                null
            );
        }

        return response()->json(['data' => DB::table('guest_requests')->find($id)]);
    }

    /**
     * List all inventory items (Admin / Owner only via route middleware).
     * Endpoint: GET /api/inventory
     */
    public function listInventory()
    {
        return response()->json([
            'data' => DB::table('inventory_items')->orderBy('name')->get(),
        ]);
    }

    /**
     * Update stock quantity for an inventory item (Admin / Owner only via route middleware).
     * Endpoint: PATCH /api/inventory/{id}
     */
    public function updateInventory(Request $request, int $id)
    {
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
