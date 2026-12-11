<?php

namespace App\Http\Controllers;

use App\Models\ChannelCatalog;
use App\Models\UserChannel;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ChannelController extends Controller
{
    private const CATEGORIES = [
        'marketplace',
        'food_delivery',
        'grocery',
        'social_commerce',
        'direct_sales',
        'other',
    ];

    public function search(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:80'],
            'category' => ['nullable', Rule::in(self::CATEGORIES)],
            'country' => ['nullable', 'string', 'size:2'],
        ]);

        $term = trim((string) ($filters['q'] ?? ''));
        $ownerId = $request->user()->id;

        // Channel yang sudah disimpan oleh owner.
        $ownedChannels = UserChannel::query()
            ->where('user_id', $ownerId)
            ->when(
                $filters['category'] ?? null,
                fn ($query, $category) =>
                    $query->where('category', $category)
            )
            ->when($term !== '', function ($query) use ($term) {
                $slugTerm = Str::slug($term);

                $query->where(function ($nested) use ($term, $slugTerm) {
                    $nested->where('name', 'like', "%{$term}%");

                    if ($slugTerm !== '') {
                        $nested->orWhere('slug', 'like', "%{$slugTerm}%");
                    }
                });
            })
            ->orderBy('name')
            ->limit(10)
            ->get();

        $alreadySelectedCatalogIds = UserChannel::query()
            ->where('user_id', $ownerId)
            ->whereNotNull('channel_catalog_id')
            ->pluck('channel_catalog_id');

        // Pencarian katalog global.
        $catalogChannels = ChannelCatalog::query()
            ->active()
            ->when(
                $filters['category'] ?? null,
                fn ($query, $category) =>
                    $query->where('category', $category)
            )
            ->when($term !== '', function ($query) use ($term) {
                $slugTerm = Str::slug($term);

                $query->where(function ($nested) use ($term, $slugTerm) {
                    $nested->where('name', 'like', "%{$term}%")
                        ->orWhere('search_text', 'like', "%{$term}%");

                    if ($slugTerm !== '') {
                        $nested->orWhere('slug', 'like', "%{$slugTerm}%");
                    }
                });
            })
            ->when($filters['country'] ?? null, function ($query, $country) {
                $query->where(function ($nested) use ($country) {
                    $nested->where(
                        'country_search',
                        'like',
                        '%|' . strtoupper($country) . '|%'
                    )
                    ->orWhere('coverage_type', 'global')
                    ->orWhere('coverage_type', 'unverified');
                });
            })
            ->whereNotIn('id', $alreadySelectedCatalogIds)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->limit(20)
            ->get();

        $owned = $ownedChannels->map(fn (UserChannel $channel) => [
            'type' => 'owned',
            'user_channel_id' => $channel->id,
            'catalog_id' => $channel->channel_catalog_id,
            'name' => $channel->name,
            'category' => $channel->category,
            'website_url' => $channel->website_url,
            'logo_url' => $channel->logo_url,
            'connection_status' => $channel->connection_status,
            'source' => $channel->source,
        ]);

        $catalog = $catalogChannels->map(fn (ChannelCatalog $channel) => [
            'type' => 'catalog',
            'user_channel_id' => null,
            'catalog_id' => $channel->id,
            'name' => $channel->name,
            'category' => $channel->category,
            'website_url' => $channel->website_url,
            'logo_url' => $channel->logo_url,
            'coverage_type' => $channel->coverage_type,
            'integration_status' => $channel->integration_status,
            'source' => 'catalog',
        ]);

        return response()->json([
            'data' => $owned->concat($catalog)->values(),
            'meta' => [
                'owned_count' => $owned->count(),
                'catalog_count' => $catalog->count(),
            ],
        ])->header('Cache-Control', 'private, no-store');
    }

    public function select(Request $request)
    {
        $data = $request->validate([
            'catalog_id' => [
                'required',
                'integer',
                'exists:channel_catalog,id'
            ],
        ]);

        $catalog = ChannelCatalog::query()
            ->active()
            ->findOrFail($data['catalog_id']);

        $ownerId = $request->user()->id;

        $channel = UserChannel::query()
            ->where('user_id', $ownerId)
            ->where('channel_catalog_id', $catalog->id)
            ->first();

        if (!$channel) {
            $slug = $catalog->slug;

            if (
                UserChannel::query()
                    ->where('user_id', $ownerId)
                    ->where('slug', $slug)
                    ->exists()
            ) {
                $slug .= '-' . $catalog->id;
            }

            $channel = UserChannel::create([
                'user_id' => $ownerId,
                'channel_catalog_id' => $catalog->id,
                'name' => $catalog->name,
                'slug' => $slug,
                'category' => $catalog->category,
                'website_url' => $catalog->website_url,
                'logo_url' => $catalog->logo_url,
                'source' => 'catalog',
                'connection_status' => 'not_connected',
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Channel berhasil ditambahkan ke daftar akunmu.',
            'channel' => $this->formatUserChannel($channel),
        ], 201);
    }

    public function storeCustom(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'category' => ['required', Rule::in(self::CATEGORIES)],
            'website_url' => ['nullable', 'url', 'max:255'],
        ], [
            'name.required' => 'Nama channel wajib diisi.',
            'name.min' => 'Nama channel minimal 2 karakter.',
            'category.required' => 'Kategori channel wajib dipilih.',
            'website_url.url' => 'Alamat website harus berupa URL yang valid.',
        ]);

        $ownerId = $request->user()->id;
        $normalizedName = trim($data['name']);

        // Jangan membuat custom duplikat jika sudah ada di katalog.
        $catalogMatch = ChannelCatalog::query()
            ->active()
            ->whereRaw('LOWER(name) = ?', [Str::lower($normalizedName)])
            ->first();

        if ($catalogMatch) {
            return response()->json([
                'success' => false,
                'message' => 'Channel ini sudah tersedia di direktori global. Pilih dari hasil pencarian.',
            ], 422);
        }

        $slug = Str::slug($normalizedName);

        if ($slug === '') {
            $slug = 'channel-' . Str::lower(Str::random(8));
        }

        if (
            UserChannel::query()
                ->where('user_id', $ownerId)
                ->where('slug', $slug)
                ->exists()
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Channel dengan nama tersebut sudah ada di daftar akunmu.',
            ], 422);
        }

        $channel = UserChannel::create([
            'user_id' => $ownerId,
            'channel_catalog_id' => null,
            'name' => $normalizedName,
            'slug' => $slug,
            'category' => $data['category'],
            'website_url' => $data['website_url'] ?? null,
            'source' => 'custom',
            'connection_status' => 'not_connected',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Channel custom berhasil dibuat.',
            'channel' => $this->formatUserChannel($channel),
        ], 201);
    }

    private function formatUserChannel(UserChannel $channel): array
    {
        return [
            'user_channel_id' => $channel->id,
            'catalog_id' => $channel->channel_catalog_id,
            'name' => $channel->name,
            'category' => $channel->category,
            'website_url' => $channel->website_url,
            'logo_url' => $channel->logo_url,
            'source' => $channel->source,
            'connection_status' => $channel->connection_status,
        ];
    }
}