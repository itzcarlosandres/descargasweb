@props(['app', 'index' => 0])

@php
    if (is_string($app)) {
        $app = \App\Models\Application::where('slug', $app)->orWhere('id', $app)->first();
    }

    // Gradientes idénticos a la imagen de Haxmac:
    // Card 0 (Izquierda): Magenta suave / Púrpura profundo a violeta oscuro
    // Card 1 (Derecha): Azul profundo a cian / navy oscuro
    $gradientStyle = ($index % 2 === 0)
        ? 'background: radial-gradient(130% 120% at 20% 20%, #B83280 0%, #701A75 42%, #200D2D 100%);'
        : 'background: radial-gradient(130% 120% at 20% 20%, #0284C7 0%, #0369A1 42%, #081B2B 100%);';

    $borderColor = ($index % 2 === 0) ? 'border-[#C026D3]/20' : 'border-[#38BDF8]/20';

    $categoryName = $app?->category?->name ?? 'System Utilities';
    $versionText = $app?->version ? "v{$app->version}" : '';
    $metaText = trim("{$categoryName} " . ($versionText ? "· {$versionText}" : ''));
@endphp

@if($app && is_object($app))
<div class="relative overflow-hidden rounded-[26px] border {{ $borderColor }} p-6 sm:p-7 shadow-2xl flex flex-col justify-between min-h-[190px] sm:min-h-[210px] group transition-all duration-300"
     style="{{ $gradientStyle }}">

    <!-- Top Left: Label & Title (max-w para que no choque con el icono) -->
    <div class="relative z-10 max-w-[62%] sm:max-w-[68%]">
        <span class="text-[10px] sm:text-[11px] font-black uppercase tracking-wider text-white/80 block mb-1">
            POPULAR THIS WEEK
        </span>
        <h3 class="text-xl sm:text-2xl lg:text-[25px] font-black text-white tracking-tight leading-snug line-clamp-2 drop-shadow-sm">
            {{ $app->name }}
        </h3>
    </div>

    <!-- Floating 3D Icon at right (Squircle macOS con borde oscuro y sombra profunda idéntico a la imagen) -->
    <div class="absolute right-5 sm:right-7 top-1/2 -translate-y-1/2 w-20 h-20 sm:w-24 sm:h-24 lg:w-28 lg:h-28 rounded-[24px] sm:rounded-[28px] bg-[#121318]/90 p-2 sm:p-2.5 border border-white/15 shadow-[0_20px_45px_rgba(0,0,0,0.65)] flex items-center justify-center transform group-hover:scale-105 transition-transform duration-300">
        <img src="{{ $app->icon_url }}" alt="{{ $app->name }}" class="w-full h-full object-cover rounded-[18px] sm:rounded-[22px]" loading="lazy"
             onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
        <div class="w-full h-full bg-white/10 rounded-[18px] items-center justify-center text-white font-black text-2xl" style="display: none;">
            {{ strtoupper(substr($app->name, 0, 1)) }}
        </div>
    </div>

    <!-- Bottom Left: Category · Version & View Button -->
    <div class="relative z-10 flex items-center justify-between gap-3 pt-5">
        <div class="text-xs sm:text-[13px] font-medium text-white/80 truncate max-w-[60%] sm:max-w-[70%]">
            {{ $metaText }}
        </div>

        <a href="{{ route('app', $app->slug) }}"
           style="background-color: #ffffff !important; color: #000000 !important;"
           class="px-5 py-1.5 rounded-full text-xs sm:text-[13px] font-black shadow-lg hover:bg-slate-100 active:scale-95 transition-all duration-200 shrink-0 cursor-pointer">
            View
        </a>
    </div>
</div>
@endif
