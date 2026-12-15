<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\Client;

class NotificationService
{
    public static function notifyFirm(
        int $tenantId,
        ?int $clientId,
        ?int $userId,
        string $type,
        string $title,
        ?string $body = null,
        ?string $linkUrl = null
    ): AppNotification {
        return AppNotification::withoutGlobalScope('tenant')->create([
            'tenant_id' => $tenantId,
            'user_id' => $userId,
            'client_id' => $clientId,
            'audience' => AppNotification::AUDIENCE_FIRM,
            'type' => $type,
            'title' => $title,
            'body' => $body,
            'link_url' => $linkUrl,
        ]);
    }

    public static function notifyClient(
        Client $client,
        string $type,
        string $title,
        ?string $body = null,
        ?string $linkUrl = null
    ): AppNotification {
        return AppNotification::withoutGlobalScope('tenant')->create([
            'tenant_id' => $client->tenant_id,
            'user_id' => $client->manager_id,
            'client_id' => $client->id,
            'audience' => AppNotification::AUDIENCE_CLIENT,
            'type' => $type,
            'title' => $title,
            'body' => $body,
            'link_url' => $linkUrl,
        ]);
    }
}
