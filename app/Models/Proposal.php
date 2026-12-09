<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Proposal extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'deal_id',
        'client_id',
        'created_by',
        'reference',
        'title',
        'client_type',
        'turnover_band',
        'annual_total',
        'monthly_total',
        'catchup_total',
        'include_vat',
        'status',
        'items',
        'notes',
        'sent_at',
        'signed_at',
        'signed_by_name',
        'signed_ip',
        'signature_data',
    ];

    protected $casts = [
        'annual_total' => 'decimal:2',
        'monthly_total' => 'decimal:2',
        'catchup_total' => 'decimal:2',
        'include_vat' => 'boolean',
        'items' => 'array',
        'sent_at' => 'datetime',
        'signed_at' => 'datetime',
    ];

    public function deal(): BelongsTo
    {
        return $this->belongsTo(Deal::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function engagementLetter(): HasOne
    {
        return $this->hasOne(EngagementLetter::class);
    }
}
