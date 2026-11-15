@props(['app', 'rank' => 1])

@php
    if (is_string($app)) {
        $app = \App\Models\Application::where('slug', $app)->orWhere('id', $app)->first();
    }

    $categoryName = $app?->category?->name ?? 'System Utilities';
    $versionText = $app?->version ? "v{$app->version}" : '';
    $rating = $app?->rating && $app->rating > 0 ? number_format($app->rating, 1) : null;
@endphp

@if($app && is_object($app))
<div class="haxmac-item-row group">
    <a href="{{ route('app', $app->slug) }}" class="flex items-center gap-3 min-w-0 flex-1">
        <!-- Ranking Number (e.g. 1, 2, 3...) -->
        <span class="w-4 text-center font-bold text-xs sm:text-[13px] text-[#6E6E73] dark:text-[#71767E] shrink-0 font-mono">
            {{ $rank }}
        </span>

        <!-- Squircle Icon 48px exact -->
        <div class="haxmac-item-icon">
            <img src="{{ $app->icon_url }}" alt="{{ $app->name }}" loading="lazy"
                 onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
            <div class="w-full h-full bg-black/5 dark:bg-white/10 rounded-[10px] items-center justify-center text-[#1D1D1F] dark:text-white/90 font-bold text-base" style="display: none;">
                {{ strtoupper(substr($app->name, 0, 1)) }}
            </div>
        </div>

        <!-- Info Column -->
        <div class="min-w-0 flex-1">
            <h4 class="text-[14px] sm:text-[14.5px] font-bold text-[#1D1D1F] dark:text-white group-hover:text-[#0071E3] dark:group-hover:text-sky-400 transition-colors truncate leading-snug">
                {{ $app->name }}
            </h4>
            <div class="flex items-center gap-1.5 text-[12px] text-[#6E6E73] dark:text-[#8A8F98] truncate mt-0.5 font-medium leading-normal">
                <span class="truncate">{{ $categoryName }}</span>
                @if($versionText)
                    <span>·</span>
                    <span class="truncate">{{ $versionText }}</span>
                @endif
                @if($rating)
                    <span>·</span>
                    <span class="inline-flex items-center gap-0.5 text-amber-500 dark:text-sky-400 font-semibold shrink-0">
                        <span class="text-[10px]">★</span>
                        <span>{{ $rating }}</span>
                    </span>
                @endif
            </div>
        </div>
    </a>

    <!-- Translucent Pill View Button -->
    <a href="{{ route('app', $app->slug) }}" class="haxmac-btn-view-pill">
        View
    </a>
</div>
@endif
