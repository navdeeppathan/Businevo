<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServicePricingSlab extends Model
{
    protected $fillable = [
        'service_id',
        'min_value',
        'max_value',
        'unit_price',
        'flat_fee',
        'sort_order',
    ];

    protected $casts = [
        'min_value' => 'decimal:2',
        'max_value' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'flat_fee' => 'decimal:2',
    ];

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }
}
