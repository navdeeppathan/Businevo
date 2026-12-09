<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AmlCheck extends Model
{
    use BelongsToTenant;

    public const CHECK_TYPES = [
        'risk_assessment' => ['label' => 'Client Risk Assessment', 'credits' => 0],
        'companies_house_monitoring' => ['label' => 'Companies House Monitoring', 'credits' => 0],
        'id_check' => ['label' => 'AML ID Check (Sanctions/PEPs/Adverse Media)', 'credits' => 4],
        'biometric_check' => ['label' => 'Biometric ID Check (Companies House Std)', 'credits' => 9],
    ];

    protected $fillable = [
        'tenant_id',
        'client_id',
        'requested_by',
        'check_type',
        'subject_name',
        'credits_used',
        'risk_score',
        'status',
        'findings',
        'completed_at',
    ];

    protected $casts = [
        'findings' => 'array',
        'completed_at' => 'datetime',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }
}
