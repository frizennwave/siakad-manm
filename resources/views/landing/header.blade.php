@php
    $nav = [
        ['label' => 'Beranda', 'href' => '#beranda'],
        ['label' => 'Tentang', 'href' => '#tentang'],
        ['label' => 'Program', 'href' => '#program'],
        ['label' => 'SIAKAD', 'href' => '#siakad'],
        ['label' => 'Kontak', 'href' => '#kontak'],
    ];
@endphp

<header class="sticky top-0 z-40 border-b border-slate-200/70 bg-white/85 backdrop-blur">
    <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4 sm:px-6">
        <a href="#beranda" class="flex min-w-0 items-center gap-3">
            <img src="{{ asset('images/logo.png') }}" alt="Logo {{ config('school.name') }}" class="h-10 w-auto shrink-0">
            <span class="min-w-0 leading-tight">
                <span class="block truncate text-sm font-extrabold tracking-wide text-brand-700">{{ strtoupper(config('school.short_name')) }}</span>
                <span class="block truncate text-xs text-slate-500">Mojoagung, Jombang</span>
            </span>
        </a>

        <nav class="hidden items-center gap-1 md:flex" aria-label="Navigasi utama">
            @foreach ($nav as $item)
                <a href="{{ $item['href'] }}" class="rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-brand-50 hover:text-brand-700">{{ $item['label'] }}</a>
            @endforeach
            <a href="{{ url('/dashboard') }}" class="ml-2 inline-flex items-center gap-2 rounded-full bg-brand-600 px-5 py-2 text-sm font-bold text-white shadow-sm transition hover:bg-brand-700">
                Masuk SIAKAD
            </a>
        </nav>

        <button type="button" data-menu-toggle aria-expanded="false" aria-controls="menu-mobile"
                class="inline-flex size-10 items-center justify-center rounded-lg text-slate-700 hover:bg-slate-100 md:hidden">
            <span class="sr-only">Buka menu</span>
            <x-heroicon-o-bars-3 data-icon-open class="size-6" />
            <x-heroicon-o-x-mark data-icon-close class="hidden size-6" />
        </button>
    </div>

    <nav id="menu-mobile" data-menu class="hidden border-t border-slate-200 bg-white md:hidden" aria-label="Navigasi seluler">
        <div class="mx-auto flex max-w-6xl flex-col gap-1 px-4 py-3 sm:px-6">
            @foreach ($nav as $item)
                <a href="{{ $item['href'] }}" class="rounded-lg px-3 py-2.5 text-sm font-semibold text-slate-700 hover:bg-brand-50">{{ $item['label'] }}</a>
            @endforeach
            <a href="{{ url('/dashboard') }}" class="mt-2 inline-flex items-center justify-center rounded-full bg-brand-600 px-5 py-2.5 text-sm font-bold text-white">Masuk SIAKAD</a>
        </div>
    </nav>
</header>
