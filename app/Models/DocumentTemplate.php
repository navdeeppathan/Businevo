<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DocumentTemplate extends Model
{
    protected $fillable = [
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
