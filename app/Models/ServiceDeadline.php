<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceDeadline extends Model
{
    public const CATEGORIES = [
        'client_document' => 'Client Document Submission',
        'internal_processing' => 'Internal Processing',
        'service_completion' => 'Service Completion',
        'statutory' => 'Statutory Deadline',
    ];

    protected $fillable = [
        'service_id',
        'title',
        'deadline_category',
        'day_type',
        'offset_days',
        'is_recurring',
        'recurrence_rule',
        'reminder_days_before',
        'sort_order',
    ];

    protected $casts = [
        'is_recurring' => 'boolean',
    ];

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }
}
