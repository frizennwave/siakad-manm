@php
    $features = [
        ['icon' => 'heroicon-o-qr-code', 'title' => 'Presensi QR Code', 'text' => 'Presensi siswa dipindai guru, presensi guru dipindai admin. Cepat, akurat, dan tercatat otomatis.'],
        ['icon' => 'heroicon-o-clipboard-document-check', 'title' => 'Jadwal & Pertemuan', 'text' => 'Jadwal pelajaran, kalender akademik, dan pertemuan harian dikelola dalam satu tempat.'],
        ['icon' => 'heroicon-o-chart-bar', 'title' => 'Penilaian', 'text' => 'Guru menginput nilai tugas, UTS, dan UAS langsung dari halaman pertemuan.'],
        ['icon' => 'heroicon-o-envelope-open', 'title' => 'Surat Izin & Sakit Digital', 'text' => 'Surat diverifikasi dan diterbitkan dengan QR unik, lalu dipindai guru untuk presensi.'],
    ];
@endphp

<section id="siakad" class="scroll-mt-20 relative overflow-hidden bg-brand-950 py-20 text-white sm:py-24">
    <div aria-hidden="true" class="absolute -right-20 top-10 size-80 rounded-full bg-sun-400/10 blur-3xl"></div>

    <div class="relative mx-auto max-w-6xl px-4 sm:px-6">
        <x-landing.heading light center kicker="SIAKAD"
                           title="Sistem Informasi Akademik terpadu"
                           text="Layanan akademik dan presensi digital untuk admin, guru, dan siswa." />

        <ul class="mt-12 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($features as $feature)
                <li class="rounded-2xl border border-white/10 bg-white/5 p-6 backdrop-blur transition hover:bg-white/10">
                    <span class="flex size-12 items-center justify-center rounded-xl bg-sun-400 text-slate-900">
                        <x-dynamic-component :component="$feature['icon']" class="size-6" />
                    </span>
                    <h3 class="mt-5 text-lg font-bold">{{ $feature['title'] }}</h3>
                    <p class="mt-2 text-sm leading-relaxed text-brand-100">{{ $feature['text'] }}</p>
                </li>
            @endforeach
        </ul>

        <div class="mt-12 text-center">
            <a href="{{ url('/dashboard') }}" class="inline-flex items-center gap-2 rounded-full bg-sun-400 px-7 py-3 text-sm font-extrabold text-slate-900 transition hover:bg-sun-300">
                Masuk SIAKAD
                <x-heroicon-o-arrow-right class="size-4" />
            </a>
        </div>
    </div>
</section>
