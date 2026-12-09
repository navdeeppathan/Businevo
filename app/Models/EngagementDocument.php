<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EngagementDocument extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'client_engagement_id',
        'client_id',
        'document_name',
        'description',
        'instructions',
        'requirement_type',
        'accepted_formats',
        'max_file_size_mb',
        'allow_multiple',
        'requires_verification',
        'status',
        'file_path',
        'due_date',
        'expires_at',
        'verified_by',
        'verified_at',
        'rejection_reason',
    ];

    protected $casts = [
        'accepted_formats' => 'array',
        'allow_multiple' => 'boolean',
        'requires_verification' => 'boolean',
        'due_date' => 'date',
        'expires_at' => 'date',
        'verified_at' => 'datetime',
    ];

    public function engagement(): BelongsTo
    {
        return $this->belongsTo(ClientEngagement::class, 'client_engagement_id');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
