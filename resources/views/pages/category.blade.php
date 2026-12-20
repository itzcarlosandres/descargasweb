<x-app-layout>
    @php
        $siteBrand = setting('site_name', config('app.name', 'GigaMac')) . setting('site_name_highlight', '');
        $siteBrand = trim($siteBrand) ?: config('app.name', 'GigaMac');
    @endphp
    @section('title', "{$category->name} Apps for macOS - {$siteBrand}")
    @section('description', $category->description ?: "Explore the best {$category->name} software for Mac. Verified, curated and safe applications.")
    @section('canonical', route('category', $category->slug))
    @section('og_image', asset('images/og-share.jpg'))

    @section('schema')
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
                "name": "{{ addslashes($category->name) }}",
                "item": "{{ route('category', $category->slug) }}"
            }
        ]
    }
    </script>
    @endsection

    <div class="container-app py-8">
        <x-breadcrumb :items="[['label' => $category->name]]" />

        <div class="mb-8">
            <h1 class="text-2xl font-bold text-text">{{ $category->name }}</h1>
            <p class="text-text-secondary text-sm mt-1">{{ $category->description }}</p>
        </div>

        @if($applications->isNotEmpty())
            <div class="haxmac-box-container">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-x-6 gap-y-3.5 sm:gap-y-4">
                    @foreach($applications as $app)
                        <x-haxmac-app-row :app="$app" />
                    @endforeach
                </div>
            </div>
        @else
            <div class="haxmac-box-container p-12 text-center">
                <p class="text-text-muted">No applications found in this category.</p>
            </div>
        @endif

        <x-pagination :paginator="$applications" />
    </div>
</x-app-layout>
