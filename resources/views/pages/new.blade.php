<x-app-layout>
    @section('title', 'New Releases')
    @section('description', 'Latest applications and games')

    <div class="container-app py-8">
        <div class="mb-8">
            <h1 class="text-2xl font-bold text-text">New Releases</h1>
            <p class="text-text-secondary text-sm mt-1">Latest applications and updates</p>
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
                <p class="text-text-muted">No new releases yet.</p>
            </div>
        @endif

        <x-pagination :paginator="$applications" />
    </div>
</x-app-layout>
