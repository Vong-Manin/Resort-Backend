<?php

/**
 * app/Http/Controllers/Api/WishlistController.php
 * --------------------------------------------------------------------------
 * Reviewer Note:
 * Persists saved rooms & services per authenticated user. Validates catalog
 * existence before inserting so invalid IDs cannot pollute wishlists.
 * --------------------------------------------------------------------------
 */

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WishlistController extends Controller
{
    public function index(Request $request)
    {
        $rows = DB::table('wishlists')
            ->where('user_id', $request->user()->id)
            ->get();

        $rooms = $rows->where('item_type', 'room')->pluck('item_id')->map(fn ($v) => (int) $v)->values();
        $services = $rows->where('item_type', 'service')->pluck('item_id')->map(fn ($v) => (int) $v)->values();

        return response()->json([
            'data' => [
                'rooms' => $rooms,
                'services' => $services,
            ],
        ]);
    }

    public function toggle(Request $request)
    {
        $data = $request->validate([
            'item_type' => ['required', 'in:room,service'],
            'item_id' => ['required', 'integer', 'min:1'],
        ]);

        $table = $data['item_type'] === 'room' ? 'rooms' : 'services';
        if (! DB::table($table)->where('id', $data['item_id'])->exists()) {
            return response()->json(['message' => 'Item not found.'], 404);
        }

        $userId = $request->user()->id;
        $existing = DB::table('wishlists')
            ->where('user_id', $userId)
            ->where('item_type', $data['item_type'])
            ->where('item_id', $data['item_id'])
            ->first();

        if ($existing) {
            DB::table('wishlists')->where('id', $existing->id)->delete();
            $saved = false;
        } else {
            DB::table('wishlists')->insert([
                'user_id' => $userId,
                'item_type' => $data['item_type'],
                'item_id' => $data['item_id'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $saved = true;
        }

        return response()->json(['saved' => $saved]);
    }
}
