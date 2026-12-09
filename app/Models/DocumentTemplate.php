<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Model;

class DocumentTemplate extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'name',
        'category',
        'subject',
        'content_html',
        'is_default',
    ];

    protected $casts = [
        'is_default' => 'boolean',
    ];
}
