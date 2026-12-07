<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Integration extends Model
{
    protected $fillable = [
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
