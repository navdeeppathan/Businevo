<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Service extends Model
{
    use BelongsToTenant;

    public const FREQUENCIES = [
        'one_time' => 'One-time',
        'monthly' => 'Monthly',
        'quarterly' => 'Quarterly',
        'annually' => 'Annually',
        'custom' => 'Custom',
    ];

    public const PRICING_MODELS = [
        'fixed' => 'Fixed Price',
        'hourly' => 'Hourly Rate',
        'per_unit' => 'Per-Unit Pricing',
        'quantity' => 'Quantity-Based Pricing',
        'range_slab' => 'Range / Slab-Based Pricing',
        'progressive_slab' => 'Progressive Slab Pricing',
        'percentage' => 'Percentage-Based Pricing',
        'recurring' => 'Recurring Pricing',
        'custom_quote' => 'Custom Quotation',
    ];

    protected $fillable = [
        'tenant_id',
        'parent_id',
        'name',
        'code',
        'category',
        'subcategory',
        'description',
        'scope_of_work',
        'included_activities',
        'excluded_activities',
        'deliverables',
        'frequency',
        'additional_chargeable_work',
        'default_annual_fee',
        'pricing_type',
        'pricing_model',
        'unit_name',
        'base_price',
        'hourly_rate',
        'percentage_rate',
        'min_charge',
        'max_charge',
        'default_discount_pct',
        'tax_rate',
        'currency',
        'allow_client_override',
        'is_custom',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'included_activities' => 'array',
        'excluded_activities' => 'array',
        'deliverables' => 'array',
        'default_annual_fee' => 'decimal:2',
        'base_price' => 'decimal:2',
        'hourly_rate' => 'decimal:2',
        'percentage_rate' => 'decimal:3',
        'min_charge' => 'decimal:2',
        'max_charge' => 'decimal:2',
        'default_discount_pct' => 'decimal:2',
        'tax_rate' => 'decimal:2',
        'allow_client_override' => 'boolean',
        'is_custom' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function subServices(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function pricingSlabs(): HasMany
    {
        return $this->hasMany(ServicePricingSlab::class)->orderBy('sort_order')->orderBy('min_value');
    }

    public function documentRequirements(): HasMany
    {
        return $this->hasMany(ServiceDocumentRequirement::class)->orderBy('sort_order');
    }

    public function deadlines(): HasMany
    {
        return $this->hasMany(ServiceDeadline::class)->orderBy('sort_order');
    }

    public function workflowStages(): HasMany
    {
        return $this->hasMany(ServiceWorkflowStage::class)->orderBy('sort_order');
    }

    public function engagements(): HasMany
    {
        return $this->hasMany(ClientEngagement::class);
    }
}
