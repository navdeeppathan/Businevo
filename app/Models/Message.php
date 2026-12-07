<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Message extends Model
{
    protected $fillable = [
        'client_id',
        'user_id',
        'channel',
        'subject',
        'body',
        'mentions',
        'status',
        'scheduled_at',
        'sent_at',
        'opened_at',
    ];

    protected $casts = [
        'mentions' => 'array',
        'scheduled_at' => 'datetime',
        'sent_at' => 'datetime',
        'opened_at' => 'datetime',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
