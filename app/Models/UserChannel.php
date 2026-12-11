<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserChannel extends Model
{
    protected $fillable = [
        'user_id',
        'channel_catalog_id',
        'name',
        'slug',
        'category',
        'website_url',
        'logo_url',
        'source',
        'connection_status',
        'external_account_name',
        'last_synced_at',
        'metadata',
    ];

    protected $casts = [
        'metadata' => 'array',
        'last_synced_at' => 'datetime',
    ];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function catalog(): BelongsTo
    {
        return $this->belongsTo(
            ChannelCatalog::class,
            'channel_catalog_id'
        );
    }
}