<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClientFolder extends Model
{
    use BelongsToTenant;

    public const DEFAULT_FOLDERS = [
        ['name' => 'Accountancy Bills', 'shared_with_client' => true],
        ['name' => 'Accounts', 'shared_with_client' => true],
        ['name' => 'Archive', 'shared_with_client' => false],
        ['name' => 'Client Uploads', 'shared_with_client' => true],
        ['name' => 'Correspondence', 'shared_with_client' => true],
        ['name' => 'Engagement Letters', 'shared_with_client' => false],
        ['name' => 'PAYE', 'shared_with_client' => true],
        ['name' => 'Scans', 'shared_with_client' => false],
        ['name' => 'Taxation', 'shared_with_client' => true],
        ['name' => 'VAT', 'shared_with_client' => true],
        ['name' => 'Workings', 'shared_with_client' => false],
    ];

    protected $fillable = [
        'tenant_id',
        'client_id',
        'parent_id',
        'name',
        'shared_with_client',
        'is_restricted',
        'sort_order',
    ];

    protected $casts = [
        'shared_with_client' => 'boolean',
        'is_restricted' => 'boolean',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(ClientFolder::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(ClientFolder::class, 'parent_id')->orderBy('name');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(PortalDocument::class, 'folder_id')->latest();
    }
}
