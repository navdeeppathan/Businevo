<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PracticeJob extends Model
{
    use BelongsToTenant;

    public const PHASES = [
        'help_needed' => 'Help needed',
        'to_do' => 'To do',
        'in_progress' => 'In progress',
        'waiting_on_client' => 'Waiting on client',
        'ready_to_file' => 'Ready to file',
        'sent_to_client' => 'Sent to client',
        'completed' => 'Completed',
    ];

    protected $fillable = [
        'tenant_id',
        'client_id',
        'workflow_id',
        'assigned_to',
        'title',
        'phase',
        'approval_status',
        'l1_approved_by',
        'l1_approved_at',
        'l2_approved_by',
        'l2_approved_at',
        'priority',
        'due_date',
        'budget_minutes',
        'logged_minutes',
        'period_label',
        'position',
        'notes',
        'completed_at',
    ];

    protected $casts = [
        'due_date' => 'date',
        'completed_at' => 'datetime',
        'l1_approved_at' => 'datetime',
        'l2_approved_at' => 'datetime',
    ];

    public function l1Approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'l1_approved_by');
    }

    public function l2Approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'l2_approved_by');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function workflow(): BelongsTo
    {
        return $this->belongsTo(Workflow::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function checklists(): HasMany
    {
        return $this->hasMany(JobChecklist::class)->orderBy('sort_order');
    }

    public function timeLogs(): HasMany
    {
        return $this->hasMany(TimeLog::class);
    }
}
