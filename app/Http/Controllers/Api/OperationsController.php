<?php

/**
 * app/Http/Controllers/Api/OperationsController.php
 * --------------------------------------------------------------------------
 * Eloquent-powered controller for Front Desk guest requests and resort
 * operational inventory management.
 * --------------------------------------------------------------------------
 */

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\GuestRequest;
use App\Models\InventoryItem;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Http\Request;

class OperationsController extends Controller
{
    /**
     * List all guest requests (Admin / Owner only via route middleware).
     * Endpoint: GET /api/requests
     */
    public function listRequests()
    {
        return response()->json([
            'data' => GuestRequest::orderByDesc('id')->get(),
        ]);
    }

    /**
     * Submit a new guest concierge or contact request (Public).
     * Endpoint: POST /api/requests
     */
    public function storeRequest(Request $request)
    {
        $data = $request->validate([
            'guest_name'     => ['required', 'string', 'max:120'],
            'guest_email'    => ['nullable', 'email', 'max:150'],
            'dept'           => ['nullable', 'string', 'max:60'],
            'priority'       => ['nullable', 'in:Low,Normal,High,Urgent'],
            'note'           => ['required', 'string'],
            'room_id'        => ['nullable', 'exists:rooms,id'],
            'reservation_id' => ['nullable', 'exists:reservations,id'],
        ]);

        $code = 'REQ-' . random_int(1000, 9999);
        $guestRequest = GuestRequest::create([
            'code'           => $code,
            'reservation_id' => $data['reservation_id'] ?? null,
            'room_id'        => $data['room_id'] ?? null,
            'guest_name'     => $data['guest_name'],
            'guest_email'    => $data['guest_email'] ?? null,
            'dept'           => $data['dept'] ?? 'Front Desk',
            'priority'       => $data['priority'] ?? 'Normal',
            'note'           => $data['note'],
            'status'         => 'Open',
        ]);

        // Notify Front Desk (admin) & Owner only
        $staffIds = User::whereIn('role', ['admin', 'owner'])->pluck('id');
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

        return response()->json(['data' => $guestRequest], 201);
    }

    /**
     * Update the status of a guest request (Admin / Owner only).
     * Endpoint: PATCH /api/requests/{id}
     */
    public function updateRequest(Request $request, int $id)
    {
        $data = $request->validate([
            'status' => ['required', 'in:Open,In Progress,Resolved'],
        ]);

        $existing = GuestRequest::find($id);
        if (! $existing) {
            return response()->json(['message' => 'Request not found.'], 404);
        }

        $previousStatus = $existing->status;
        $existing->update([
            'status'      => $data['status'],
            'resolved_at' => $data['status'] === 'Resolved' ? now() : null,
        ]);

        // Notify the guest when Front Desk updates their inquiry status
        if ($previousStatus !== $data['status'] && ! empty($existing->guest_email)) {
            $guestUserId = User::where('email', $existing->guest_email)->value('id');
            NotificationService::createForUser(
                $guestUserId,
                'inquiry',
                "Inquiry {$data['status']} ({$existing->code})",
                "Our Front Desk updated your inquiry to: {$data['status']}.",
                'contact',
                null
            );
        }

        return response()->json(['data' => $existing->fresh()]);
    }

    /**
     * List all inventory items (Admin / Owner only).
     * Endpoint: GET /api/inventory
     */
    public function listInventory()
    {
        return response()->json([
            'data' => InventoryItem::orderBy('name')->get(),
        ]);
    }

    /**
     * Update stock quantity for an inventory item (Admin / Owner only).
     * Endpoint: PATCH /api/inventory/{id}
     */
    public function updateInventory(Request $request, int $id)
    {
        $data = $request->validate([
            'qty' => ['required', 'integer', 'min:0'],
        ]);

        $item = InventoryItem::find($id);
        if (! $item) {
            return response()->json(['message' => 'Inventory item not found.'], 404);
        }

        $item->update(['qty' => $data['qty']]);

        return response()->json(['data' => $item->fresh()]);
    }
}
