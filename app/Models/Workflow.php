<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Workflow extends Model
{
    protected $fillable = [
        'service_id',
        'name',
        'frequency',
        'due_offset_days',
        'is_active',
        'phases',
        'default_checklists',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'phases' => 'array',
        'default_checklists' => 'array',
    ];

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function jobs(): HasMany
    {
        return $this->hasMany(PracticeJob::class);
    }
}
