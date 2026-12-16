<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    public const ROLES = [
        'owner' => 'Owner / Partner',
        'manager' => 'Manager',
        'accountant' => 'Accountant',
        'jr_accountant' => 'Jr. Accountant',
        'bookkeeper' => 'Bookkeeper',
        'admin' => 'Practice Admin',
        'staff' => 'General Staff',
    ];

    protected $fillable = [
        'tenant_id',
        'name',
        'email',
        'password',
        'role',
        'approval_level',
        'hourly_cost_rate',
        'office_id',
        'job_title',
        'phone',
        'avatar_color',
        'is_active',
        'module_overrides',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'is_active' => 'boolean',
        'approval_level' => 'integer',
        'hourly_cost_rate' => 'decimal:2',
        'module_overrides' => 'array',
        'last_login_at' => 'datetime',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function office(): BelongsTo
    {
        return $this->belongsTo(Office::class);
    }

    public function timeLogs(): HasMany
    {
        return $this->hasMany(TimeLog::class);
    }

    public function assignedJobs(): HasMany
    {
        return $this->hasMany(PracticeJob::class, 'assigned_to');
    }

    public function canApproveLevel(int $level): bool
    {
        if ($this->role === 'owner') {
            return true;
        }

        if ((int) ($this->approval_level ?? 1) >= $level) {
            return true;
        }

        return $level === 1 && in_array($this->role, ['manager', 'admin'], true);
    }

    /**
     * Check whether the user has access to a given module key based on
     * practice defaults and per-user overrides.
     */
    public function canAccessModule(string $module): bool
    {
        if ($this->role === 'owner') {
            return true;
        }

        $overrides = $this->module_overrides ?? [];
        if (array_key_exists($module, $overrides)) {
            return (bool) $overrides[$module];
        }

        $settings = PracticeSetting::current();
        $defaults = $settings->module_defaults ?? [];

        return (bool) ($defaults[$module] ?? true);
    }
}
