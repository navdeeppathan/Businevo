<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class EngagementLetter extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'proposal_id',
        'client_id',
        'type',
        'reference',
        'title',
        'body_html',
        'annual_fee',
        'monthly_fee',
        'status',
        'signing_token',
        'sent_at',
        'viewed_at',
        'signed_at',
        'signed_by',
        'signed_ip',
        'signature_type',
        'signature_data',
    ];

    protected $casts = [
        'annual_fee' => 'decimal:2',
        'monthly_fee' => 'decimal:2',
        'sent_at' => 'datetime',
        'viewed_at' => 'datetime',
        'signed_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $letter) {
            if (empty($letter->signing_token)) {
                $letter->signing_token = Str::random(40);
            }
        });
    }

    public function proposal(): BelongsTo
    {
        return $this->belongsTo(Proposal::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }
}
