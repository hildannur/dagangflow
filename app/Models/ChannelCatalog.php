<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChannelCatalog extends Model
{
    /**
     * Nama tabel harus sesuai migration.
     */
    protected $table = 'channel_catalog';

    protected $fillable = [
        'name',
        'slug',
        'category',
        'description',
        'search_text',
        'website_url',
        'logo_url',
        'aliases',
        'country_codes',
        'country_search',
        'coverage_type',
        'integration_status',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'aliases' => 'array',
        'country_codes' => 'array',
        'is_active' => 'boolean',
    ];

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function userChannels(): HasMany
    {
        return $this->hasMany(UserChannel::class, 'channel_catalog_id');
    }
}
