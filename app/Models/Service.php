<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    protected $fillable = [
        'name',
        'category',
        'description',
        'default_annual_fee',
        'pricing_type',
        'is_custom',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'default_annual_fee' => 'decimal:2',
        'is_custom' => 'boolean',
        'is_active' => 'boolean',
    ];
}
