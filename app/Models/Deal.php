<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Deal extends Model
{
    use BelongsToTenant;

    public const STAGES = [
        'new' => 'New',
        'qualified' => 'Qualified',
        'proposal_sent' => 'Proposal sent',
        'negotiation' => 'Negotiation',
        'signed' => 'Signed',
        'lost' => 'Lost',
    ];

    protected $fillable = [
        'tenant_id',
        'client_id',
        'assigned_to',
        'title',
        'stage',
        'priority',
        'annual_value',
        'catchup_value',
        'fee_mode',
        'fee_period',
        'probability',
        'expected_close_date',
        'next_follow_up_date',
        'notes',
        'position',
    ];

    protected $casts = [
        'annual_value' => 'decimal:2',
        'catchup_value' => 'decimal:2',
        'expected_close_date' => 'date',
        'next_follow_up_date' => 'date',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function proposals(): HasMany
    {
        return $this->hasMany(Proposal::class);
    }
}
