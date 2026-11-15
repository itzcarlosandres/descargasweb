@props(['app', 'index' => 0])

@php
    if (is_string($app)) {
        $app = \App\Models\Application::where('slug', $app)->orWhere('id', $app)->first();
    }

    $cardClass = ($index % 2 === 0) ? 'haxmac-hero-card-magenta' : 'haxmac-hero-card-blue';

    $categoryName = $app?->category?->name ?? 'System Utilities';
    $versionText = $app?->version ? "v{$app->version}" : '';
    $metaText = trim("{$categoryName} " . ($versionText ? "· {$versionText}" : ''));
@endphp

@if($app && is_object($app))
<div class="haxmac-hero-card {{ $cardClass }} group">
    <!-- Top Left: Label & Title (Constraint to 58% so it never collides with icon) -->
    <div class="relative z-10 max-w-[58%]">
        <span class="text-[11px] font-bold uppercase tracking-wider text-white/80 block mb-1">
            POPULAR THIS WEEK
        </span>
        <h3 class="text-xl sm:text-2xl lg:text-[24px] font-bold text-white tracking-tight leading-tight line-clamp-2">
            {{ $app->name }}
        </h3>
    </div>

    <!-- Floating 3D macOS Squircle Icon on the Right -->
    <div class="haxmac-hero-icon-box">
        <img src="{{ $app->icon_url }}" alt="{{ $app->name }}" class="haxmac-hero-icon-img" loading="lazy"
             onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
        <div class="w-full h-full bg-white/10 rounded-[18px] items-center justify-center text-white font-black text-2xl" style="display: none;">
            {{ strtoupper(substr($app->name, 0, 1)) }}
        </div>
    </div>

    <!-- Bottom: Category · Version & View Button -->
    <div class="relative z-10 flex items-center justify-between gap-3 pt-4">
        <div class="text-xs sm:text-[13px] font-medium text-white/80 truncate max-w-[58%]">
            {{ $metaText }}
        </div>

        <a href="{{ route('app', $app->slug) }}" class="haxmac-btn-view-white">
            View
        </a>
    </div>
</div>
@endif
