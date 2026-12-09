<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EngagementDeadline extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'client_engagement_id',
        'client_id',
        'assigned_to',
        'title',
        'deadline_category',
        'due_date',
        'extended_due_date',
        'extension_reason',
        'status',
        'completed_at',
    ];

    protected $casts = [
        'due_date' => 'date',
        'extended_due_date' => 'date',
        'completed_at' => 'datetime',
    ];

    public function engagement(): BelongsTo
    {
        return $this->belongsTo(ClientEngagement::class, 'client_engagement_id');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function effectiveDueDate()
    {
        return $this->extended_due_date ?? $this->due_date;
    }
}
