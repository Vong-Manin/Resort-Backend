<?php

/**
 * app/Http/Controllers/Api/WishlistController.php
 * --------------------------------------------------------------------------
 * Eloquent-powered wishlist controller for saving rooms and services per user.
 * --------------------------------------------------------------------------
 */

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Room;
use App\Models\Service;
use App\Models\Wishlist;
use Illuminate\Http\Request;

class WishlistController extends Controller
{
    public function index(Request $request)
    {
        $rows = Wishlist::where('user_id', $request->user()->id)->get();

        return response()->json([
            'data' => [
                'rooms'    => $rows->where('item_type', 'room')->pluck('item_id')->map(fn ($v) => (int) $v)->values(),
                'services' => $rows->where('item_type', 'service')->pluck('item_id')->map(fn ($v) => (int) $v)->values(),
            ],
        ]);
    }

    public function toggle(Request $request)
    {
        $data = $request->validate([
            'item_type' => ['required', 'in:room,service'],
            'item_id'   => ['required', 'integer', 'min:1'],
        ]);

        $exists = $data['item_type'] === 'room'
            ? Room::where('id', $data['item_id'])->exists()
            : Service::where('id', $data['item_id'])->exists();

        if (! $exists) {
            return response()->json(['message' => 'Item not found.'], 404);
        }

        $userId = $request->user()->id;
        $existing = Wishlist::where('user_id', $userId)
            ->where('item_type', $data['item_type'])
            ->where('item_id', $data['item_id'])
            ->first();

        if ($existing) {
            $existing->delete();
            $saved = false;
        } else {
            Wishlist::create([
                'user_id'   => $userId,
                'item_type' => $data['item_type'],
                'item_id'   => $data['item_id'],
            ]);
            $saved = true;
        }

        return response()->json(['saved' => $saved]);
    }
}
