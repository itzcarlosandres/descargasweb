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
<div class="flex items-center justify-between gap-3 p-2.5 sm:p-3 rounded-2xl bg-[#181920]/60 hover:bg-[#1E202A] border border-white/[0.04] hover:border-white/10 transition-all duration-200 group">
    <a href="{{ route('app', $app->slug) }}" class="flex items-center gap-3 min-w-0 flex-1">
        <!-- Squircle Icon Dark with Border -->
        <div class="w-11 h-11 sm:w-12 sm:h-12 rounded-[14px] bg-[#121318] border border-white/10 p-1 flex-shrink-0 flex items-center justify-center overflow-hidden shadow-md group-hover:scale-105 transition-transform duration-200">
            <img src="{{ $app->icon_url }}" alt="{{ $app->name }}" class="w-full h-full object-cover rounded-[10px]" loading="lazy"
                 onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
            <div class="w-full h-full bg-white/10 rounded-[10px] items-center justify-center text-white/90 font-bold text-base" style="display: none;">
                {{ strtoupper(substr($app->name, 0, 1)) }}
            </div>
        </div>

        <!-- Info Column -->
        <div class="min-w-0 flex-1">
            <h4 class="text-xs sm:text-[13.5px] font-bold text-white group-hover:text-sky-400 transition-colors truncate">
                {{ $app->name }}
            </h4>
            <p class="text-[11px] sm:text-xs text-[#8A8F98] truncate mt-0.5 font-medium">
                {{ $metaText }}
            </p>
        </div>
    </a>

    <!-- View Button Pill con estilo translúcido Haxmac y texto visible -->
    <a href="{{ route('app', $app->slug) }}"
       style="background-color: rgba(255, 255, 255, 0.12) !important; color: #38BDF8 !important;"
       class="px-4 py-1.5 rounded-full hover:bg-white/20 active:scale-95 text-xs font-bold transition-all shrink-0 cursor-pointer">
        View
    </a>
</div>
@endif
