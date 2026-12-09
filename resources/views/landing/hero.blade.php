@php
    $labels = [
        'students' => 'Siswa aktif',
        'teachers' => 'Guru & tendik',
        'classes' => 'Rombongan belajar',
        'majors' => 'Program keahlian',
    ];
    $visible = collect($stats)->filter(fn ($value) => $value > 0);
@endphp

<section id="beranda" class="relative isolate overflow-hidden bg-linear-to-br from-brand-950 via-brand-800 to-brand-600 text-white">
    <div aria-hidden="true" class="absolute -right-24 -top-24 -z-10 size-96 rounded-full bg-sun-400/25 blur-3xl"></div>
    <div aria-hidden="true" class="absolute -bottom-32 -left-24 -z-10 size-96 rounded-full bg-brand-300/20 blur-3xl"></div>

    <div class="mx-auto grid max-w-6xl items-center gap-12 px-4 py-16 sm:px-6 md:grid-cols-[1.2fr_0.8fr] md:py-24 {{ $visible->isNotEmpty() ? 'pb-24 md:pb-28' : '' }}">
        <div>
            <p class="inline-flex items-center gap-2 rounded-full border border-white/25 bg-white/10 px-4 py-1.5 text-xs font-bold uppercase tracking-widest text-sun-300">
                <x-heroicon-o-map-pin class="size-4" />
                {{ config('school.location') }}
            </p>

            <h1 class="mt-6 text-4xl font-extrabold leading-tight tracking-tight sm:text-5xl lg:text-6xl">
                {{ config('school.name') }}
            </h1>

            <p class="mt-5 max-w-xl text-lg leading-relaxed text-brand-100">
                {{ config('school.tagline') }}
            </p>

            <div class="mt-8 flex flex-wrap gap-3">
                <a href="{{ url('/dashboard') }}" class="inline-flex items-center gap-2 rounded-full bg-sun-400 px-6 py-3 text-sm font-extrabold text-slate-900 shadow-lg shadow-black/20 transition hover:bg-sun-300">
                    Masuk SIAKAD
                    <x-heroicon-o-arrow-right class="size-4" />
                </a>
                <a href="#tentang" class="inline-flex items-center gap-2 rounded-full border border-white/40 px-6 py-3 text-sm font-bold text-white transition hover:bg-white/10">
                    Kenali Kami
                </a>
            </div>
        </div>

        <div class="flex justify-center md:justify-end">
            <div class="relative">
                <div aria-hidden="true" class="absolute inset-0 -z-10 scale-110 rounded-full bg-white/10 blur-2xl"></div>
                <img src="{{ asset('images/logo.png') }}" alt="Logo {{ config('school.name') }}"
                     class="w-48 drop-shadow-2xl sm:w-60 md:w-72">
            </div>
        </div>
    </div>
</section>

@if ($visible->isNotEmpty())
    @php
        // Kelas ditulis literal agar terdeteksi Tailwind.
        $columns = [1 => 'sm:grid-cols-1', 2 => 'sm:grid-cols-2', 3 => 'sm:grid-cols-3', 4 => 'sm:grid-cols-4'][min($visible->count(), 4)];
    @endphp

    <div class="relative z-10 -mt-12 px-4 sm:px-6">
        <dl class="mx-auto grid max-w-6xl grid-cols-2 gap-px overflow-hidden rounded-2xl bg-slate-200 shadow-xl shadow-brand-950/10 ring-1 ring-slate-200 {{ $columns }}">
            @foreach ($visible as $key => $value)
                <div class="bg-white px-6 py-5 text-center">
                    <dd class="text-3xl font-extrabold text-brand-700">{{ number_format($value, 0, ',', '.') }}</dd>
                    <dt class="mt-1 text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $labels[$key] }}</dt>
                </div>
            @endforeach
        </dl>
    </div>
@endif
