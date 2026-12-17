<?php

namespace App\Services;

use App\Models\Client;
use App\Models\ClientFolder;

class ClientFolderInitializer
{
    public static function ensureDefaultFolders(Client $client): void
    {
        $existing = ClientFolder::withoutGlobalScope('tenant')
            ->where('client_id', $client->id)
            ->whereNull('parent_id')
            ->pluck('name')
            ->all();

        foreach (ClientFolder::DEFAULT_FOLDERS as $idx => $def) {
            if (in_array($def['name'], $existing, true)) {
                continue;
            }

            ClientFolder::withoutGlobalScope('tenant')->create([
                'tenant_id' => $client->tenant_id,
                'client_id' => $client->id,
                'parent_id' => null,
                'name' => $def['name'],
                'shared_with_client' => $def['shared_with_client'],
                'is_restricted' => false,
                'sort_order' => $idx + 1,
            ]);
        }
    }
}
