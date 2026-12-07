<?php

namespace App\Models;

use App\Support\BusinevoCatalog;
use Illuminate\Database\Eloquent\Model;

class PracticeSetting extends Model
{
    protected $fillable = [
        'practice_name',
        'business_type',
        'vat_registered',
        'vat_number',
        'company_number',
        'contact_email',
        'contact_phone',
        'logo_path',
        'gradient_from',
        'gradient_to',
        'gradient_deg',
        'use_emojis',
        'emojis',
        'core_values',
        'countdown_label',
        'countdown_date',
        'quick_notes',
        'trial_starts_at',
        'trial_ends_at',
        'plan_status',
        'plan_clients_limit',
        'xero_sync_enabled',
        'aml_credits',
        'module_defaults',
    ];

    protected $casts = [
        'vat_registered' => 'boolean',
        'use_emojis' => 'boolean',
        'emojis' => 'array',
        'core_values' => 'array',
        'countdown_date' => 'date',
        'quick_notes' => 'array',
        'trial_starts_at' => 'datetime',
        'trial_ends_at' => 'datetime',
        'xero_sync_enabled' => 'boolean',
        'module_defaults' => 'array',
    ];

    public static function current(): self
    {
        return static::first() ?? static::create([
            'practice_name' => 'Bisnoi Practice',
            'business_type' => 'Limited Company',
            'gradient_from' => '#073B3A',
            'gradient_to' => '#0F766E',
            'gradient_deg' => 135,
            'emojis' => ['👋', '🙌', '💪'],
            'core_values' => [
                'Calm, proactive communication',
                'Zero missed statutory deadlines',
                'Transparent fixed-fee value',
            ],
            'trial_starts_at' => now(),
            'trial_ends_at' => now()->addDays(28),
            'module_defaults' => array_fill_keys(array_keys(BusinevoCatalog::MODULES), true),
        ]);
    }

    public function trialDaysRemaining(): int
    {
        if (! $this->trial_ends_at) {
            return 0;
        }

        return max(0, (int) now()->diffInDays($this->trial_ends_at, false));
    }
}
