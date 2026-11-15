@props(['app'])

@php
    if (is_string($app)) {
        $app = \App\Models\Application::where('slug', $app)->orWhere('id', $app)->first();
    }

    $categoryName = $app?->category?->name ?? 'Utilities';
    $versionText = $app?->version ? "v{$app->version}" : '';
    $metaText = trim("{$categoryName} " . ($versionText ? "· {$versionText}" : ''));
@endphp

@if($app && is_object($app))
<div class="haxmac-item-row group">
    <a href="{{ route('app', $app->slug) }}" class="flex items-center gap-3.5 min-w-0 flex-1">
        <!-- Squircle Icon 48px exact -->
        <div class="haxmac-item-icon">
            <img src="{{ $app->icon_url }}" alt="{{ $app->name }}" loading="lazy"
                 onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
            <div class="w-full h-full bg-white/10 rounded-[10px] items-center justify-center text-white/90 font-bold text-base" style="display: none;">
                {{ strtoupper(substr($app->name, 0, 1)) }}
            </div>
        </div>

        <!-- Info Column -->
        <div class="min-w-0 flex-1">
            <h4 class="text-[14px] sm:text-[14.5px] font-bold text-[#1D1D1F] dark:text-white group-hover:text-[#0071E3] dark:group-hover:text-sky-400 transition-colors truncate leading-snug">
                {{ $app->name }}
            </h4>
            <p class="text-[12px] text-[#6E6E73] dark:text-[#8A8F98] truncate mt-0.5 font-medium leading-normal">
                {{ $metaText }}
            </p>
        </div>
    </a>

    <!-- Translucent Pill View Button -->
    <a href="{{ route('app', $app->slug) }}" class="haxmac-btn-view-pill">
        View
    </a>
</div>
@endif
