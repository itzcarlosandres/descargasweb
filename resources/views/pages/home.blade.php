<x-app-layout>
    @section('title', setting('seo_meta_title', 'Discover the best free Mac apps & games - ' . config('app.name')))
    @section('description', setting('seo_meta_description', 'Curated, fast and safe downloads for macOS — updated daily.'))
    @section('og_image', asset('images/og-share.jpg'))
    @section('canonical', route('home'))

    @section('schema')
    <script type="application/ld+json">
    {
        "@@context": "https://schema.org",
        "@@type": "WebSite",
        "name": "{{ setting('site_name', 'HackMac') }}{{ setting('site_name_highlight', '.cc') }}",
        "url": "{{ route('home') }}",
        "description": "{{ addslashes(setting('seo_meta_description', 'Curated, fast and safe downloads for macOS — updated daily.')) }}",
        "potentialAction": {
            "@@type": "SearchAction",
            "target": "{{ route('search') }}?q={search_term_string}",
            "query-input": "required name=search_term_string"
        }
    }
    </script>
    <script type="application/ld+json">
    {
        "@@context": "https://schema.org",
        "@@type": "Organization",
        "name": "{{ setting('site_name', 'HackMac') }}{{ setting('site_name_highlight', '.cc') }}",
        "url": "{{ route('home') }}",
        "logo": "{{ asset('favicon.svg') }}",
        "sameAs": {!! json_encode(array_values(array_filter([setting('twitter_url'), setting('telegram_channel')]))) !!}
    }
    </script>
    @endsection

    <div class="container-app pt-3 sm:pt-4 pb-12">
        <section class="hero-split" role="region" aria-label="Discover the best free Mac apps &amp; games">
            <div>
                <h1 class="hero-split-title">
                    {{ setting('site_tagline', 'Discover the best free Mac apps & games') }}
                </h1>
                <p class="hero-split-sub">
                    {{ setting('site_description', 'Curated, fast and safe downloads for macOS — updated daily.') }}
                </p>
                <form class="hero-split-search" role="search" method="get" action="{{ route('search') }}">
                    <svg class="w-4 h-4 text-[#86868B] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="11" cy="11" r="7"></circle>
                        <path d="m21 21-4.3-4.3"></path>
                    </svg>
                    <input type="search" name="s" aria-label="Search apps and games" placeholder="Search apps &amp; games…" value="{{ request('s', request('q', '')) }}">
                    <button type="submit">Search</button>
                </form>
                <div class="flex flex-wrap items-center gap-2 text-[11.5px]">
                    <span class="text-[#6E6E73] dark:text-[#8A8F98] font-medium mr-1">Popular:</span>
                    <a href="{{ route('category', 'media-design') }}" class="px-2.5 py-1 rounded-full bg-black/5 dark:bg-white/[0.06] text-[#1D1D1F] dark:text-white/90 hover:text-[#0071E3] transition-colors">Media &amp; Design</a>
                    <a href="{{ route('category', 'system-utilities') }}" class="px-2.5 py-1 rounded-full bg-black/5 dark:bg-white/[0.06] text-[#1D1D1F] dark:text-white/90 hover:text-[#0071E3] transition-colors">System Utilities</a>
                    <a href="{{ route('category', 'games') }}" class="px-2.5 py-1 rounded-full bg-black/5 dark:bg-white/[0.06] text-[#1D1D1F] dark:text-white/90 hover:text-[#0071E3] transition-colors">Games</a>
                    <a href="{{ route('popular') }}" class="px-2.5 py-1 rounded-full bg-black/5 dark:bg-white/[0.06] text-[#1D1D1F] dark:text-white/90 hover:text-[#0071E3] transition-colors">Editor's Choice</a>
                </div>
            </div>
            <div class="hero-split-window">
                <div class="hero-split-winbar">
                    <div class="flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#FF5F57]"></span>
                        <span class="w-2.5 h-2.5 rounded-full bg-[#FEBC2E]"></span>
                        <span class="w-2.5 h-2.5 rounded-full bg-[#28C840]"></span>
                        <span class="ml-2">Most Downloaded</span>
                    </div>
                    <a href="{{ route('popular') }}" class="text-[#0071E3] hover:underline">See all &rsaquo;</a>
                </div>
                <div>
                    @foreach(($mostDownloaded ?? $popularWeek)->take(4) as $dropApp)
                        <a href="{{ route('app', $dropApp->slug) }}" class="hero-split-row">
                            <img src="{{ $dropApp->icon_url }}" alt="{{ $dropApp->name }}" class="w-8 h-8 rounded-lg object-cover shrink-0 bg-black/5 dark:bg-white/10" loading="lazy">
                            <div class="min-w-0 flex-1">
                                <div class="text-[13px] font-bold text-[#1D1D1F] dark:text-white truncate">{{ $dropApp->name }}</div>
                                <div class="text-[11px] text-[#6E6E73] dark:text-[#8A8F98] truncate">{{ $dropApp->category?->name ?? 'Utilities' }}@if($dropApp->version) · v{{ $dropApp->version }}@endif</div>
                            </div>
                            <span class="text-[10.5px] font-mono font-semibold text-[#0071E3] shrink-0">↓ {{ $dropApp->formatted_downloads }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>

        <!-- Top Banners: Popular This Week (Exact Haxmac Style) -->
        @if(!empty($heroBanners) && $heroBanners->isNotEmpty())
        <section class="featured-cards mb-10" aria-label="Popular this week banners">
            @foreach($heroBanners as $bannerApp)
                <x-haxmac-hero-banner :app="$bannerApp" :index="$loop->index" />
            @endforeach
        </section>
        @endif

        <!-- Section 1: New & Updated (Unified Container 3x2 Grid) -->
        @if(!empty($newAndUpdated) && $newAndUpdated->isNotEmpty())
        <section class="mb-10" aria-label="New & Updated applications">
            <div class="flex items-center justify-between mb-3.5 px-1">
                <h2 class="text-[19px] font-bold text-[#1D1D1F] dark:text-white tracking-tight">
                    New &amp; Updated
                </h2>
                <a href="{{ route('new') }}" class="text-[13px] font-semibold text-[#0071E3] dark:text-sky-400 hover:text-[#0077ED] dark:hover:text-sky-300 transition-colors flex items-center gap-1">
                    <span>See all</span>
                    <span class="text-xs">&rsaquo;</span>
                </a>
            </div>

            <!-- Unified Box Container with 3-column Grid (Haxmac System) -->
            <div class="haxmac-box-container">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-x-6 gap-y-3.5 sm:gap-y-4">
                    @foreach($newAndUpdated as $app)
                        <x-haxmac-app-row :app="$app" />
                    @endforeach
                </div>
            </div>
        </section>
        @endif

        <!-- Section 2: Popular this week (Ranking 1..6) -->
        @if(!empty($popularWeek) && $popularWeek->isNotEmpty())
        <section class="mb-10" aria-label="Popular this week leaderboard">
            <div class="flex items-center justify-between mb-3.5 px-1">
                <h2 class="text-[19px] font-bold text-[#1D1D1F] dark:text-white tracking-tight">
                    Popular this week
                </h2>
                <a href="{{ route('popular') }}" class="text-[13px] font-semibold text-[#0071E3] dark:text-sky-400 hover:text-[#0077ED] dark:hover:text-sky-300 transition-colors flex items-center gap-1">
                    <span>See all</span>
                    <span class="text-xs">&rsaquo;</span>
                </a>
            </div>

            <!-- Unified Box Container with 3-column Grid & Numbers 1..6 (Haxmac System) -->
            <div class="haxmac-box-container">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-x-6 gap-y-3.5 sm:gap-y-4">
                    @foreach($popularWeek as $app)
                        <x-haxmac-rank-row :app="$app" :rank="$loop->iteration" />
                    @endforeach
                </div>
            </div>
        </section>
        @endif

        <!-- Catalog Exploration (Newly Added Applications & Pagination) -->
        <div class="space-y-4 mb-8 pt-2 border-t border-[#E5E7EB] dark:border-[#1e222d]">
            <div class="flex items-center justify-between mb-1 pt-4">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-[3px] bg-primary inline-block"></span>
                    <h2 class="font-heading text-xs font-bold text-[#1C1814] dark:text-white tracking-wider uppercase">Catalog Releases</h2>
                </div>
                <div class="flex items-center gap-3">
                    <span class="text-[11px] text-[#7E776F] dark:text-[#8C847A] font-medium hidden sm:inline-block">
                        Complete verified catalog
                    </span>
                    <a href="{{ route('new') }}" class="text-[11px] font-semibold text-[#7E776F] dark:text-[#8C847A] hover:text-primary transition-colors flex items-center gap-1">
                        <span>View All</span>
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                        </svg>
                    </a>
                </div>
            </div>

            <div class="haxmac-box-container">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-x-6 gap-y-3.5 sm:gap-y-4">
                    @foreach($applications as $app)
                        <x-haxmac-app-row :app="$app" />
                    @endforeach
                </div>
            </div>

            <!-- Numbered Pagination for Newly Added Releases -->
            <x-pagination :paginator="$applications" />
        </div>

        <!-- Recently Updated Section (Debajo de Latest Releases) -->
        @if(!empty($recentlyUpdated) && $recentlyUpdated->isNotEmpty())
        <div class="space-y-4 pt-2">
            <div class="flex items-center justify-between mb-1">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-[3px] bg-[#30D158] inline-block shadow-sm shadow-[#30D158]/50"></span>
                    <h2 class="font-heading text-xs font-bold text-[#1C1814] dark:text-white tracking-wider uppercase">Recently Updated</h2>
                </div>
                <div class="flex items-center gap-3">
                    <span class="text-[11px] text-[#7E776F] dark:text-[#8C847A] font-medium hidden sm:inline-block">
                        Latest versions &amp; patches
                    </span>
                    <a href="{{ route('updated') }}" class="text-[11px] font-semibold text-[#7E776F] dark:text-[#8C847A] hover:text-[#30D158] transition-colors flex items-center gap-1">
                        <span>View All Updated</span>
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                        </svg>
                    </a>
                </div>
            </div>

            <div class="haxmac-box-container">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-x-6 gap-y-3.5 sm:gap-y-4">
                    @foreach($recentlyUpdated as $app)
                        <x-haxmac-app-row :app="$app" />
                    @endforeach
                </div>
            </div>
        </div>
        @endif
    </div>
</x-app-layout>
