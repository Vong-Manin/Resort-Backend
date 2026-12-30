<?php

/**
 * ChatController.php
 * --------------------------------------------------------------------------
 * Real MySQL-backed messaging between Guests and Front Desk / Owner.
 * - Guests can only view and send messages in their own thread (`guest_id = user.id`).
 * - Admin / Owner endpoints are included and ready for the staff portal phase.
 * - Notifications are always dispatched to the OPPOSITE party, never to the sender.
 * --------------------------------------------------------------------------
 */

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ChatController extends Controller
{
    /**
     * List all guest chat threads with unread counters (Admin / Owner only).
     * Endpoint: GET /api/chat/conversations
     */
    public function conversations(Request $request)
    {
        $user = $request->user();
        if (! in_array($user->role, ['admin', 'owner'], true)) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $rows = DB::table('chat_messages')
            ->join('users', 'chat_messages.guest_id', '=', 'users.id')
            ->select(
                'users.id as guest_id',
                'users.name as guest_name',
                'users.email as guest_email',
                'users.avatar as guest_avatar',
                DB::raw('MAX(chat_messages.created_at) as last_message_at'),
                DB::raw("SUM(CASE WHEN chat_messages.sender_role = 'guest' AND chat_messages.read_at IS NULL THEN 1 ELSE 0 END) as unread_count")
            )
            ->groupBy('users.id', 'users.name', 'users.email', 'users.avatar')
            ->orderByDesc('last_message_at')
            ->get();

        return response()->json(['data' => $rows]);
    }

    /**
     * Fetch message history for a conversation and mark incoming messages as read.
     * - Guest: automatically scoped to their own user ID.
     * - Admin/Owner: pass {guestId} to inspect a specific guest thread.
     * Endpoint: GET /api/chat/messages/{guestId?}
     */
    public function messages(Request $request, ?int $guestId = null)
    {
        $user = $request->user();
        $targetGuestId = $user->role === 'guest' ? $user->id : $guestId;

        if (! $targetGuestId) {
            return response()->json(['data' => []]);
        }

        // Mark messages sent by the other party as read
        DB::table('chat_messages')
            ->where('guest_id', $targetGuestId)
            ->where('sender_id', '!=', $user->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        $messages = DB::table('chat_messages')
            ->join('users', 'chat_messages.sender_id', '=', 'users.id')
            ->where('chat_messages.guest_id', $targetGuestId)
            ->select(
                'chat_messages.*',
                'users.name as sender_name',
                'users.avatar as sender_avatar'
            )
            ->orderBy('chat_messages.id')
            ->get();

        return response()->json(['data' => $messages]);
    }

    /**
     * Send a new chat message and notify the opposite party in MySQL.
     * Endpoint: POST /api/chat/messages
     */
    public function send(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
            'guest_id' => ['nullable', 'exists:users,id'],
        ]);

        $guestId = $user->role === 'guest' ? $user->id : ($data['guest_id'] ?? null);
        if (! $guestId) {
            return response()->json([
                'message' => 'guest_id is required when staff sends a reply.',
            ], 422);
        }

        $cleanMessage = trim($data['message']);
        $id = DB::table('chat_messages')->insertGetId([
            'guest_id' => $guestId,
            'sender_id' => $user->id,
            'sender_role' => $user->role,
            'message' => $cleanMessage,
            'read_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Dispatch notification to the opposite party only
        if ($user->role === 'guest') {
            $staffIds = DB::table('users')
                ->whereIn('role', ['admin', 'owner'])
                ->pluck('id');

            foreach ($staffIds as $staffId) {
                NotificationService::createForUser(
                    $staffId,
                    'chat',
                    "New Message from {$user->name}",
                    $cleanMessage,
                    'admin',
                    'messages'
                );
            }
        } else {
            NotificationService::createForUser(
                $guestId,
                'chat',
                'Reply from Front Desk',
                $cleanMessage,
                'chat',
                null
            );
        }

        $created = DB::table('chat_messages')
            ->join('users', 'chat_messages.sender_id', '=', 'users.id')
            ->where('chat_messages.id', $id)
            ->select(
                'chat_messages.*',
                'users.name as sender_name',
                'users.avatar as sender_avatar'
            )
            ->first();

        return response()->json(['data' => $created], 201);
    }
}
