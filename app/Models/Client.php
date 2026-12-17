<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Client extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'office_id',
        'manager_id',
        'business_type',
        'jurisdiction',
        'client_subtype',
        'company_name',
        'company_number',
        'company_status',
        'auth_code',
        'e_reminders',
        'sic_codes',
        'previous_names',
        'officers_data',
        'filing_history',
        'ch_source',
        'ch_last_synced_at',
        'vat_number',
        'utr',
        'contact_name',
        'contact_title',
        'contact_middle_name',
        'contact_surname',
        'contact_email',
        'contact_phone',
        'address',
        'postal_code',
        'addresses',
        'related_individuals',
        'related_businesses',
        'services_pricing',
        'catchup_fees',
        'external_systems',
        'terms_accepted',
        'turnover_band',
        'annual_turnover',
        'total_annual_fee',
        'year_end_date',
        'accounts_next_due',
        'accounts_last_made_up_to',
        'incorporation_date',
        'engage_date',
        'confirmation_statement_date',
        'confirmation_next_due',
        'vat_quarter_end',
        'marketing_source',
        'trade',
        'status',
        'aml_risk_level',
        'aml_status',
        'custom_fields',
        'portal_enabled',
        'files_restricted',
        'portal_qr_token',
        'notes',
    ];

    protected $casts = [
        'annual_turnover' => 'decimal:2',
        'total_annual_fee' => 'decimal:2',
        'year_end_date' => 'date',
        'accounts_next_due' => 'date',
        'accounts_last_made_up_to' => 'date',
        'incorporation_date' => 'date',
        'engage_date' => 'date',
        'confirmation_statement_date' => 'date',
        'confirmation_next_due' => 'date',
        'ch_last_synced_at' => 'datetime',
        'e_reminders' => 'boolean',
        'terms_accepted' => 'boolean',
        'sic_codes' => 'array',
        'previous_names' => 'array',
        'officers_data' => 'array',
        'filing_history' => 'array',
        'addresses' => 'array',
        'related_individuals' => 'array',
        'related_businesses' => 'array',
        'services_pricing' => 'array',
        'catchup_fees' => 'array',
        'external_systems' => 'array',
        'custom_fields' => 'array',
        'portal_enabled' => 'boolean',
        'files_restricted' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $client) {
            if (empty($client->portal_qr_token)) {
                $client->portal_qr_token = Str::random(32);
            }
        });
    }

    public function office(): BelongsTo
    {
        return $this->belongsTo(Office::class);
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    public function deals(): HasMany
    {
        return $this->hasMany(Deal::class);
    }

    public function proposals(): HasMany
    {
        return $this->hasMany(Proposal::class);
    }

    public function engagementLetters(): HasMany
    {
        return $this->hasMany(EngagementLetter::class);
    }

    public function jobs(): HasMany
    {
        return $this->hasMany(PracticeJob::class);
    }

    public function timeLogs(): HasMany
    {
        return $this->hasMany(TimeLog::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function amlChecks(): HasMany
    {
        return $this->hasMany(AmlCheck::class);
    }

    public function portalDocuments(): HasMany
    {
        return $this->hasMany(PortalDocument::class);
    }

    public function folders(): HasMany
    {
        return $this->hasMany(ClientFolder::class)->orderBy('sort_order')->orderBy('name');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    public function engagements(): HasMany
    {
        return $this->hasMany(ClientEngagement::class);
    }

    public function engagementDocuments(): HasMany
    {
        return $this->hasMany(EngagementDocument::class);
    }

    public function engagementDeadlines(): HasMany
    {
        return $this->hasMany(EngagementDeadline::class);
    }

    public function portalUser(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(ClientPortalUser::class);
    }
}
