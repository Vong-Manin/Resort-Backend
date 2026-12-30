<?php

/**
 * Shared helper so booking, service, inquiry, and profile controllers create
 * consistent database notifications without duplicating insert logic.
 */

namespace App\Services;

use Illuminate\Support\Facades\DB;

class NotificationService
{
    public static function createForUser(
        ?int $userId,
        string $type,
        string $title,
        string $body,
        ?string $targetPage = 'account',
        ?string $targetTab = 'stays'
    ): void {
        if (! $userId) {
            return;
        }

        DB::table('notifications')->insert([
            'user_id' => $userId,
            'type' => $type,
            'title' => $title,
            'body' => $body,
            'target_page' => $targetPage,
            'target_tab' => $targetTab,
            'read_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
