<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Model;

class Integration extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'key',
        'name',
        'category',
        'description',
        'is_connected',
        'config',
        'last_synced_at',
    ];

    protected $casts = [
        'is_connected' => 'boolean',
        'config' => 'array',
        'last_synced_at' => 'datetime',
    ];
}
