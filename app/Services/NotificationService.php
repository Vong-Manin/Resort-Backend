<?php

/**
 * app/Services/NotificationService.php
 * --------------------------------------------------------------------------
 * Shared helper so booking, service, inquiry, chat, and profile controllers
 * create consistent database notifications via Eloquent ORM.
 * --------------------------------------------------------------------------
 */

namespace App\Services;

use App\Models\Notification;

class NotificationService
{
    /**
     * Persist a new unread notification for the target user.
     */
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

        Notification::create([
            'user_id'     => $userId,
            'type'        => $type,
            'title'       => $title,
            'body'        => $body,
            'target_page' => $targetPage,
            'target_tab'  => $targetTab,
            'read_at'     => null,
        ]);
    }
}
