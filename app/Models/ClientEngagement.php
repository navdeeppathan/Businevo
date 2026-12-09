<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClientEngagement extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'client_id',
        'service_id',
        'proposal_id',
        'engagement_letter_id',
        'created_by',
        'reference',
        'service_name',
        'service_code',
        'scope_of_work',
        'pricing_model',
        'agreed_fee',
        'billing_frequency',
        'tax_rate',
        'discount_amount',
        'total_fee',
        'status',
        'pricing_snapshot',
        'service_snapshot',
        'starts_on',
        'ends_on',
        'activated_at',
    ];

    protected $casts = [
        'agreed_fee' => 'decimal:2',
        'tax_rate' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'total_fee' => 'decimal:2',
        'pricing_snapshot' => 'array',
        'service_snapshot' => 'array',
        'starts_on' => 'date',
        'ends_on' => 'date',
        'activated_at' => 'datetime',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function proposal(): BelongsTo
    {
        return $this->belongsTo(Proposal::class);
    }

    public function engagementLetter(): BelongsTo
    {
        return $this->belongsTo(EngagementLetter::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(EngagementDocument::class);
    }

    public function deadlines(): HasMany
    {
        return $this->hasMany(EngagementDeadline::class);
    }
}
