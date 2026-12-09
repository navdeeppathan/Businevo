<?php

namespace App\Support;

use App\Models\Tenant;
use Illuminate\Support\Facades\Auth;

class TenantContext
{
    private static ?int $overrideTenantId = null;

    public static function set(?int $tenantId): void
    {
        self::$overrideTenantId = $tenantId;
    }

    public static function id(): ?int
    {
        if (self::$overrideTenantId !== null) {
            return self::$overrideTenantId;
        }

        if (Auth::hasUser() && Auth::user()->tenant_id) {
            return (int) Auth::user()->tenant_id;
        }

        return null;
    }

    public static function current(): ?Tenant
    {
        $id = self::id();

        return $id ? Tenant::find($id) : null;
    }

    public static function clear(): void
    {
        self::$overrideTenantId = null;
    }
}
