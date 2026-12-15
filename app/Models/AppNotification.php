<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppNotification extends Model
{
    use BelongsToTenant;

    public const AUDIENCE_FIRM = 'firm';
    public const AUDIENCE_CLIENT = 'client';

    protected $fillable = [
        'tenant_id',
        'user_id',
        'client_id',
        'audience',
        'type',
        'title',
        'body',
        'link_url',
        'read_at',
    ];

    protected $casts = [
        'read_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function scopeForFirm(Builder $query): Builder
    {
        return $query->where('audience', self::AUDIENCE_FIRM);
    }

    public function scopeForClient(Builder $query, int $clientId): Builder
    {
        return $query->where('audience', self::AUDIENCE_CLIENT)->where('client_id', $clientId);
    }

    public function scopeUnread(Builder $query): Builder
    {
        return $query->whereNull('read_at');
    }
}
