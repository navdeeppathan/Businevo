<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Client extends Model
{
    protected $fillable = [
        'office_id',
        'manager_id',
        'business_type',
        'client_subtype',
        'company_name',
        'company_number',
        'auth_code',
        'e_reminders',
        'sic_codes',
        'vat_number',
        'utr',
        'contact_name',
        'contact_title',
        'contact_middle_name',
        'contact_surname',
        'contact_email',
        'contact_phone',
        'address',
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
        'incorporation_date',
        'engage_date',
        'confirmation_statement_date',
        'vat_quarter_end',
        'marketing_source',
        'trade',
        'status',
        'aml_risk_level',
        'aml_status',
        'custom_fields',
        'portal_enabled',
        'portal_qr_token',
        'notes',
    ];

    protected $casts = [
        'annual_turnover' => 'decimal:2',
        'total_annual_fee' => 'decimal:2',
        'year_end_date' => 'date',
        'incorporation_date' => 'date',
        'engage_date' => 'date',
        'confirmation_statement_date' => 'date',
        'e_reminders' => 'boolean',
        'terms_accepted' => 'boolean',
        'sic_codes' => 'array',
        'addresses' => 'array',
        'related_individuals' => 'array',
        'related_businesses' => 'array',
        'services_pricing' => 'array',
        'catchup_fees' => 'array',
        'external_systems' => 'array',
        'custom_fields' => 'array',
        'portal_enabled' => 'boolean',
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

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }
}
