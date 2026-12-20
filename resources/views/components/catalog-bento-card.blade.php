@props(['app', 'showUpdated' => false])

<a href="{{ route('app', $app->slug) }}" class="catalog-bento-card">
    <div class="flex items-center gap-2.5 min-w-0">
        <div class="catalog-bento-icon">
            <img src="{{ $app->icon_url }}" alt="{{ $app->name }}" loading="lazy"
                 onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
            <div class="w-full h-full bg-[#0071E3]/20 items-center justify-center text-[#0071E3] font-bold text-xs" style="display: none;">
                {{ strtoupper(substr($app->name, 0, 1)) }}
            </div>
        </div>
        <div class="min-w-0 flex-1">
            <div class="flex items-center gap-1.5 min-w-0">
                <div class="catalog-bento-title">{{ $app->name }}</div>
                @if($showUpdated)
                    <span class="w-1.5 h-1.5 rounded-full bg-[#30D158] shrink-0" title="Updated"></span>
                @endif
            </div>
            <div class="text-[11px] text-[#6E6E73] dark:text-[#8A8F98] truncate">
                {{ $app->category?->name ?? 'Utilities' }}
            </div>
        </div>
    </div>
    <div class="catalog-bento-foot">
        <span class="font-mono text-[10.5px]">{{ $app->version ? 'v'.$app->version : 'Latest' }}</span>
        <div class="flex items-center gap-2">
            <span class="font-mono text-[10px] font-bold {{ ($app->has_torrent && $app->download_url_external) ? 'text-purple-400' : ($app->has_torrent ? 'text-[#30D158]' : 'text-[#0071E3] dark:text-sky-400') }}">
                {{ ($app->has_torrent && $app->download_url_external) ? 'DUAL' : ($app->has_torrent ? 'TOR' : 'DDL') }}
            </span>
            @if($showUpdated && $app->updated_at)
                <span>{{ $app->updated_at->format('M j') }}</span>
            @else
                <span>↓ {{ $app->formatted_downloads }}</span>
            @endif
        </div>
    </div>
</a>
