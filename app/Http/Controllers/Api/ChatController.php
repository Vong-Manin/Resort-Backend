<?php

/**
 * app/Http/Controllers/Api/ChatController.php
 * --------------------------------------------------------------------------
 * Eloquent-powered messaging between Guests and Front Desk / Owner.
 * Notifications are always dispatched to the opposite party only.
 * --------------------------------------------------------------------------
 */

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ChatMessage;
use App\Models\User;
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

        $rows = ChatMessage::query()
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
     * Endpoint: GET /api/chat/messages/{guestId?}
     */
    public function messages(Request $request, ?int $guestId = null)
    {
        $user = $request->user();
        $targetGuestId = $user->role === 'guest' ? $user->id : $guestId;

        if (! $targetGuestId) {
            return response()->json(['data' => []]);
        }

        // Mark incoming messages from the other party as read
        ChatMessage::where('guest_id', $targetGuestId)
            ->where('sender_id', '!=', $user->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        $messages = ChatMessage::with('sender:id,name,avatar')
            ->where('guest_id', $targetGuestId)
            ->orderBy('id')
            ->get()
            ->map(fn (ChatMessage $msg) => array_merge($msg->toArray(), [
                'sender_name'   => $msg->sender?->name,
                'sender_avatar' => $msg->sender?->avatar,
            ]));

        return response()->json(['data' => $messages]);
    }

    /**
     * Send a new chat message and notify the opposite party.
     * Endpoint: POST /api/chat/messages
     */
    public function send(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'message'  => ['required', 'string', 'max:2000'],
            'guest_id' => ['nullable', 'exists:users,id'],
        ]);

        $guestId = $user->role === 'guest' ? $user->id : ($data['guest_id'] ?? null);
        if (! $guestId) {
            return response()->json([
                'message' => 'guest_id is required when staff sends a reply.',
            ], 422);
        }

        $cleanMessage = trim($data['message']);
        $created = ChatMessage::create([
            'guest_id'    => $guestId,
            'sender_id'   => $user->id,
            'sender_role' => $user->role,
            'message'     => $cleanMessage,
            'read_at'     => null,
        ]);

        // Dispatch notification to the opposite party only
        if ($user->role === 'guest') {
            $staffIds = User::whereIn('role', ['admin', 'owner'])->pluck('id');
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

        $created->load('sender:id,name,avatar');

        return response()->json([
            'data' => array_merge($created->toArray(), [
                'sender_name'   => $created->sender?->name,
                'sender_avatar' => $created->sender?->avatar,
            ]),
        ], 201);
    }
}
