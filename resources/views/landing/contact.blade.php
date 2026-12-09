@php
    $mapsUrl = config('school.maps_url')
        ?: 'https://www.google.com/maps/search/?api=1&query='.urlencode(config('school.name').' '.config('school.address'));

    $items = collect([
        ['icon' => 'heroicon-o-map-pin', 'label' => 'Alamat', 'value' => config('school.address'), 'href' => $mapsUrl],
        ['icon' => 'heroicon-o-phone', 'label' => 'Telepon', 'value' => config('school.phone'), 'href' => config('school.phone') ? 'tel:'.preg_replace('/[^0-9+]/', '', config('school.phone')) : null],
        ['icon' => 'heroicon-o-chat-bubble-left-right', 'label' => 'WhatsApp', 'value' => config('school.whatsapp') ? '+'.ltrim(config('school.whatsapp'), '+') : null, 'href' => config('school.whatsapp') ? 'https://wa.me/'.preg_replace('/\D/', '', config('school.whatsapp')) : null],
        ['icon' => 'heroicon-o-envelope', 'label' => 'Email', 'value' => config('school.email'), 'href' => config('school.email') ? 'mailto:'.config('school.email') : null],
    ])->filter(fn ($item) => filled($item['value']));
@endphp

<section id="kontak" class="scroll-mt-20 py-20 sm:py-24">
    <div class="mx-auto max-w-6xl px-4 sm:px-6">
        <x-landing.heading center kicker="Kontak" title="Hubungi kami"
                           text="Kami siap membantu informasi seputar madrasah." />

        <ul class="mx-auto mt-12 flex max-w-4xl flex-wrap justify-center gap-4">
            @foreach ($items as $item)
                <li class="w-full sm:w-[calc(50%-0.5rem)]">
                    <a @if ($item['href']) href="{{ $item['href'] }}" @if (str_starts_with($item['href'], 'http')) target="_blank" rel="noopener" @endif @endif
                       class="flex h-full gap-4 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200 transition hover:ring-brand-300">
                        <span class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600">
                            <x-dynamic-component :component="$item['icon']" class="size-6" />
                        </span>
                        <span class="min-w-0">
                            <span class="block text-xs font-bold uppercase tracking-wide text-slate-500">{{ $item['label'] }}</span>
                            <span class="mt-1 block break-words font-semibold text-slate-900">{{ $item['value'] }}</span>
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
    </div>
</section>
