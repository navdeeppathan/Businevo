<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PortalDocument extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'client_id',
        'folder_id',
        'uploaded_by',
        'title',
        'file_path',
        'file_size',
        'mime_type',
        'direction',
        'requires_signature',
        'signed_at',
    ];

    protected $casts = [
        'requires_signature' => 'boolean',
        'signed_at' => 'datetime',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function folder(): BelongsTo
    {
        return $this->belongsTo(ClientFolder::class, 'folder_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
