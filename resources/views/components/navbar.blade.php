<header class="header-wrapper"
        role="banner"
        x-data="{
            mobileOpen: false,
            searchOpen: false,
            updatesOpen: false,
            scrolledDown: false,
            lastScrollY: 0,
            handleScroll() {
                const currentScrollY = window.pageYOffset || document.documentElement.scrollTop;

                // Si el menú móvil, buscador o campanita están abiertos, no ocultar
                if (this.mobileOpen || this.searchOpen || this.updatesOpen) {
                    this.scrolledDown = false;
                    return;
                }

                // Cerca del tope de la página, mantener siempre visible
                if (currentScrollY < 60) {
                    this.scrolledDown = false;
                    this.lastScrollY = currentScrollY;
                    return;
                }

                // Scroll hacia abajo: ocultar suavemente (umbral de 6px para estabilidad)
                if (currentScrollY > this.lastScrollY + 6) {
                    this.scrolledDown = true;
                }
                // Scroll hacia arriba: reaparecer inmediatamente
                else if (currentScrollY < this.lastScrollY - 6) {
                    this.scrolledDown = false;
                }

                this.lastScrollY = Math.max(0, currentScrollY);
            }
        }"
        x-init="lastScrollY = window.pageYOffset || 0"
        @scroll.window.passive="handleScroll()"
        :class="{ 'header-hidden': scrolledDown }">
    <div class="header-bar">
        <!-- Left Section: Traffic Lights & Branding -->
        <div class="flex items-center gap-3.5 sm:gap-4 shrink-0">
            <!-- macOS Window Controls (Traffic Lights) -->
            <span class="traffic-lights flex items-center gap-[6px] select-none pl-1" aria-hidden="true">
                <span class="tl-red w-[11px] h-[11px] rounded-full bg-[#FF5F57] inline-block shadow-sm"></span>
                <span class="tl-yellow w-[11px] h-[11px] rounded-full bg-[#FEBC2E] inline-block shadow-sm"></span>
                <span class="tl-green w-[11px] h-[11px] rounded-full bg-[#28C840] inline-block shadow-sm"></span>
            </span>

            <!-- Site Branding: Finder Icon + Logo -->
            <div class="site-branding flex items-center">
                @php
                    $navLogoSize = (int) setting('logo_size', 22);
                    $navIconSize = max(20, $navLogoSize + 6);
                @endphp
                <a class="custom-logo-link logo-dual flex items-center gap-2 text-inherit font-bold tracking-tight hover:opacity-90 transition-opacity"
                   href="{{ route('home') }}"
                   rel="home">
                    @if(setting('logo_type') === 'image' && setting('logo_image'))
                        <img src="{{ setting('logo_image') }}" alt="{{ setting('site_name', 'HackMac') }}{{ setting('site_name_highlight', '.cc') }}" style="height: {{ $navLogoSize + 8 }}px;" class="max-h-[46px] max-w-[200px] object-contain flex-shrink-0">
                    @else
                        <div style="width: {{ $navIconSize }}px; height: {{ $navIconSize }}px;" class="flex-shrink-0 flex items-center justify-center">
                            <x-logo-icon :icon="setting('logo_icon', 'finder')" class="w-full h-full" />
                        </div>

                        <span style="font-size: {{ $navLogoSize }}px; line-height: 1;" class="font-extrabold tracking-[-0.03em] font-sans inline-flex items-center">
                            {{ setting('site_name', 'HackMac') }}<span class="text-primary font-black">{{ setting('site_name_highlight', '.cc') }}</span>
                        </span>
                    @endif
                </a>
            </div>
        </div>

        <!-- Center Navigation Menu (HaxMac Pill Style) -->
        <nav class="main-nav hidden lg:flex items-center gap-1 xl:gap-1.5" aria-label="Top menu">
            <!-- Top Downloads -->
            <a href="{{ route('popular') }}"
               class="nav-link-pill {{ request()->routeIs('popular') ? 'active' : '' }}">
                <svg class="w-4 h-4 text-orange-500 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M12 3q1 4 4 6.5t3 5.5a1 1 0 0 1-14 0 5 5 0 0 1 1-3 1 1 0 0 0 5 0c0-2-1.5-3-1.5-5q0-2 2.5-4"/>
                </svg>
                <span>Top Downloads</span>
            </a>

            <!-- Application Dropdown -->
            <div class="relative group" x-data="{ open: false }" @mouseleave="open = false">
                <button type="button"
                        @mouseenter="open = true"
                        @click.prevent="open = !open"
                        class="nav-link-pill {{ request()->routeIs('categories') || request()->routeIs('category') ? 'active' : '' }}"
                        aria-expanded="false"
                        :aria-expanded="open">
                    <svg class="w-4 h-4 text-sky-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z" />
                    </svg>
                    <span>Application</span>
                    <svg class="w-3 h-3 opacity-60 transition-transform" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>

                <!-- Sub Menu -->
                <div class="sub-menu absolute left-0 top-[calc(100%+8px)] w-64 bg-[#14151a]/95 backdrop-blur-2xl border border-white/10 dark:border-white/10 rounded-2xl shadow-2xl p-1.5 z-50 space-y-0.5"
                     x-show="open" x-cloak
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 translate-y-1"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     x-transition:leave="transition ease-in duration-100"
                     x-transition:leave-start="opacity-100 translate-y-0"
                     x-transition:leave-end="opacity-0 translate-y-1">

                    <a href="{{ route('category', 'developer-tools') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-[13.5px] font-medium hover:bg-white/[0.08] text-white/90 hover:text-white transition-colors">
                        <div class="w-6 h-6 rounded-md bg-[#0071E3]/20 flex items-center justify-center text-[#38bdf8] shrink-0">
                            <x-category-icon icon="code" class="w-3.5 h-3.5" />
                        </div>
                        <span class="flex-1 truncate">Developer Tools</span>
                    </a>

                    <a href="{{ route('category', 'media-design') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-[13.5px] font-medium hover:bg-white/[0.08] text-white/90 hover:text-white transition-colors">
                        <div class="w-6 h-6 rounded-md bg-pink-500/20 flex items-center justify-center text-pink-400 shrink-0">
                            <x-category-icon icon="palette" class="w-3.5 h-3.5" />
                        </div>
                        <span class="flex-1 truncate">Media &amp; Design</span>
                    </a>

                    <a href="{{ route('category', 'lifestyle-everyday') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-[13.5px] font-medium hover:bg-white/[0.08] text-white/90 hover:text-white transition-colors">
                        <div class="w-6 h-6 rounded-md bg-emerald-500/20 flex items-center justify-center text-emerald-400 shrink-0">
                            <x-category-icon icon="app" class="w-3.5 h-3.5" />
                        </div>
                        <span class="flex-1 truncate">Lifestyle &amp; Everyday</span>
                    </a>

                    <a href="{{ route('category', 'mobile-tools') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-[13.5px] font-medium hover:bg-white/[0.08] text-white/90 hover:text-white transition-colors">
                        <div class="w-6 h-6 rounded-md bg-cyan-500/20 flex items-center justify-center text-cyan-400 shrink-0">
                            <x-category-icon icon="globe" class="w-3.5 h-3.5" />
                        </div>
                        <span class="flex-1 truncate">Mobile Tools</span>
                    </a>

                    <a href="{{ route('category', 'productivity-business') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-[13.5px] font-medium hover:bg-white/[0.08] text-white/90 hover:text-white transition-colors">
                        <div class="w-6 h-6 rounded-md bg-violet-500/20 flex items-center justify-center text-violet-400 shrink-0">
                            <x-category-icon icon="briefcase" class="w-3.5 h-3.5" />
                        </div>
                        <span class="flex-1 truncate">Productivity &amp; Business</span>
                    </a>

                    <a href="{{ route('category', 'system-utilities') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-[13.5px] font-medium hover:bg-white/[0.08] text-white/90 hover:text-white transition-colors">
                        <div class="w-6 h-6 rounded-md bg-amber-500/20 flex items-center justify-center text-amber-400 shrink-0">
                            <x-category-icon icon="wrench" class="w-3.5 h-3.5" />
                        </div>
                        <span class="flex-1 truncate">System Utilities</span>
                    </a>

                    <div class="border-t border-white/10 my-1"></div>
                    <a href="{{ route('categories') }}" class="flex items-center justify-between px-3 py-2 rounded-xl text-[13px] text-sky-400 font-semibold hover:bg-white/[0.08] transition-colors">
                        <span>All Applications</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/></svg>
                    </a>
                </div>
            </div>

            <!-- Adobe Collection Dropdown -->
            <div class="relative group" x-data="{ open: false }" @mouseleave="open = false">
                <button type="button"
                        @mouseenter="open = true"
                        @click.prevent="open = !open"
                        class="nav-link-pill"
                        aria-expanded="false"
                        :aria-expanded="open">
                    <svg class="w-4 h-4 text-[#FA0F00] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m16.5 10.5 4.5 2.25-9 4.5-9-4.5 4.5-2.25m9 4.5 4.5 2.25-9 4.5-9-4.5 4.5-2.25m9-9 4.5 2.25-9 4.5-9-4.5 4.5-2.25" />
                    </svg>
                    <span>Adobe Collection</span>
                    <svg class="w-3 h-3 opacity-60 transition-transform" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>

                <!-- Sub Menu -->
                <div class="sub-menu absolute left-0 top-[calc(100%+8px)] w-64 bg-[#14151a]/95 backdrop-blur-2xl border border-white/10 rounded-2xl shadow-2xl p-1.5 z-50 space-y-0.5"
                     x-show="open" x-cloak
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 translate-y-1"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     x-transition:leave="transition ease-in duration-100"
                     x-transition:leave-start="opacity-100 translate-y-0"
                     x-transition:leave-end="opacity-0 translate-y-1">

                    <a href="{{ route('search', ['q' => 'Photoshop']) }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-[13.5px] font-medium hover:bg-white/[0.08] text-white/90 hover:text-white transition-colors">
                        <div class="w-6 h-6 rounded-md bg-[#001E36] text-[#31A8FF] text-[10.5px] font-black flex items-center justify-center border border-[#31A8FF]/30 shadow-sm shrink-0">Ps</div>
                        <div class="flex-1 min-w-0">
                            <span class="block leading-tight font-medium truncate">Adobe Photoshop</span>
                            <span class="block text-[10px] text-[#8C847A] truncate">Photo &amp; Design</span>
                        </div>
                    </a>

                    <a href="{{ route('search', ['q' => 'Lightroom']) }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-[13.5px] font-medium hover:bg-white/[0.08] text-white/90 hover:text-white transition-colors">
                        <div class="w-6 h-6 rounded-md bg-[#001E36] text-[#31A8FF] text-[10.5px] font-black flex items-center justify-center border border-[#31A8FF]/30 shadow-sm shrink-0">Lr</div>
                        <div class="flex-1 min-w-0">
                            <span class="block leading-tight font-medium truncate">Adobe Lightroom</span>
                            <span class="block text-[10px] text-[#8C847A] truncate">Raw Photography</span>
                        </div>
                    </a>

                    <a href="{{ route('search', ['q' => 'Premiere']) }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-[13.5px] font-medium hover:bg-white/[0.08] text-white/90 hover:text-white transition-colors">
                        <div class="w-6 h-6 rounded-md bg-[#00005B] text-[#9999FF] text-[10.5px] font-black flex items-center justify-center border border-[#9999FF]/30 shadow-sm shrink-0">Pr</div>
                        <div class="flex-1 min-w-0">
                            <span class="block leading-tight font-medium truncate">Adobe Premiere Pro</span>
                            <span class="block text-[10px] text-[#8C847A] truncate">Video Editing</span>
                        </div>
                    </a>

                    <a href="{{ route('search', ['q' => 'Illustrator']) }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-[13.5px] font-medium hover:bg-white/[0.08] text-white/90 hover:text-white transition-colors">
                        <div class="w-6 h-6 rounded-md bg-[#330000] text-[#FF9A00] text-[10.5px] font-black flex items-center justify-center border border-[#FF9A00]/30 shadow-sm shrink-0">Ai</div>
                        <div class="flex-1 min-w-0">
                            <span class="block leading-tight font-medium truncate">Adobe Illustrator</span>
                            <span class="block text-[10px] text-[#8C847A] truncate">Vector Graphics</span>
                        </div>
                    </a>

                    <div class="border-t border-white/10 my-1"></div>
                    <a href="{{ route('search', ['q' => 'Adobe']) }}" class="flex items-center justify-between px-3 py-2 rounded-xl text-[13px] text-[#FA0F00] font-semibold hover:bg-white/[0.08] transition-colors">
                        <span>All Adobe Suite</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/></svg>
                    </a>
                </div>
            </div>

            <!-- Games Dropdown -->
            <div class="relative group" x-data="{ open: false }" @mouseleave="open = false">
                <button type="button"
                        @mouseenter="open = true"
                        @click.prevent="open = !open"
                        class="nav-link-pill {{ request()->is('category/games') ? 'active' : '' }}"
                        aria-expanded="false"
                        :aria-expanded="open">
                    <svg class="w-4 h-4 text-emerald-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <rect x="2" y="6" width="20" height="12" rx="6" />
                        <path stroke-linecap="round" d="M6 12h4m-2-2v4m8-2h.01m2.99-2h.01" stroke-width="2.5" />
                    </svg>
                    <span>Games</span>
                    <svg class="w-3 h-3 opacity-60 transition-transform" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>

                <!-- Sub Menu -->
                <div class="sub-menu absolute left-0 top-[calc(100%+8px)] w-64 bg-[#14151a]/95 backdrop-blur-2xl border border-white/10 rounded-2xl shadow-2xl p-1.5 z-50 space-y-0.5"
                     x-show="open" x-cloak
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 translate-y-1"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     x-transition:leave="transition ease-in duration-100"
                     x-transition:leave-start="opacity-100 translate-y-0"
                     x-transition:leave-end="opacity-0 translate-y-1">

                    <a href="{{ route('search', ['q' => 'Apple Arcade']) }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-[13.5px] font-medium hover:bg-white/[0.08] text-white/90 hover:text-white transition-colors">
                        <div class="w-6 h-6 rounded-md bg-rose-500/20 text-rose-400 border border-rose-500/30 flex items-center justify-center shrink-0">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 18.75h-9m9 0a3 3 0 0 1 3 3h-15a3 3 0 0 1 3-3m9 0v-3.375c0-.621-.504-1.125-1.125-1.125h-.871M7.5 18.75v-3.375c0-.621.504-1.125 1.125-1.125h.872m5.003 0H9.497m5.003 0a6.75 6.75 0 0 0-5.003 0" />
                            </svg>
                        </div>
                        <div class="flex-1 min-w-0">
                            <span class="block leading-tight font-medium truncate">Apple Arcade</span>
                            <span class="block text-[10px] text-[#8C847A] truncate">Curated Mac Games</span>
                        </div>
                    </a>

                    <a href="{{ route('search', ['q' => 'Assassin']) }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-[13.5px] font-medium hover:bg-white/[0.08] text-white/90 hover:text-white transition-colors">
                        <div class="w-6 h-6 rounded-md bg-amber-500/20 text-amber-400 border border-amber-500/30 flex items-center justify-center shrink-0">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z" />
                            </svg>
                        </div>
                        <div class="flex-1 min-w-0">
                            <span class="block leading-tight font-medium truncate">Assassin’s Creed</span>
                            <span class="block text-[10px] text-[#8C847A] truncate">Action &amp; Stealth</span>
                        </div>
                    </a>

                    <a href="{{ route('search', ['q' => 'GTA']) }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-[13.5px] font-medium hover:bg-white/[0.08] text-white/90 hover:text-white transition-colors">
                        <div class="w-6 h-6 rounded-md bg-violet-500/20 text-violet-400 border border-violet-500/30 flex items-center justify-center shrink-0">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 0 1 1.04 0l2.125 5.111a.563.563 0 0 0 .475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 0 0-.182.557l1.285 5.385a.562.562 0 0 1-.84.61l-4.725-2.885a.562.562 0 0 0-.586 0L6.982 20.54a.562.562 0 0 1-.84-.61l1.285-5.386a.562.562 0 0 0-.182-.557l-4.204-3.602a.562.562 0 0 1 .321-.988l5.518-.442a.563.563 0 0 0 .475-.345L11.48 3.5Z" />
                            </svg>
                        </div>
                        <div class="flex-1 min-w-0">
                            <span class="block leading-tight font-medium truncate">GTA Series</span>
                            <span class="block text-[10px] text-[#8C847A] truncate">Open World Action</span>
                        </div>
                    </a>

                    <div class="border-t border-white/10 my-1"></div>
                    <a href="{{ route('category', 'games') }}" class="flex items-center justify-between px-3 py-2 rounded-xl text-[13px] text-emerald-400 font-semibold hover:bg-white/[0.08] transition-colors">
                        <span>All Mac Games</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/></svg>
                    </a>
                </div>
            </div>
        </nav>

        <!-- Right Controls: Search, Theme Toggle, Admin & Mobile Toggle -->
        <div class="header-actions flex items-center gap-1 sm:gap-1.5 shrink-0">
            <!-- Search Button -->
            <button type="button"
                    class="icon-pill-btn"
                    @click="searchOpen = !searchOpen"
                    aria-label="Search"
                    title="Search apps & games">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-[17px] h-[17px]" aria-hidden="true">
                    <circle cx="11" cy="11" r="7"></circle>
                    <path d="m21 21-4.3-4.3"></path>
                </svg>
            </button>

            <!-- Recent Updates Bell Dropdown -->
            @php
                $navRecentUpdates = \Illuminate\Support\Facades\Cache::remember('navbar_recent_updates', 300, function () {
                    return \App\Models\Application::published()
                        ->with('category:id,name,slug')
                        ->select(['id', 'category_id', 'name', 'slug', 'version', 'icon', 'updated_at'])
                        ->latest('updated_at')
                        ->take(6)
                        ->get();
                });
                $latestUpdateTs = $navRecentUpdates->first()?->updated_at?->timestamp ?? 0;
                $recentTimestamps = $navRecentUpdates->map(fn ($app) => $app->updated_at?->timestamp ?? 0)->values()->all();
            @endphp
            <div class="relative"
                 x-data="{
                     unreadCount: 0,
                     latestTs: {{ $latestUpdateTs }},
                     timestamps: {{ json_encode($recentTimestamps) }},
                     init() {
                         const seen = parseInt(localStorage.getItem('hackmac_updates_seen_at') || '0', 10);
                         this.unreadCount = this.timestamps.filter(ts => ts > seen).length;
                     },
                     toggleUpdates() {
                         updatesOpen = !updatesOpen;
                         if (updatesOpen) {
                             searchOpen = false;
                             mobileOpen = false;
                             this.unreadCount = 0;
                             if (this.latestTs > 0) {
                                 localStorage.setItem('hackmac_updates_seen_at', String(this.latestTs));
                             }
                         }
                     }
                 }"
                 @click.outside="updatesOpen = false"
                 @keydown.escape.window="updatesOpen = false">
                <button type="button"
                        class="icon-pill-btn relative"
                        @click="toggleUpdates()"
                        aria-label="Recent Updates"
                        :aria-expanded="updatesOpen"
                        title="Recent updates">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-[17px] h-[17px]" aria-hidden="true">
                        <path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/>
                        <path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>
                    </svg>
                    <span x-show="unreadCount > 0" x-cloak
                          x-text="unreadCount > 9 ? '9+' : unreadCount"
                          class="absolute -top-1 -right-1 min-w-[17px] h-[17px] px-1 rounded-full bg-sky-500 text-white text-[10px] font-bold leading-none flex items-center justify-center ring-2 ring-white dark:ring-[#14151a] shadow-sm">
                    </span>
                </button>

                <!-- Updates Dropdown Panel -->
                <div x-show="updatesOpen" x-cloak
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 translate-y-1.5 scale-95"
                     x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                     x-transition:leave="transition ease-in duration-100"
                     x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                     x-transition:leave-end="opacity-0 translate-y-1.5 scale-95"
                     class="absolute right-0 top-[calc(100%+10px)] w-[310px] sm:w-[350px] bg-white/95 dark:bg-[#14151a]/95 backdrop-blur-2xl border border-black/10 dark:border-white/10 rounded-2xl shadow-2xl overflow-hidden z-50">

                    <div class="flex items-center justify-between px-4 py-3 border-b border-black/[0.07] dark:border-white/[0.08]">
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-sky-500"></span>
                            <span class="text-[13px] font-bold text-[#1D1D1F] dark:text-white tracking-tight">Recent Updates</span>
                        </div>
                        <span class="text-[11px] font-medium text-[#6E6E73] dark:text-[#8A8F98]">Latest releases</span>
                    </div>

                    <div class="max-h-[340px] overflow-y-auto divide-y divide-black/[0.05] dark:divide-white/[0.06]">
                        @forelse($navRecentUpdates as $recentApp)
                            <a href="{{ route('app', $recentApp->slug) }}"
                               @click="updatesOpen = false"
                               class="flex items-center gap-3 px-4 py-2.5 hover:bg-black/[0.04] dark:hover:bg-white/[0.06] transition-colors group">
                                <div class="w-9 h-9 rounded-[10px] bg-[#F5F5F7] dark:bg-[#1c1e26] border border-black/10 dark:border-white/10 p-0.5 shrink-0 overflow-hidden flex items-center justify-center">
                                    <img src="{{ $recentApp->icon_url }}" alt="{{ $recentApp->name }}" class="w-full h-full object-cover rounded-[8px]" loading="lazy"
                                         onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                    <div class="w-full h-full bg-black/5 dark:bg-white/10 rounded-[8px] items-center justify-center text-[#1D1D1F] dark:text-white font-bold text-xs" style="display: none;">
                                        {{ strtoupper(substr($recentApp->name, 0, 1)) }}
                                    </div>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center justify-between gap-2">
                                        <p class="text-[13px] font-semibold text-[#1D1D1F] dark:text-white group-hover:text-[#0071E3] dark:group-hover:text-sky-400 transition-colors truncate">
                                            {{ $recentApp->name }}
                                        </p>
                                        @if($recentApp->version)
                                            <span class="text-[10px] font-mono font-semibold text-[#0071E3] dark:text-sky-400 bg-[#0071E3]/10 dark:bg-sky-400/10 px-1.5 py-0.5 rounded shrink-0">
                                                v{{ $recentApp->version }}
                                            </span>
                                        @endif
                                    </div>
                                    <p class="text-[11px] text-[#6E6E73] dark:text-[#8A8F98] truncate mt-0.5">
                                        {{ $recentApp->category?->name ?? 'macOS App' }} · {{ $recentApp->updated_at->diffForHumans() }}
                                    </p>
                                </div>
                            </a>
                        @empty
                            <div class="px-4 py-6 text-center text-xs text-[#6E6E73] dark:text-[#8A8F98]">
                                No recent updates yet.
                            </div>
                        @endforelse
                    </div>

                    <a href="{{ route('new') }}"
                       @click="updatesOpen = false"
                       class="flex items-center justify-center gap-1.5 px-4 py-2.5 text-[12px] font-semibold text-[#0071E3] dark:text-sky-400 bg-black/[0.02] dark:bg-white/[0.03] hover:bg-black/[0.05] dark:hover:bg-white/[0.07] border-t border-black/[0.07] dark:border-white/[0.08] transition-colors">
                        <span>View all recent updates</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/>
                        </svg>
                    </a>
                </div>
            </div>

            <!-- Theme Toggle Button -->
            <button type="button"
                    onclick="toggleTheme()"
                    class="icon-pill-btn"
                    aria-label="Toggle dark/light mode"
                    title="Toggle Light / Dark mode">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-[17px] h-[17px] dark:hidden block" aria-hidden="true">
                    <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
                </svg>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-[17px] h-[17px] hidden dark:block" aria-hidden="true">
                    <circle cx="12" cy="12" r="5"></circle>
                    <path d="M12 1v2m0 18v2M4.22 4.22l1.42 1.42m12.72 12.72 1.42 1.42M1 12h2m18 0h2M4.22 19.78l1.42-1.42M18.36 5.64l1.42-1.42"></path>
                </svg>
            </button>

            @auth
                <!-- Admin Profile Indicator -->
                <a href="{{ route('admin.dashboard') }}"
                   class="hidden md:inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/10 hover:bg-white/15 text-white text-xs font-semibold transition-colors border border-white/10"
                   title="Admin Panel">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                    <span class="text-[11px]">{{ auth()->user()->name }}</span>
                </a>
            @endauth

            <!-- Mobile Menu Toggle Button (wrapped so lg:hidden beats .icon-pill-btn specificity) -->
            <div class="lg:hidden">
                <button type="button"
                        class="icon-pill-btn"
                        @click="mobileOpen = !mobileOpen"
                        aria-label="Menu"
                        aria-expanded="false"
                        :aria-expanded="mobileOpen">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-5 h-5" aria-hidden="true">
                        <path d="M3 6h18M3 12h18M3 18h18"></path>
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Quick Live Search Dropdown Drawer (Floating under header) -->
    <div x-show="searchOpen" x-cloak
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0 -translate-y-2 scale-98"
         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
         x-transition:leave="transition ease-in duration-100"
         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
         x-transition:leave-end="opacity-0 -translate-y-2 scale-98"
         x-data="{
            query: '',
            results: [],
            loading: false,
            timeout: null,
            search() {
                clearTimeout(this.timeout);
                if (this.query.length < 2) {
                    this.results = [];
                    this.loading = false;
                    return;
                }
                this.loading = true;
                this.timeout = setTimeout(async () => {
                    try {
                        const res = await fetch('{{ route('api.search.live') }}?q=' + encodeURIComponent(this.query));
                        if (res.ok) {
                            this.results = await res.json();
                        }
                    } catch(e) {
                        console.error(e);
                    } finally {
                        this.loading = false;
                    }
                }, 250);
            }
         }"
         class="pointer-events-auto max-w-[700px] mx-auto mt-2.5 p-3.5 bg-[#14151a]/95 backdrop-blur-2xl border border-white/10 rounded-2xl shadow-2xl relative z-50">
        <form action="{{ route('search') }}" method="GET" class="relative">
            <input type="text" name="q" x-model="query" @input="search()"
                    placeholder="Search apps, games and utilities in real time..."
                    class="w-full bg-[#1b1d24] border border-white/10 rounded-xl px-10 py-2.5 text-xs sm:text-sm text-white placeholder-slate-400 focus:outline-none focus:border-sky-400">
            <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
            <div x-show="loading" class="absolute right-3 top-1/2 -translate-y-1/2">
                <svg class="animate-spin w-4 h-4 text-sky-400" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
            </div>
        </form>

        <!-- Real-Time Autocomplete Results Dropdown -->
        <div x-show="results.length > 0" x-cloak
             class="mt-2 pt-2 border-t border-white/10 max-h-80 overflow-y-auto space-y-1">
            <template x-for="item in results" :key="item.id">
                <a :href="item.url" class="flex items-center gap-3 p-2 rounded-xl hover:bg-white/[0.08] transition-colors group">
                    <div class="w-9 h-9 rounded-lg bg-[#121318] border border-white/10 p-0.5 flex-shrink-0 overflow-hidden">
                        <img :src="item.icon_url" :alt="item.name" class="w-full h-full object-cover rounded-md">
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-xs font-bold text-white group-hover:text-sky-400 transition-colors truncate" x-text="item.name"></p>
                        <p class="text-[10px] text-[#8A8F98]" x-text="item.category + ' • v' + item.version + ' • ' + item.size"></p>
                    </div>
                    <span class="text-[10px] text-sky-400 font-semibold flex items-center gap-0.5">
                        <span x-text="item.downloads"></span>
                    </span>
                </a>
            </template>
        </div>
    </div>

    <!-- Mobile Navigation Drawer (Floating below header) -->
    <div x-show="mobileOpen" x-cloak
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 -translate-y-3"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 -translate-y-3"
         class="lg:hidden pointer-events-auto max-w-[1280px] mx-auto mt-2 bg-[#14151a]/95 backdrop-blur-2xl border border-white/10 rounded-[22px] shadow-2xl p-4 relative z-50">
        
        <div class="space-y-1.5">
            <a href="{{ route('popular') }}" class="flex items-center justify-between p-2.5 rounded-xl hover:bg-white/[0.06] transition-colors group">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-8 h-8 rounded-lg bg-orange-500/20 text-orange-400 border border-orange-500/30 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                            <path d="M12 3q1 4 4 6.5t3 5.5a1 1 0 0 1-14 0 5 5 0 0 1 1-3 1 1 0 0 0 5 0c0-2-1.5-3-1.5-5q0-2 2.5-4"/>
                        </svg>
                    </div>
                    <div class="truncate">
                        <span class="block font-semibold text-xs leading-tight text-white group-hover:text-sky-400 transition-colors">Top Downloads</span>
                        <span class="block text-[10px] text-[#8A8F98]">Trending &amp; Popular</span>
                    </div>
                </div>
                <svg class="w-4 h-4 text-[#8A8F98] group-hover:text-white transition-colors shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
            </a>

            <a href="{{ route('categories') }}" class="flex items-center justify-between p-2.5 rounded-xl hover:bg-white/[0.06] transition-colors group">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-8 h-8 rounded-lg bg-sky-500/20 text-sky-400 border border-sky-500/30 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z" />
                        </svg>
                    </div>
                    <div class="truncate">
                        <span class="block font-semibold text-xs leading-tight text-white group-hover:text-sky-400 transition-colors">Applications</span>
                        <span class="block text-[10px] text-[#8A8F98]">Categories &amp; Tools</span>
                    </div>
                </div>
                <svg class="w-4 h-4 text-[#8A8F98] group-hover:text-white transition-colors shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
            </a>

            <a href="{{ route('search', ['q' => 'Adobe']) }}" class="flex items-center justify-between p-2.5 rounded-xl hover:bg-white/[0.06] transition-colors group">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-8 h-8 rounded-lg bg-red-500/20 text-[#FA0F00] border border-red-500/30 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m16.5 10.5 4.5 2.25-9 4.5-9-4.5 4.5-2.25m9 4.5 4.5 2.25-9 4.5-9-4.5 4.5-2.25m9-9 4.5 2.25-9 4.5-9-4.5 4.5-2.25" />
                        </svg>
                    </div>
                    <div class="truncate">
                        <span class="block font-semibold text-xs leading-tight text-white group-hover:text-sky-400 transition-colors">Adobe Collection</span>
                        <span class="block text-[10px] text-[#8A8F98]">Photoshop, Illustrator, Premiere</span>
                    </div>
                </div>
                <svg class="w-4 h-4 text-[#8A8F98] group-hover:text-white transition-colors shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
            </a>

            <a href="{{ route('category', 'games') }}" class="flex items-center justify-between p-2.5 rounded-xl hover:bg-white/[0.06] transition-colors group">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-8 h-8 rounded-lg bg-emerald-500/20 text-emerald-400 border border-emerald-500/30 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <rect x="2" y="6" width="20" height="12" rx="6" />
                            <path stroke-linecap="round" d="M6 12h4m-2-2v4m8-2h.01m2.99-2h.01" stroke-width="2.5" />
                        </svg>
                    </div>
                    <div class="truncate">
                        <span class="block font-semibold text-xs leading-tight text-white group-hover:text-sky-400 transition-colors">Games</span>
                        <span class="block text-[10px] text-[#8A8F98]">Arcade, Assassin's Creed &amp; GTA</span>
                    </div>
                </div>
                <svg class="w-4 h-4 text-[#8A8F98] group-hover:text-white transition-colors shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
            </a>

            @auth
                <div class="border-t border-white/10 my-1"></div>
                <a href="{{ route('admin.dashboard') }}" class="flex items-center justify-between p-2.5 rounded-xl bg-sky-500/15 text-sky-400 border border-sky-500/25">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-lg bg-sky-500 text-white flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        </div>
                        <span class="font-bold text-xs">Admin Panel</span>
                    </div>
                    <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-sky-500/20 text-sky-300 border border-sky-400/30">PRO</span>
                </a>
                <form method="POST" action="{{ route('logout') }}" class="pt-1">
                    @csrf
                    <button type="submit" class="w-full text-left px-3 py-2 text-xs text-rose-400 hover:text-rose-300 font-medium cursor-pointer">Cerrar Sesión</button>
                </form>
            @endauth
        </div>
    </div>
</header>
