<x-filament-widgets::widget>
    <div class="relative flex flex-col items-start gap-5 overflow-hidden rounded-2xl bg-linear-to-br from-primary-900 via-primary-700 to-primary-500 p-6 text-white shadow-lg sm:flex-row sm:items-center sm:gap-6 sm:p-7">
        <div aria-hidden="true" class="pointer-events-none absolute -top-16 -right-10 size-64 rounded-full bg-amber-300/30 blur-3xl"></div>

        <img src="{{ asset('images/logo.png') }}" alt="Logo MA Nur Muhammad" class="relative h-20 w-auto shrink-0 drop-shadow-xl sm:h-24">

        <div class="relative min-w-0">
            <p class="text-xs font-semibold tracking-wider text-white/80 uppercase">{{ $date }}</p>
            <h2 class="mt-1 text-2xl leading-tight font-extrabold">{{ $greeting }}, {{ $name }}</h2>
            <p class="mt-1 text-sm text-white/90">{{ $subtitle }}</p>

            @if (count($links))
                <div class="mt-4 flex flex-wrap gap-2.5">
                    @foreach ($links as $link)
                        <a href="{{ $link['url'] }}" class="inline-flex items-center gap-2 rounded-full border border-white/30 bg-white/15 px-4 py-1.5 text-sm font-semibold text-white transition hover:bg-white/25">
                            {{ $link['label'] }}
                            @if ($link['badge'])
                                <span class="min-w-6 rounded-full bg-amber-400 px-1.5 text-center text-xs font-extrabold text-gray-900">{{ $link['badge'] }}</span>
                            @endif
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-filament-widgets::widget>
