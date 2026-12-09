@extends('layouts.print')

@section('title', $title)

@push('head')
    <style>
        @media print { @page { size: A4; margin: 10mm; } }
    </style>
@endpush

@section('body')
    <div class="mx-auto max-w-[200mm] p-5 print:max-w-none print:p-0">
        {{-- Bilah alat (tidak ikut tercetak) --}}
        <div class="mb-6 flex flex-wrap items-center gap-4 rounded-xl bg-white p-4 shadow-sm print:hidden">
            <div class="flex-1">
                <h1 class="text-base font-bold text-slate-900">{{ $title }}</h1>
                <p class="text-sm text-slate-500">{{ count($cards) }} kartu · ukuran CR80 (85,6 × 54 mm)</p>
            </div>
            <label class="flex items-center gap-2 text-sm text-slate-700">
                <input id="toggle-back" type="checkbox" checked class="size-4 rounded border-slate-300 text-brand-600">
                Sertakan sisi belakang
            </label>
            <button type="button" onclick="window.print()"
                    class="rounded-lg bg-brand-600 px-5 py-2 text-sm font-semibold text-white hover:bg-brand-700">
                Cetak
            </button>
        </div>

        <div class="flex flex-wrap gap-x-[5mm] gap-y-[6mm]">
            @foreach ($cards as $card)
                <div class="flex gap-[4mm] break-inside-avoid">
                    {{-- ================= DEPAN ================= --}}
                    <div class="relative flex h-[54mm] w-[85.6mm] shrink-0 flex-col overflow-hidden rounded-[3mm] bg-white shadow-sm ring-1 ring-slate-300 print:shadow-none print:ring-slate-400">
                        <div class="relative bg-linear-to-r from-brand-900 via-brand-800 to-brand-600 px-[3.5mm] pt-[2.4mm] pb-[5mm] text-white">
                            <div class="flex items-center gap-[2.5mm]">
                                <img src="{{ asset('images/logo.png') }}" alt="" class="h-[10.5mm] w-auto drop-shadow">
                                <div class="min-w-0 leading-[1.2]">
                                    <div class="text-[5pt] tracking-[.14em] text-white/80 uppercase">{{ config('school.foundation') }}</div>
                                    <div class="text-[8.6pt] font-extrabold tracking-wide">MADRASAH ALIYAH NUR MUHAMMAD</div>
                                    <div class="text-[5.2pt] text-white/80">NSM {{ config('school.nsm') }} · NPSN {{ config('school.npsn') }}</div>
                                </div>
                            </div>
                            <div aria-hidden="true" class="absolute inset-x-0 -bottom-px h-[3.2mm] bg-white [border-radius:50%_50%_0_0/100%_100%_0_0]"></div>
                        </div>

                        <div class="flex flex-1 items-center justify-between gap-[3mm] px-[3.8mm] pb-[1.2mm]">
                            <div class="min-w-0">
                                <span class="inline-block rounded-full bg-sun-500 px-[2.2mm] py-[0.6mm] text-[5.8pt] font-bold tracking-[.1em] text-amber-950 uppercase">
                                    Kartu {{ $card['role'] === 'Siswa' ? 'Pelajar' : $card['role'] }}
                                </span>
                                <div class="mt-[1.3mm] text-[11.5pt] leading-tight font-extrabold break-words text-slate-900">{{ $card['name'] }}</div>
                                <dl class="mt-[1.3mm] space-y-[0.5mm] text-[7pt] text-slate-600">
                                    @foreach ($card['rows'] as $label => $value)
                                        <div class="flex gap-[1.5mm]">
                                            <dt class="w-[18mm] shrink-0">{{ $label }}</dt>
                                            <dd class="font-bold text-brand-800">: {{ $value }}</dd>
                                        </div>
                                    @endforeach
                                </dl>
                            </div>

                            <div class="shrink-0 text-center">
                                <div class="rounded-[2mm] border border-slate-200 bg-white p-[1mm]">
                                    <img src="{{ $card['qr'] }}" alt="QR" class="block size-[23mm]">
                                </div>
                                <div class="mt-[0.6mm] text-[4.8pt] tracking-wide text-slate-500 uppercase">Pindai untuk presensi</div>
                            </div>
                        </div>

                        <div class="h-[2mm] bg-linear-to-r from-sun-500 via-sun-300 to-sun-500"></div>
                    </div>

                    {{-- ================= BELAKANG ================= --}}
                    <div data-back class="relative flex h-[54mm] w-[85.6mm] shrink-0 flex-col overflow-hidden rounded-[3mm] bg-linear-to-br from-brand-950 via-brand-800 to-brand-600 text-white shadow-sm ring-1 ring-brand-900 print:shadow-none">
                        <img src="{{ asset('images/logo.png') }}" alt="" aria-hidden="true"
                             class="pointer-events-none absolute -right-[9mm] -bottom-[9mm] h-[50mm] w-auto opacity-[.12]">

                        <div class="relative flex flex-1 flex-col px-[4.2mm] pt-[3.6mm] pb-[2.4mm]">
                            <div class="text-[7pt] font-extrabold tracking-[.18em] text-sun-400">KETENTUAN</div>
                            <ol class="mt-[1.6mm] list-decimal space-y-[1mm] pl-[3.6mm] text-[6.2pt] leading-snug text-white/90">
                                @foreach ($card['rules'] as $rule)
                                    <li>{{ $rule }}</li>
                                @endforeach
                                <li>Bila kartu hilang atau ditemukan, hubungi madrasah.</li>
                            </ol>

                            <div class="mt-auto border-t border-white/25 pt-[1.6mm] text-[5.6pt] leading-snug text-white/85">
                                <div class="font-bold text-white">{{ config('school.foundation') }}</div>
                                <div>{{ config('school.address') }}</div>
                                <div>{{ config('school.email') }} · Telp. {{ config('school.phone') }}</div>
                            </div>
                        </div>

                        <div class="h-[2mm] bg-linear-to-r from-sun-500 via-sun-300 to-sun-500"></div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <script>
        document.getElementById('toggle-back').addEventListener('change', function (event) {
            document.querySelectorAll('[data-back]').forEach(function (el) {
                el.classList.toggle('hidden', !event.target.checked);
            });
        });
    </script>
@endsection
