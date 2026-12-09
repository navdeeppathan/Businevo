<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Tenant extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'owner_user_id',
        'country',
        'jurisdiction',
        'company_registration_number',
        'entity_type',
        'address',
        'postal_code',
        'email',
        'phone',
        'website',
        'tax_registration_number',
        'vat_number',
        'regulatory_body',
        'membership_number',
        'logo_path',
        'financial_year_end_month',
        'financial_year_end_day',
        'currency',
        'timezone',
        'preferences',
        'trial_starts_at',
        'trial_ends_at',
        'plan_status',
        'plan_clients_limit',
        'profile_completed_at',
    ];

    protected $casts = [
        'preferences' => 'array',
        'trial_starts_at' => 'datetime',
        'trial_ends_at' => 'datetime',
        'profile_completed_at' => 'datetime',
    ];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function practiceSetting(): HasOne
    {
        return $this->hasOne(PracticeSetting::class);
    }

    public function clients(): HasMany
    {
        return $this->hasMany(Client::class);
    }

    public function services(): HasMany
    {
        return $this->hasMany(Service::class);
    }

    public function engagements(): HasMany
    {
        return $this->hasMany(ClientEngagement::class);
    }

    public function isProfileCompleted(): bool
    {
        return $this->profile_completed_at !== null;
    }

    public function trialDaysRemaining(): int
    {
        if (! $this->trial_ends_at) {
            return 0;
        }

        return max(0, (int) now()->diffInDays($this->trial_ends_at, false));
    }
}
