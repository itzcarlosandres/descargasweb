<?php

namespace App\Models;

use App\Services\Scraper\TorrentmacImporter;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Application extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'short_description',
        'description',
        'version',
        'size',
        'developer',
        'license',
        'platform',
        'icon',
        'screenshot',
        'changelog',
        'features',
        'download_url',
        'download_url_external',
        'download_mirrors',
        'torrent_url',
        'torrent_file_path',
        'magnet_link',
        'has_torrent',
        'featured',
        'popular',
        'published',
        'downloads',
        'rating',
        'reviews_count',
        'released_at',
        'telegram_sent',
        'telegram_sent_at',
    ];

    protected function casts(): array
    {
        return [
            'download_mirrors' => 'array',
            'has_torrent' => 'boolean',
            'featured' => 'boolean',
            'popular' => 'boolean',
            'published' => 'boolean',
            'downloads' => 'integer',
            'rating' => 'decimal:2',
            'reviews_count' => 'integer',
            'released_at' => 'datetime',
            'telegram_sent' => 'boolean',
            'telegram_sent_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        $clearHomeCaches = function () {
            cache()->forget('sitemap_xml');
            cache()->forget('home_stats');
            cache()->forget('home_featured_apps');
            cache()->forget('home_recently_updated_apps');
            cache()->forget('home_top_categories');
            cache()->forget('home_hero_banners');
            cache()->forget('home_popular_week');
            cache()->forget('home_most_downloaded');
            cache()->forget('home_new_updated');
            cache()->forget('navbar_recent_updates');
        };

        static::saved($clearHomeCaches);
        static::deleted($clearHomeCaches);
    }

    /**
     * Get automatically ranked trending/popular apps for the current week.
     * Combines 7-day download logs, freshness/update bonus, popularity flags, and all-time downloads.
     *
     * @param  array<int>  $excludeIds
     * @return Collection<int, Application>
     */
    public static function getPopularThisWeek(int $limit = 8, array $excludeIds = []): Collection
    {
        $since = now()->subDays(7);

        // 1. Real download logs in the past 7 days
        $weeklyDownloads = DB::table('downloads')
            ->select('application_id', DB::raw('count(*) as count'))
            ->where('downloaded_at', '>=', $since)
            ->groupBy('application_id')
            ->pluck('count', 'application_id');

        // 2. Fetch published candidates
        $query = static::published()
            ->with('category')
            ->when(! empty($excludeIds), fn ($q) => $q->whereNotIn('id', $excludeIds));

        $candidates = $query
            ->orderByDesc('downloads')
            ->limit(max($limit * 4, 40))
            ->get();

        // 3. Compute dynamic weekly trending score
        $currentWeek = (int) date('W');
        $ranked = $candidates->sortByDesc(function (self $app) use ($weeklyDownloads, $currentWeek) {
            $weeklyDl = (int) ($weeklyDownloads[$app->id] ?? 0);
            $totalDl = (int) ($app->downloads ?? 0);
            $isRecentlyUpdated = $app->updated_at && $app->updated_at->greaterThanOrEqualTo(now()->subDays(14));
            $isPopular = (bool) $app->popular;

            // Score calculation:
            // - Weekly direct downloads carry 100x weight
            // - Recent updates in the last 14 days get +50 points
            // - Editorial popular flag gets +30 points
            // - All-time downloads provide baseline (0.05x)
            // - Weekly deterministic rotation seed (0-15) to rotate smoothly each week
            $weeklyRotationSeed = (abs(crc32($app->id.'-'.$currentWeek)) % 15);

            return ($weeklyDl * 100)
                + ($isRecentlyUpdated ? 50 : 0)
                + ($isPopular ? 30 : 0)
                + ($totalDl * 0.05)
                + $weeklyRotationSeed;
        });

        return new Collection($ranked->take($limit)->values()->all());
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function versions(): HasMany
    {
        return $this->hasMany(ApplicationVersion::class)->orderBy('released_at', 'desc');
    }

    public function currentVersion()
    {
        return $this->hasOne(ApplicationVersion::class)->where('is_current', true);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ApplicationImage::class)->orderBy('sort_order');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    public function downloads(): HasMany
    {
        return $this->hasMany(Download::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function approvedReviews(): HasMany
    {
        return $this->hasMany(Review::class)->where('approved', true);
    }

    public function rootApprovedReviews(): HasMany
    {
        return $this->hasMany(Review::class)
            ->where('approved', true)
            ->whereNull('parent_id')
            ->with('approvedReplies');
    }

    public function favorites(): HasMany
    {
        return $this->hasMany(Favorite::class);
    }

    public function scopePublished($query)
    {
        return $query->where('published', true);
    }

    public function scopePendingTelegram($query)
    {
        return $query->where('published', true)
            ->when(
                Schema::hasColumn('applications', 'telegram_sent'),
                fn ($q) => $q->where('telegram_sent', false),
                fn ($q) => $q->whereRaw('1 = 0')
            )
            ->oldest('id');
    }

    public function scopeFeatured($query)
    {
        return $query->where('featured', true);
    }

    public function scopePopular($query)
    {
        return $query->where('popular', true);
    }

    public function scopeOrderedByDownloads($query)
    {
        return $query->orderBy('downloads', 'desc');
    }

    public function scopeOrderedByRating($query)
    {
        return $query->orderBy('rating', 'desc');
    }

    public function scopeOrderedByNewest($query)
    {
        return $query->orderBy('released_at', 'desc');
    }

    public function scopeRecentlyAdded($query)
    {
        return $query->orderBy('created_at', 'desc')->orderBy('id', 'desc');
    }

    public function scopeRecentlyUpdated($query)
    {
        return $query->whereColumn('updated_at', '>', 'created_at')
            ->orderBy('updated_at', 'desc')
            ->orderBy('id', 'desc');
    }

    public function scopeSearch($query, ?string $term)
    {
        $term = trim($term ?? '');
        if ($term === '') {
            return $query;
        }

        return $query->where(function ($q) use ($term) {
            $q->where('name', 'like', "%{$term}%")
                ->orWhere('short_description', 'like', "%{$term}%")
                ->orWhere('description', 'like', "%{$term}%")
                ->orWhere('developer', 'like', "%{$term}%")
                ->orWhereHas('category', function ($cat) use ($term) {
                    $cat->where('name', 'like', "%{$term}%");
                })
                ->orWhereHas('tags', function ($tag) use ($term) {
                    $tag->where('name', 'like', "%{$term}%");
                });
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function getFormattedDownloadsAttribute(): string
    {
        if ($this->downloads >= 1000000) {
            return number_format($this->downloads / 1000000, 1).'M';
        }
        if ($this->downloads >= 1000) {
            return number_format($this->downloads / 1000, 1).'K';
        }

        return (string) $this->downloads;
    }

    public function getFormattedSizeAttribute(): string
    {
        return $this->size ?? 'N/A';
    }

    public function getIconUrlAttribute(): string
    {
        if ($this->icon) {
            if (str_starts_with($this->icon, 'http://') || str_starts_with($this->icon, 'https://')) {
                return $this->icon;
            }

            return asset('storage/'.$this->icon);
        }

        return asset('images/default-icon.svg');
    }

    public function getScreenshotUrlAttribute(): ?string
    {
        if ($this->screenshot) {
            if (str_starts_with($this->screenshot, 'http://') || str_starts_with($this->screenshot, 'https://')) {
                return $this->screenshot;
            }

            return asset('storage/'.$this->screenshot);
        }

        $firstImage = $this->images->first();
        if ($firstImage) {
            return $firstImage->url;
        }

        return null;
    }

    public function getCoverImageUrlAttribute(): string
    {
        return route('app.og-image', $this->slug);
    }

    public function getWhatsNewAttribute(): ?string
    {
        return $this->changelog ?? $this->currentVersion?->changelog;
    }

    /**
     * Determine if this application has been updated to a newer version
     */
    public function getIsUpdatedAttribute(): bool
    {
        if ($this->relationLoaded('versions')) {
            if ($this->versions->where('is_current', false)->isNotEmpty() || $this->versions->count() > 1) {
                return true;
            }
        }

        if ($this->updated_at && $this->created_at) {
            return $this->updated_at->gt($this->created_at->addMinutes(5))
                && $this->updated_at->gte(now()->subDays(30));
        }

        return false;
    }

    public function incrementDownloads(): void
    {
        static::withoutTimestamps(function () {
            $this->increment('downloads');
        });
    }

    public function recalculateRating(): void
    {
        $avg = $this->approvedReviews()->avg('rating');
        $count = $this->approvedReviews()->count();

        $this->update([
            'rating' => $avg ? round($avg, 2) : 0,
            'reviews_count' => $count,
        ]);
    }

    /**
     * Release a balanced batch of draft applications (e.g. 5 Torrent and 5 DDL)
     * If one source lacks enough drafts, fills remainder with the oldest available drafts.
     *
     * @return array{published_count: int, torrent_count: int, ddl_count: int, apps: Collection}
     */
    public static function releaseDripBatch(int $limit = 10): array
    {
        $limit = max(1, min(100, $limit));
        $targetHalf = (int) ceil($limit / 2);

        // 1. Up to half torrent drafts (oldest first)
        $torrentDrafts = static::where('published', false)
            ->where('has_torrent', true)
            ->orderBy('id', 'asc')
            ->limit($targetHalf)
            ->get();

        $selectedIds = $torrentDrafts->pluck('id')->all();

        // 2. Up to half DDL drafts (oldest first)
        $ddlDrafts = static::where('published', false)
            ->where('has_torrent', false)
            ->whereNotIn('id', $selectedIds)
            ->orderBy('id', 'asc')
            ->limit($targetHalf)
            ->get();

        $selectedIds = array_merge($selectedIds, $ddlDrafts->pluck('id')->all());

        // 3. Fallback: If not reached $limit, fill with oldest available drafts regardless of source
        $remainderNeeded = $limit - count($selectedIds);
        $fillDrafts = collect();
        if ($remainderNeeded > 0) {
            $fillDrafts = static::where('published', false)
                ->whereNotIn('id', $selectedIds)
                ->orderBy('id', 'asc')
                ->limit($remainderNeeded)
                ->get();
        }

        $allDrafts = $torrentDrafts->concat($ddlDrafts)->concat($fillDrafts);

        if ($allDrafts->isNotEmpty()) {
            $now = now();
            foreach ($allDrafts as $draftApp) {
                $draftApp->update([
                    'published' => true,
                    'created_at' => $now,
                    'released_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        return [
            'published_count' => $allDrafts->count(),
            'torrent_count' => $allDrafts->where('has_torrent', true)->count(),
            'ddl_count' => $allDrafts->where('has_torrent', false)->count(),
            'apps' => $allDrafts,
        ];
    }

    /**
     * Retrieve or dynamically extract the magnet link from torrent file if missing.
     */
    public function getMagnetLinkAttribute(?string $value): ?string
    {
        if (! empty($value)) {
            return $value;
        }

        if (! empty($this->torrent_url)) {
            $parsedPath = parse_url($this->torrent_url, PHP_URL_PATH);
            $filename = basename($parsedPath ?? '');
            if (! empty($filename)) {
                $paths = [
                    public_path('storage/torrents/'.$filename),
                    storage_path('app/public/torrents/'.$filename),
                ];

                foreach ($paths as $path) {
                    if (file_exists($path)) {
                        $content = @file_get_contents($path);
                        if ($content) {
                            $importer = app(TorrentmacImporter::class);
                            $extracted = $importer->extractMagnetFromTorrent($content, $this->name);
                            if ($extracted) {
                                $this->attributes['magnet_link'] = $extracted;
                                @$this->updateQuietly(['magnet_link' => $extracted]);

                                return $extracted;
                            }
                        }
                    }
                }
            }
        }

        return null;
    }
}
