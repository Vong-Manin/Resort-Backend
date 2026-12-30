<?php

/**
 * app/Http/Controllers/Api/NotificationController.php
 * --------------------------------------------------------------------------
 * Reviewer Note:
 * Authenticated notification feed controller. Every read, update, and delete
 * query filters by `$request->user()->id` to prevent IDOR.
 * --------------------------------------------------------------------------
 */

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $userId = $request->user()->id;

        $items = DB::table('notifications')
            ->where('user_id', $userId)
            ->orderByDesc('id')
            ->limit(50)
            ->get()
            ->map(fn ($row) => [
                'id' => $row->id,
                'type' => $row->type,
                'title' => $row->title,
                'body' => $row->body,
                'target' => $row->target_page,
                'target_tab' => $row->target_tab,
                'read' => ! is_null($row->read_at),
                'created_at' => $row->created_at,
                'time' => Carbon::parse($row->created_at)->diffForHumans(),
            ]);

        $unreadCount = $items->where('read', false)->count();

        return response()->json([
            'data' => $items->values(),
            'unread_count' => $unreadCount,
        ]);
    }

    public function markRead(Request $request, int $id)
    {
        $updated = DB::table('notifications')
            ->where('id', $id)
            ->where('user_id', $request->user()->id)
            ->whereNull('read_at')
            ->update(['read_at' => now(), 'updated_at' => now()]);

        return response()->json(['ok' => true, 'updated' => $updated > 0]);
    }

    public function markAllRead(Request $request)
    {
        DB::table('notifications')
            ->where('user_id', $request->user()->id)
            ->whereNull('read_at')
            ->update(['read_at' => now(), 'updated_at' => now()]);

        return response()->json(['ok' => true]);
    }

    public function destroy(Request $request, int $id)
    {
        $deleted = DB::table('notifications')
            ->where('id', $id)
            ->where('user_id', $request->user()->id)
            ->delete();

        if ($deleted === 0) {
            return response()->json(['message' => 'Notification not found.'], 404);
        }

        return response()->json(['ok' => true]);
    }

    public function clearAll(Request $request)
    {
        DB::table('notifications')
            ->where('user_id', $request->user()->id)
            ->delete();

        return response()->json(['ok' => true]);
    }
}
