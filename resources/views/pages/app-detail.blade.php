<x-app-layout>
    @php
        $cleanName = trim($application->name);
        $version = trim((string) ($application->version ?? ''));
        if (!empty($version) && !str_contains(strtolower($cleanName), strtolower($version))) {
            $fullTitle = "{$cleanName} {$version}";
        } else {
            $fullTitle = $cleanName;
        }

        $siteBrand = setting('site_name', config('app.name', 'GigaMac')) . setting('site_name_highlight', '.site');
        $siteBrand = trim($siteBrand) ?: config('app.name', 'GigaMac.site');
        $categoryName = $application->category->name ?? 'macOS';

        // Custom Title Template from Settings
        $titleTemplate = setting('seo_app_title_template', '{title} for Mac - {site_name}');
        $appTitle = str_replace(
            ['{title}', '{version}', '{site_name}', '{category}'],
            [$fullTitle, $version, $siteBrand, $categoryName],
            $titleTemplate
        );

        // Clean individual app description
        $rawDesc = trim(strip_tags((string) ($application->short_description ?: $application->description ?: '')));
        $rawDesc = preg_replace('/\s+/', ' ', $rawDesc);
        $cleanDesc = Str::limit($rawDesc, 130, '...');

        // Custom Description Template from Settings
        $descTemplate = setting('seo_app_desc_template', '{description} {title} for macOS. Safe, clean and verified software for Mac.');

        if (str_contains($descTemplate, '{description}')) {
            $descSnippet = !empty($cleanDesc) ? $cleanDesc : 'Safe, clean and verified software for Mac.';
            $appDesc = str_replace(
                ['{description}', '{title}', '{version}', '{site_name}', '{category}'],
                [$descSnippet, $fullTitle, $version, $siteBrand, $categoryName],
                $descTemplate
            );
        } else {
            $fallbackDesc = str_replace(
                ['{title}', '{version}', '{site_name}', '{category}'],
                [$fullTitle, $version, $siteBrand, $categoryName],
                $descTemplate
            );
            $appDesc = $cleanDesc ?: $fallbackDesc;
        }

        $appDesc = Str::limit(trim(preg_replace('/\s+/', ' ', $appDesc)), 160);
        $shareImage = route('app.og-image', $application->slug);
    @endphp

    @section('title', $appTitle)
    @section('description', $appDesc)
    @section('og_image', $shareImage)
    @section('og_type', 'article')
    @section('canonical', route('app', $application->slug))

    @section('schema')
    <script type="application/ld+json">
    {
        "@@context": "https://schema.org",
        "@@type": "SoftwareApplication",
        "name": "{{ addslashes($application->name) }}",
        "operatingSystem": "macOS",
        "applicationCategory": "{{ addslashes($application->category->name ?? 'Utilities') }}",
        "softwareVersion": "{{ addslashes($application->version ?? '1.0') }}",
        "fileSize": "{{ addslashes($application->formatted_size ?? '') }}",
        "description": "{{ addslashes($appDesc) }}",
        "image": "{{ $shareImage }}",
        "url": "{{ route('app', $application->slug) }}",
        "offers": {
            "@@type": "Offer",
            "price": "0",
            "priceCurrency": "USD"
        }@if($application->rating && $application->rating > 0),
        "aggregateRating": {
            "@@type": "AggregateRating",
            "ratingValue": "{{ number_format($application->rating, 1) }}",
            "reviewCount": "{{ max($application->reviews_count, 1) }}",
            "bestRating": "5",
            "worstRating": "1"
        }
        @endif
    }
    </script>
    <script type="application/ld+json">
    {
        "@@context": "https://schema.org",
        "@@type": "BreadcrumbList",
        "itemListElement": [
            {
                "@@type": "ListItem",
                "position": 1,
                "name": "Home",
                "item": "{{ route('home') }}"
            },
            {
                "@@type": "ListItem",
                "position": 2,
                "name": "{{ addslashes($application->category->name ?? 'Category') }}",
                "item": "{{ route('category', $application->category->slug ?? 'all') }}"
            },
            {
                "@@type": "ListItem",
                "position": 3,
                "name": "{{ addslashes($application->name) }}",
                "item": "{{ route('app', $application->slug) }}"
            }
        ]
    }
    </script>
    @endsection

    <div class="container-app py-6 sm:py-8 max-w-[1280px] mx-auto">
        <!-- 1. Breadcrumbs (Clean Minimalist HaxMac Style) -->
        <nav class="flex items-center gap-1.5 text-xs text-[#6E6E73] dark:text-[#8A8F98] mb-5 font-medium flex-wrap" aria-label="Breadcrumb">
            <a href="{{ route('home') }}" class="hover:text-[#1D1D1F] dark:hover:text-white transition-colors">Home</a>
            <span class="text-black/30 dark:text-white/40">›</span>
            <a href="{{ route('category', $application->category?->slug ?? 'applications') }}" class="hover:text-[#1D1D1F] dark:hover:text-white transition-colors">
                {{ $application->category?->name ?? 'Application' }}
            </a>
            <span class="text-black/30 dark:text-white/40">›</span>
            <span class="text-[#1D1D1F] dark:text-white/90 truncate">{{ $application->name }}</span>
        </nav>

        <!-- 2. Hero Identity Card (Floating App Banner) -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-5 mb-7">
            <div class="flex items-center gap-4 sm:gap-5 min-w-0">
                <!-- 96px Squircle Icon with subtle border & shadow -->
                <div class="w-20 h-20 sm:w-24 sm:h-24 rounded-[22px] sm:rounded-[24px] bg-white dark:bg-[#14151a] border border-black/10 dark:border-white/10 p-1.5 sm:p-2 shrink-0 flex items-center justify-center overflow-hidden shadow-lg dark:shadow-2xl">
                    <img src="{{ $application->icon_url }}" alt="{{ $application->name }}" class="w-full h-full object-cover rounded-[16px] sm:rounded-[18px]" loading="eager" decoding="async"
                         onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                    <div class="w-full h-full bg-black/5 dark:bg-white/10 rounded-[16px] items-center justify-center text-[#1D1D1F] dark:text-white font-black text-3xl" style="display: none;">
                        {{ strtoupper(substr($application->name, 0, 1)) }}
                    </div>
                </div>

                <!-- Title, Version & Category Updated -->
                <div class="min-w-0">
                    <div class="flex items-baseline gap-2.5 flex-wrap">
                        <h1 class="text-2xl sm:text-3xl lg:text-[32px] font-black text-[#1D1D1F] dark:text-white tracking-tight leading-tight">
                            {{ $application->name }}
                        </h1>
                        @if($application->version)
                            <span class="text-lg sm:text-xl lg:text-[22px] font-bold text-[#515154] dark:text-white/90 font-mono">
                                {{ $application->version }}
                            </span>
                        @endif
                    </div>

                    <div class="flex items-center gap-2 text-xs sm:text-[13px] text-[#6E6E73] dark:text-[#8A8F98] mt-1 font-medium">
                        <span>{{ $application->category?->name ?? 'Application' }}</span>
                        <span>·</span>
                        <span>Updated {{ $application->updated_at->format('F j, Y') }}</span>
                    </div>

                    <!-- Download CTA (Vibrant Blue Pill matching Haxmac) -->
                    <div class="mt-3.5 flex items-center gap-3 flex-wrap">
                        @if($application->has_torrent && empty($application->download_url_external) && empty($application->download_url))
                            <a href="{{ route('download', ['application' => $application->slug, 'type' => 'torrent']) }}"
                               class="inline-flex items-center gap-2 px-6 py-2.5 rounded-full bg-emerald-500 hover:bg-emerald-400 active:scale-95 text-black font-extrabold text-xs sm:text-[13px] shadow-lg shadow-emerald-500/25 transition-all">
                                <svg class="w-4 h-4 text-black" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3"/>
                                </svg>
                                <span>Download Torrent</span>
                            </a>
                        @else
                            <a href="{{ route('download', $application->slug) }}"
                               class="inline-flex items-center gap-2 px-6 py-2.5 rounded-full bg-[#0071E3] hover:bg-[#0077ED] active:scale-95 text-white font-extrabold text-xs sm:text-[13px] shadow-lg shadow-[#0071E3]/30 transition-all">
                                <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3"/>
                                </svg>
                                <span>Download Now</span>
                            </a>
                        @endif

                        @if($application->download_url_external || $application->website_url)
                            <a href="{{ $application->download_url_external ?: $application->website_url }}" target="_blank" rel="noopener noreferrer"
                               class="text-xs text-[#6E6E73] dark:text-[#8A8F98] hover:text-[#0071E3] dark:hover:text-white transition-colors inline-flex items-center gap-1.5 py-1 px-2.5 rounded-full hover:bg-black/5 dark:hover:bg-white/[0.05]"
                               title="Official Website">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <circle cx="12" cy="12" r="10"></circle>
                                    <line x1="2" y1="12" x2="22" y2="12"></line>
                                    <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path>
                                </svg>
                                <span>Official Website</span>
                            </a>
                        @endif

                        <button type="button"
                                @click="$dispatch('open-report-modal')"
                                onclick="window.dispatchEvent(new CustomEvent('open-report-modal'))"
                                class="text-xs text-[#6E6E73] dark:text-[#8A8F98] hover:text-amber-500 transition-colors inline-flex items-center gap-1.5 cursor-pointer py-1 px-2.5 rounded-full hover:bg-black/5 dark:hover:bg-white/[0.05]"
                                title="Report broken link">
                            <svg class="w-3.5 h-3.5 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                            </svg>
                            <span>Report link</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. Redesigned Technical Specs Bar (5-Column macOS Spec Cards) -->
        @php
            $rawPlatform = $application->platform ?? 'macOS 12.0 or later';
            preg_match('/(macOS|OS\s*X)\s*([\d.]+)/i', $rawPlatform, $osMatch);
            $requiresShort = ! empty($osMatch[0]) ? $osMatch[0] . '+' : 'macOS 12.0+';
            $archLabel = str_contains(strtolower($rawPlatform), 'apple silicon') || str_contains(strtolower($rawPlatform), 'universal')
                ? 'Universal'
                : (str_contains(strtolower($rawPlatform), 'intel') ? 'Intel x64' : 'Universal');
            $archSub = str_contains(strtolower($rawPlatform), 'intel') && ! str_contains(strtolower($rawPlatform), 'apple silicon')
                ? 'Intel Mac'
                : 'Apple Silicon & Intel';
            $sizePackageLabel = $application->has_torrent ? 'Torrent / Magnet' : 'Verified DMG / PKG';
        @endphp
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3 mb-10">
            <!-- 1. Version -->
            <div class="haxmac-box-container !p-3.5 sm:!p-4 flex items-start gap-3">
                <div class="w-8 h-8 rounded-[9px] bg-[#0071E3]/12 dark:bg-sky-500/15 text-[#0071E3] dark:text-sky-400 flex items-center justify-center shrink-0 mt-0.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 0 0 3 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 0 0 5.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 0 0 9.568 3Z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 6h.008v.008H6V6Z"/>
                    </svg>
                </div>
                <div class="min-w-0">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-[#6E6E73] dark:text-[#8A8F98] block">Version</span>
                    <span class="font-heading text-[15px] font-bold text-[#1D1D1F] dark:text-white block truncate mt-0.5">v{{ $application->version ?? '1.0' }}</span>
                    <span class="text-[11px] text-[#6E6E73] dark:text-[#8A8F98] block truncate">{{ $application->released_at ? $application->released_at->format('M j, Y') : $application->updated_at->format('M j, Y') }}</span>
                </div>
            </div>

            <!-- 2. Size -->
            <div class="haxmac-box-container !p-3.5 sm:!p-4 flex items-start gap-3">
                <div class="w-8 h-8 rounded-[9px] bg-violet-500/12 dark:bg-violet-500/15 text-violet-600 dark:text-violet-400 flex items-center justify-center shrink-0 mt-0.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 6.375c0 2.278-3.694 4.125-8.25 4.125S3.75 8.653 3.75 6.375m16.5 0c0-2.278-3.694-4.125-8.25-4.125S3.75 4.097 3.75 6.375m16.5 0v11.25c0 2.278-3.694 4.125-8.25 4.125s-8.25-1.847-8.25-4.125V6.375"/>
                    </svg>
                </div>
                <div class="min-w-0">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-[#6E6E73] dark:text-[#8A8F98] block">Size</span>
                    <span class="font-heading text-[15px] font-bold text-[#1D1D1F] dark:text-white block truncate mt-0.5">{{ $application->formatted_size }}</span>
                    <span class="text-[11px] text-[#6E6E73] dark:text-[#8A8F98] block truncate">{{ $sizePackageLabel }}</span>
                </div>
            </div>

            <!-- 3. Requires -->
            <div class="haxmac-box-container !p-3.5 sm:!p-4 flex items-start gap-3">
                <div class="w-8 h-8 rounded-[9px] bg-emerald-500/12 dark:bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0 mt-0.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 17.25v1.007a3 3 0 0 1-.879 2.122L7.5 21h9l-.621-.621A3 3 0 0 1 15 18.257V17.25m6-12V15a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 15V5.25A2.25 2.25 0 0 1 5.25 3h13.5A2.25 2.25 0 0 1 21 5.25Z"/>
                    </svg>
                </div>
                <div class="min-w-0">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-[#6E6E73] dark:text-[#8A8F98] block">Requires</span>
                    <span class="font-heading text-[15px] font-bold text-[#1D1D1F] dark:text-white block truncate mt-0.5" title="{{ $rawPlatform }}">{{ $requiresShort }}</span>
                    <span class="text-[11px] text-[#6E6E73] dark:text-[#8A8F98] block truncate">or newer</span>
                </div>
            </div>

            <!-- 4. Architecture -->
            <div class="haxmac-box-container !p-3.5 sm:!p-4 flex items-start gap-3">
                <div class="w-8 h-8 rounded-[9px] bg-amber-500/12 dark:bg-amber-500/15 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0 mt-0.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 3v1.5M4.5 8.25H3m18 0h-1.5M4.5 12H3m18 0h-1.5m-15 3.75H3m18 0h-1.5M8.25 19.5V21M12 3v1.5m0 15V21m3.75-18v1.5m0 15V21m-9-1.5h10.5a2.25 2.25 0 0 0 2.25-2.25V6.75a2.25 2.25 0 0 0-2.25-2.25H6.75A2.25 2.25 0 0 0 4.5 6.75v10.5a2.25 2.25 0 0 0 2.25 2.25Zm.75-12h9v9h-9v-9Z"/>
                    </svg>
                </div>
                <div class="min-w-0">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-[#6E6E73] dark:text-[#8A8F98] block">Architecture</span>
                    <span class="font-heading text-[15px] font-bold text-[#1D1D1F] dark:text-white block truncate mt-0.5">{{ $archLabel }}</span>
                    <span class="text-[11px] text-[#6E6E73] dark:text-[#8A8F98] block truncate">{{ $archSub }}</span>
                </div>
            </div>

            <!-- 5. Downloads -->
            <div class="haxmac-box-container !p-3.5 sm:!p-4 flex items-start gap-3 col-span-2 sm:col-span-1">
                <div class="w-8 h-8 rounded-[9px] bg-sky-500/12 dark:bg-sky-500/15 text-sky-600 dark:text-sky-400 flex items-center justify-center shrink-0 mt-0.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3"/>
                    </svg>
                </div>
                <div class="min-w-0">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-[#6E6E73] dark:text-[#8A8F98] block">Downloads</span>
                    <span class="font-heading text-[15px] font-bold text-[#1D1D1F] dark:text-white block truncate mt-0.5">{{ $application->formatted_downloads }}</span>
                    <span class="text-[11px] text-[#6E6E73] dark:text-[#8A8F98] block truncate">All-time installs</span>
                </div>
            </div>
        </div>

        <!-- 4. Screenshots Carousel Section -->
        @if(($application->images && $application->images->count() > 0) || $application->screenshot_url)
        <div class="mb-10" x-data="{ zoomModal: null }">
            <h2 class="text-lg font-bold text-[#1D1D1F] dark:text-white mb-3.5 tracking-tight px-1">Screenshots</h2>
            <!-- Horizontal scrollable slider -->
            <div class="flex items-center gap-4 overflow-x-auto pb-4 pt-1 snap-x no-scrollbar">
                @if($application->images && $application->images->count() > 0)
                    @foreach($application->images as $img)
                        <div class="snap-start shrink-0 w-[280px] sm:w-[360px] lg:w-[400px] rounded-2xl overflow-hidden bg-white dark:bg-[#14151a] border border-black/10 dark:border-white/10 shadow-md dark:shadow-xl cursor-pointer hover:border-[#0071E3] dark:hover:border-white/30 transition-all duration-200"
                             @click="zoomModal = '{{ $img->url }}'">
                            <img src="{{ $img->url }}" alt="{{ $application->name }} screenshot" class="w-full h-[200px] sm:h-[240px] object-cover hover:scale-[1.02] transition-transform duration-300" loading="lazy">
                        </div>
                    @endforeach
                @elseif($application->screenshot_url)
                    <div class="snap-start shrink-0 w-[280px] sm:w-[360px] lg:w-[400px] rounded-2xl overflow-hidden bg-white dark:bg-[#14151a] border border-black/10 dark:border-white/10 shadow-md dark:shadow-xl cursor-pointer hover:border-[#0071E3] dark:hover:border-white/30 transition-all duration-200"
                         @click="zoomModal = '{{ $application->screenshot_url }}'">
                        <img src="{{ $application->screenshot_url }}" alt="{{ $application->name }} screenshot" class="w-full h-[200px] sm:h-[240px] object-cover hover:scale-[1.02] transition-transform duration-300" loading="lazy">
                    </div>
                @endif
            </div>

            <!-- Lightbox Zoom Modal -->
            <div x-show="zoomModal" x-cloak
                 @keydown.escape.window="zoomModal = null"
                 class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/90 backdrop-blur-md"
                 @click.away="zoomModal = null">
                <div class="relative max-w-5xl w-full">
                    <button type="button" @click="zoomModal = null" class="absolute -top-10 right-0 text-white/80 hover:text-white text-xs font-bold bg-white/10 px-3 py-1 rounded-full cursor-pointer">
                        Close ✕
                    </button>
                    <img :src="zoomModal" alt="Screenshot preview" class="max-w-full max-h-[85vh] mx-auto object-contain rounded-2xl border border-white/15 shadow-2xl">
                </div>
            </div>
        </div>
        @endif

        <!-- 5. Two-Column Main Content & Sidebar Layout -->
        <div class="grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_340px] gap-6 sm:gap-8 mb-10">
            <!-- Main Column (Left, ~70%) -->
            <div class="space-y-6">
                <!-- App Description & Features Card (HaxMac exact layout) -->
                <div class="haxmac-box-container space-y-6">
                    <div class="text-[14.5px] leading-relaxed text-[#374151] dark:text-[#c0c5cf] space-y-4">
                        @if(!empty($application->description))
                            {!! $application->description !!}
                        @else
                            <p>{{ $application->name }} is a verified, high-performance software solution for macOS.</p>
                        @endif
                    </div>

                    @if(!empty($application->features))
                        <div>
                            <h3 class="text-base sm:text-[17px] font-bold text-[#1D1D1F] dark:text-white mb-3">Features</h3>
                            <div class="haxmac-features">
                                {!! $application->features !!}
                            </div>
                        </div>
                    @endif
                </div>

                <!-- What's New / Changelog Card -->
                <div class="haxmac-box-container">
                    <div class="flex items-center justify-between pb-3 border-b border-black/[0.08] dark:border-white/[0.08] mb-3">
                        <h3 class="text-base font-bold text-[#1D1D1F] dark:text-white">What's New</h3>
                        <span class="text-xs text-[#6E6E73] dark:text-[#8A8F98]">{{ $application->updated_at->format('F j, Y') }}</span>
                    </div>
                    <div class="text-xs sm:text-[13.5px] text-[#6E6E73] dark:text-[#8A8F98]">
                        <div class="font-bold text-[#1D1D1F] dark:text-white mb-1.5">Version {{ $application->version ?? '1.0' }}</div>
                        @if(!empty($application->whats_new))
                            <div class="prose prose-invert max-w-none text-xs sm:text-sm text-[#374151] dark:text-[#c0c5cf]">
                                {!! $application->whats_new !!}
                            </div>
                        @else
                            <p>Release notes were verified and optimized for macOS Sequoia and Apple Silicon.</p>
                        @endif
                    </div>
                </div>

                <!-- Social Share Bar (Pills style) -->
                <div class="flex items-center gap-2 flex-wrap text-xs text-[#6E6E73] dark:text-[#8A8F98]">
                    <span class="font-bold mr-1 text-[#1D1D1F] dark:text-white/80">Share:</span>
                    <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode(url()->current()) }}" target="_blank" rel="noopener noreferrer" class="px-3.5 py-1.5 rounded-full bg-black/5 dark:bg-white/[0.06] hover:bg-black/10 dark:hover:bg-white/[0.12] text-[#1D1D1F] dark:text-white/90 hover:text-[#0071E3] dark:hover:text-white transition-colors">Facebook</a>
                    <a href="https://twitter.com/intent/tweet?url={{ urlencode(url()->current()) }}&text={{ urlencode($application->name) }}" target="_blank" rel="noopener noreferrer" class="px-3.5 py-1.5 rounded-full bg-black/5 dark:bg-white/[0.06] hover:bg-black/10 dark:hover:bg-white/[0.12] text-[#1D1D1F] dark:text-white/90 hover:text-[#0071E3] dark:hover:text-white transition-colors">𝕏</a>
                    <a href="https://api.whatsapp.com/send?text={{ urlencode($application->name . ' - ' . url()->current()) }}" target="_blank" rel="noopener noreferrer" class="px-3.5 py-1.5 rounded-full bg-black/5 dark:bg-white/[0.06] hover:bg-black/10 dark:hover:bg-white/[0.12] text-[#1D1D1F] dark:text-white/90 hover:text-[#0071E3] dark:hover:text-white transition-colors">WhatsApp</a>
                    <a href="https://t.me/share/url?url={{ urlencode(url()->current()) }}&text={{ urlencode($application->name) }}" target="_blank" rel="noopener noreferrer" class="px-3.5 py-1.5 rounded-full bg-black/5 dark:bg-white/[0.06] hover:bg-black/10 dark:hover:bg-white/[0.12] text-[#1D1D1F] dark:text-white/90 hover:text-[#0071E3] dark:hover:text-white transition-colors">Telegram</a>
                    <a href="https://reddit.com/submit?url={{ urlencode(url()->current()) }}&title={{ urlencode($application->name) }}" target="_blank" rel="noopener noreferrer" class="px-3.5 py-1.5 rounded-full bg-black/5 dark:bg-white/[0.06] hover:bg-black/10 dark:hover:bg-white/[0.12] text-[#1D1D1F] dark:text-white/90 hover:text-[#0071E3] dark:hover:text-white transition-colors">Reddit</a>
                    <button type="button" onclick="navigator.clipboard.writeText('{{ url()->current() }}'); alert('Link copied to clipboard!');" class="px-3.5 py-1.5 rounded-full bg-black/5 dark:bg-white/[0.06] hover:bg-black/10 dark:hover:bg-white/[0.12] text-[#1D1D1F] dark:text-white/90 hover:text-[#0071E3] dark:hover:text-white transition-colors cursor-pointer">Copy link</button>
                </div>
            </div>

            <!-- Sidebar (Right, ~30%) -->
            <div class="space-y-6">
                <!-- Recent Posts Widget Card (HaxMac exact layout) -->
                <div class="haxmac-box-container !p-5">
                    <div class="flex items-center justify-between pb-3 border-b border-black/[0.08] dark:border-white/[0.08] mb-1 px-1">
                        <h3 class="text-[15px] font-bold text-[#1D1D1F] dark:text-white tracking-tight">Recent posts</h3>
                        <a href="{{ route('new') }}" class="text-xs font-semibold text-[#0071E3] dark:text-sky-400 hover:text-[#0077ED] dark:hover:text-sky-300">See all &rsaquo;</a>
                    </div>
                    <div>
                        @foreach($recentPosts->take(6) as $recentApp)
                            <a href="{{ route('app', $recentApp->slug) }}" class="haxmac-recent-row group">
                                <div class="haxmac-recent-icon w-[42px] h-[42px] rounded-[11px] bg-[#F5F5F7] dark:bg-[#14151a] border border-black/10 dark:border-white/10 p-0.5 shrink-0 overflow-hidden shadow-sm flex items-center justify-center transition-transform">
                                    <img src="{{ $recentApp->icon_url }}" alt="{{ $recentApp->name }}" class="w-full h-full object-cover rounded-[9px]" loading="lazy"
                                         onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                    <div class="w-full h-full bg-black/5 dark:bg-white/10 rounded-[9px] items-center justify-center text-[#1D1D1F] dark:text-white/90 font-bold text-xs" style="display: none;">
                                        {{ strtoupper(substr($recentApp->name, 0, 1)) }}
                                    </div>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <h4 class="haxmac-recent-title text-[13.5px] font-bold text-[#1D1D1F] dark:text-white transition-colors truncate">
                                        {{ $recentApp->name }}
                                    </h4>
                                    <p class="text-[11.5px] text-[#6E6E73] dark:text-[#8A8F98] truncate mt-0.5 font-medium">
                                        @if($recentApp->version) v{{ $recentApp->version }} · @endif Updated {{ $recentApp->updated_at->format('M j, Y') }}
                                    </p>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </div>

                <!-- Version History Widget Card (HaxMac Organized Style) -->
                <div class="haxmac-box-container !p-5" x-data="{ showAllVersions: false }">
                    <div class="flex items-center justify-between pb-3 border-b border-black/[0.08] dark:border-white/[0.08] mb-1 px-1">
                        <div class="flex items-center gap-2">
                            <h3 class="text-[15px] font-bold text-[#1D1D1F] dark:text-white tracking-tight">Version history</h3>
                        </div>
                        <span class="text-[11px] font-semibold text-[#0071E3] dark:text-sky-400 bg-[#0071E3]/10 dark:bg-sky-400/10 px-2 py-0.5 rounded-full">
                            {{ $application->versions && $application->versions->count() > 0 ? $application->versions->count() : 1 }} {{ Str::plural('build', max($application->versions?->count() ?? 0, 1)) }}
                        </span>
                    </div>

                    <div>
                        @if($application->versions && $application->versions->count() > 0)
                            @foreach($application->versions as $ver)
                                <div x-show="showAllVersions || {{ $loop->index }} < 4"
                                     x-transition:enter="transition ease-out duration-150"
                                     x-transition:enter-start="opacity-0 -translate-y-1"
                                     x-transition:enter-end="opacity-100 translate-y-0"
                                     class="flex items-center justify-between gap-3 py-2.5 px-1 border-b border-black/[0.06] dark:border-white/[0.06] last:border-b-0">
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <span class="text-[13px] font-bold font-mono text-[#1D1D1F] dark:text-white">v{{ $ver->version }}</span>
                                            @if($ver->is_current || ($loop->first && !$application->versions->contains('is_current', true)))
                                                <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-400 bg-emerald-500/15 border border-emerald-500/30 px-1.5 py-0.5 rounded-md leading-none">Latest</span>
                                            @else
                                                <span class="text-[10px] font-medium text-[#6E6E73] dark:text-[#8A8F98] bg-black/5 dark:bg-white/5 px-1.5 py-0.5 rounded leading-none">Archived</span>
                                            @endif
                                        </div>
                                        <p class="text-[11px] text-[#6E6E73] dark:text-[#8A8F98] mt-0.5 truncate">
                                            <span>{{ $ver->released_at ? $ver->released_at->format('M j, Y') : $application->updated_at->format('M j, Y') }}</span>
                                            @if($ver->size)
                                                <span>·</span>
                                                <span>{{ $ver->size }}</span>
                                            @endif
                                        </p>
                                    </div>

                                    <div class="flex items-center gap-1.5 shrink-0">
                                        @if($ver->torrent_url || $ver->torrent_file_path)
                                            <a href="{{ route('download', ['application' => $application->slug, 'version' => $ver->id, 'type' => 'torrent']) }}"
                                               class="text-[11px] font-bold text-emerald-600 dark:text-emerald-400 hover:underline px-1.5 py-0.5"
                                               title="Download Torrent v{{ $ver->version }}">
                                                Torrent
                                            </a>
                                        @endif
                                        <a href="{{ route('download', ['application' => $application->slug, 'version' => $ver->id]) }}"
                                           class="haxmac-btn-view-pill !text-[11px] !py-1 !px-2.5"
                                           title="Download v{{ $ver->version }}">
                                            Download
                                        </a>
                                    </div>
                                </div>
                            @endforeach

                            @if($application->versions->count() > 4)
                                <button type="button"
                                        @click="showAllVersions = !showAllVersions"
                                        class="w-full mt-2 pt-2 text-center text-xs font-semibold text-[#0071E3] dark:text-sky-400 hover:underline cursor-pointer flex items-center justify-center gap-1">
                                    <span x-text="showAllVersions ? 'Show fewer versions' : 'Show all {{ $application->versions->count() }} versions &rsaquo;'"></span>
                                </button>
                            @endif
                        @else
                            <div class="flex items-center justify-between gap-3 py-2.5 px-1">
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-2">
                                        <span class="text-[13px] font-bold font-mono text-[#1D1D1F] dark:text-white">v{{ $application->version ?? '1.0' }}</span>
                                        <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-400 bg-emerald-500/15 border border-emerald-500/30 px-1.5 py-0.5 rounded-md leading-none">Latest</span>
                                    </div>
                                    <p class="text-[11px] text-[#6E6E73] dark:text-[#8A8F98] mt-0.5 truncate">
                                        <span>{{ $application->updated_at->format('M j, Y') }}</span>
                                        @if($application->formatted_size)
                                            <span>·</span>
                                            <span>{{ $application->formatted_size }} MB</span>
                                        @endif
                                    </p>
                                </div>
                                <a href="{{ route('download', $application->slug) }}" class="haxmac-btn-view-pill !text-[11px] !py-1 !px-2.5">
                                    Download
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- 6. More apps for you (Related Apps Grid in unified container) -->
        @if(isset($moreApps) && $moreApps->count() > 0)
        <div class="mb-10">
            <div class="flex items-center justify-between mb-3 px-1">
                <h2 class="text-lg font-bold text-[#1D1D1F] dark:text-white tracking-tight">More apps for you</h2>
                <a href="{{ route('category', $application->category?->slug ?? 'applications') }}" class="text-xs font-semibold text-[#0071E3] dark:text-sky-400 hover:text-[#0077ED] dark:hover:text-sky-300">
                    See all {{ $application->category?->name ?? 'Apps' }} &rsaquo;
                </a>
            </div>
            <div class="haxmac-box-container">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 sm:gap-4">
                    @foreach($moreApps->take(6) as $altApp)
                        <div class="haxmac-item-row group">
                            <a href="{{ route('app', $altApp->slug) }}" class="flex items-center gap-3.5 min-w-0 flex-1">
                                <div class="haxmac-item-icon">
                                    <img src="{{ $altApp->icon_url }}" alt="{{ $altApp->name }}" loading="lazy"
                                         onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                    <div class="w-full h-full bg-black/5 dark:bg-white/10 rounded-[10px] items-center justify-center text-[#1D1D1F] dark:text-white/90 font-bold text-base" style="display: none;">
                                        {{ strtoupper(substr($altApp->name, 0, 1)) }}
                                    </div>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <h4 class="text-[14px] font-bold text-[#1D1D1F] dark:text-white group-hover:text-[#0071E3] dark:group-hover:text-sky-400 transition-colors truncate">
                                        {{ $altApp->name }}
                                    </h4>
                                    <p class="text-[12px] text-[#6E6E73] dark:text-[#8A8F98] truncate mt-0.5 font-medium">
                                        {{ $altApp->category?->name ?? 'Apps' }} · v{{ $altApp->version }}
                                    </p>
                                </div>
                            </a>
                            <a href="{{ route('app', $altApp->slug) }}" class="haxmac-btn-view-pill">View</a>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
        @endif

        <!-- 7. Ratings & Reviews Widget -->
        <div class="haxmac-box-container mb-10 !p-4 sm:!p-5"
             x-data="{ 
                 currentRating: {{ $userRating ?? 0 }},
                 hoverRating: 0 
             }">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h3 class="text-base font-bold text-[#1D1D1F] dark:text-white">Ratings &amp; Reviews</h3>
                    <span class="text-xs text-[#6E6E73] dark:text-[#8A8F98]">({{ $application->reviews_count > 0 ? $application->reviews_count : 1 }} {{ Str::plural('rating', max($application->reviews_count, 1)) }})</span>
                </div>
                <div class="flex items-center gap-3">
                    <span class="text-xs sm:text-[13px] text-[#1D1D1F] dark:text-white/90 font-medium">How would you rate this app?</span>
                    <div class="inline-flex items-center gap-1" @mouseleave="hoverRating = 0">
                        @for($i = 1; $i <= 5; $i++)
                            <button type="button" class="cursor-pointer transition-transform hover:scale-125 focus:outline-none text-lg text-amber-400"
                                    @mouseenter="hoverRating = {{ $i }}"
                                    @click="window.dispatchEvent(new CustomEvent('select-form-rating', { detail: {{ $i }} }))"
                                    :class="(hoverRating > 0 ? {{ $i }} <= hoverRating : (currentRating > 0 && {{ $i }} <= currentRating)) ? 'text-amber-400 drop-shadow-[0_0_8px_rgba(251,191,36,0.6)]' : 'text-slate-300 dark:text-slate-600'">
                                ★
                            </button>
                        @endfor
                    </div>
                </div>
            </div>
        </div>

        <!-- 8. Comments Section -->
        <div class="mb-12">
            <div class="flex items-center justify-between mb-4 px-1">
                <h3 class="text-lg font-bold text-[#1D1D1F] dark:text-white">
                    {{ $application->approvedReviews->count() }} {{ Str::plural('Comment', $application->approvedReviews->count()) }}
                </h3>
                <div class="flex items-center gap-1 text-xs">
                    <a href="?sort_comments=top" class="px-2.5 py-1 rounded-full {{ request('sort_comments', 'top') === 'top' ? 'bg-black/5 dark:bg-white/10 text-[#1D1D1F] dark:text-white font-bold' : 'text-[#6E6E73] dark:text-[#8A8F98] hover:text-[#1D1D1F] dark:hover:text-white' }}">Top</a>
                    <a href="?sort_comments=new" class="px-2.5 py-1 rounded-full {{ request('sort_comments') === 'new' ? 'bg-black/5 dark:bg-white/10 text-[#1D1D1F] dark:text-white font-bold' : 'text-[#6E6E73] dark:text-[#8A8F98] hover:text-[#1D1D1F] dark:hover:text-white' }}">New</a>
                    <a href="?sort_comments=trending" class="px-2.5 py-1 rounded-full {{ request('sort_comments') === 'trending' ? 'bg-black/5 dark:bg-white/10 text-[#1D1D1F] dark:text-white font-bold' : 'text-[#6E6E73] dark:text-[#8A8F98] hover:text-[#1D1D1F] dark:hover:text-white' }}">Trending</a>
                </div>
            </div>

            <!-- Leave a reply form -->
            <div class="haxmac-box-container mb-6">
                <h4 class="text-sm font-bold text-[#1D1D1F] dark:text-white mb-2">Leave a reply</h4>
                <p class="text-xs text-[#6E6E73] dark:text-[#8A8F98] mb-4">Your email address will not be published. Required fields are marked *</p>
                <form action="{{ route('app.review', $application->slug) }}" method="POST" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-[#8A8F98] mb-1">Comment *</label>
                        <textarea name="comment" rows="4" required placeholder="Share whether the build worked, on which Mac, and on which macOS..."
                                  class="w-full bg-[#171920] border border-white/10 rounded-xl p-3 text-xs sm:text-sm text-white placeholder-slate-500 focus:outline-none focus:border-sky-400"></textarea>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-[#8A8F98] mb-1">Name *</label>
                            <input type="text" name="author_name" value="{{ old('author_name', auth()->user()->name ?? '') }}" required
                                   class="w-full bg-[#171920] border border-white/10 rounded-xl px-3 py-2 text-xs sm:text-sm text-white focus:outline-none focus:border-sky-400">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-[#8A8F98] mb-1">Email *</label>
                            <input type="email" name="email" value="{{ old('email', auth()->user()->email ?? '') }}" required
                                   class="w-full bg-[#171920] border border-white/10 rounded-xl px-3 py-2 text-xs sm:text-sm text-white focus:outline-none focus:border-sky-400">
                        </div>
                    </div>
                    <div class="pt-2 flex items-center justify-between flex-wrap gap-2">
                        <button type="submit" class="px-5 py-2 rounded-full bg-[#0071E3] hover:bg-[#0077ED] text-white font-bold text-xs sm:text-[13px] shadow-md transition-all cursor-pointer">
                            Post comment
                        </button>
                        <span class="text-[11px] text-[#6B7280]">Comments are moderated before they appear.</span>
                    </div>
                </form>
            </div>

            <!-- Comments List -->
            @if($application->rootApprovedReviews->count() > 0)
            <div class="haxmac-box-container divide-y divide-white/[0.08]">
                @foreach($application->rootApprovedReviews as $review)
                    <div class="py-4 first:pt-0 last:pb-0">
                        <div class="flex items-center justify-between mb-2">
                            <div class="flex items-center gap-2.5">
                                <div class="w-8 h-8 rounded-full bg-sky-500/20 text-sky-400 font-bold text-xs flex items-center justify-center">
                                    {{ strtoupper(substr($review->author_name, 0, 2)) }}
                                </div>
                                <span class="text-xs font-bold text-white">{{ $review->author_name }}</span>
                                @if($review->rating > 0)
                                    <span class="text-xs text-amber-400 font-semibold">★ {{ $review->rating }}</span>
                                @endif
                            </div>
                            <span class="text-[11px] text-[#8A8F98]">{{ $review->created_at->diffForHumans() }}</span>
                        </div>
                        <p class="text-xs sm:text-[13.5px] text-[#c0c5cf] leading-relaxed mb-2 pl-10">
                            {{ $review->comment }}
                        </p>
                    </div>
                @endforeach
            </div>
            @endif
        </div>
    </div>

    <!-- Modal for Reporting Broken Link -->
    <x-report-modal :application="$application" />
</x-app-layout>
