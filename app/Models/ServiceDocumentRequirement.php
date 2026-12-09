<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceDocumentRequirement extends Model
{
    protected $fillable = [
        'service_id',
        'name',
        'description',
        'instructions',
        'requirement_type',
        'condition_entity_types',
        'accepted_formats',
        'max_file_size_mb',
        'allow_multiple',
        'requires_verification',
        'track_expiry',
        'validity_days',
        'due_offset_days',
        'sort_order',
    ];

    protected $casts = [
        'condition_entity_types' => 'array',
        'accepted_formats' => 'array',
        'allow_multiple' => 'boolean',
        'requires_verification' => 'boolean',
        'track_expiry' => 'boolean',
    ];

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }
}
