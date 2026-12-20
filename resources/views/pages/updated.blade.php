<x-app-layout>
    @section('title', 'Recently Updated Apps')
    @section('description', 'Latest updated applications, new versions and patches for macOS')

    <div class="container-app py-8">
        <div class="mb-8 flex items-center justify-between">
            <div>
                <div class="flex items-center gap-2 mb-1">
                    <span class="w-2.5 h-2.5 rounded-[3px] bg-[#30D158] inline-block shadow-sm shadow-[#30D158]/50"></span>
                    <h1 class="text-2xl font-bold text-text">Recently Updated</h1>
                </div>
                <p class="text-text-secondary text-sm mt-1">Latest versions, patches and updates for macOS</p>
            </div>
            <a href="{{ route('new') }}" class="text-xs font-semibold text-text-muted hover:text-primary transition-colors">
                View New Releases →
            </a>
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
                <p class="text-text-muted">No recently updated applications found.</p>
            </div>
        @endif

        <x-pagination :paginator="$applications" />
    </div>
</x-app-layout>
