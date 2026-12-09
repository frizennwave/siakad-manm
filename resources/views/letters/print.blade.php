@extends('layouts.print')

@section('title', 'Surat '.($letter->type === 'sick' ? 'Sakit' : 'Izin').' — '.$letter->student->user->name)

@push('head')
    <style>
        @media print { @page { size: A4; margin: 0; } }
    </style>
@endpush

@php
    $isSick = $letter->type === 'sick';
    $kind = $isSick ? 'sakit' : 'izin';
    $issued = $letter->issued_at;
    $headmaster = config('school.headmaster');
@endphp

@section('body')
    <div class="mx-auto my-6 w-[210mm] print:my-0">
        <div class="mb-4 flex items-center justify-end gap-3 print:hidden">
            <span class="text-sm text-slate-500">Pratinjau A4</span>
            <button type="button" onclick="window.print()"
                    class="rounded-lg bg-brand-600 px-5 py-2 text-sm font-semibold text-white hover:bg-brand-700">
                Cetak
            </button>
        </div>

        {{-- Kertas A4 --}}
        <article class="flex min-h-[297mm] flex-col bg-white px-[20mm] pt-[12mm] pb-[16mm] font-['Times_New_Roman',Times,serif] text-[12pt] leading-[1.35] text-black shadow-xl print:min-h-0 print:shadow-none">

            {{-- Kop surat, mengikuti surat resmi madrasah --}}
            <header class="relative border-b-[3px] border-black pb-[2.5mm] text-center">
                <img src="{{ asset('images/logo.png') }}" alt="Logo {{ config('school.name') }}"
                     class="absolute top-0 left-0 h-[27mm] w-auto">
                <div class="pl-[30mm]">
                    <div class="text-[19pt] leading-tight tracking-wide whitespace-nowrap">{{ mb_strtoupper(config('school.foundation')) }}</div>
                    <div class="text-[16pt] leading-tight font-bold tracking-wide">{{ mb_strtoupper(config('school.name')) }}</div>
                    <div class="text-[14pt] leading-tight font-bold">NSM : {{ config('school.nsm') }} &nbsp;NPSN : {{ config('school.npsn') }}</div>
                    <div class="mt-[0.5mm] text-[10.5pt] leading-tight">{{ config('school.address') }}</div>
                    <div class="text-[10pt] leading-tight italic">Email : {{ config('school.email') }} &nbsp;No.Telp : {{ config('school.phone') }}</div>
                </div>
            </header>

            {{-- Nomor, hal, lampiran --}}
            <table class="mt-[9mm] ml-[5mm] text-[12pt]">
                <tr><td class="w-[27mm]">Nomor</td><td>: {{ $number }}</td></tr>
                <tr><td>Hal</td><td>: Surat Keterangan {{ $isSick ? 'Sakit' : 'Izin' }}</td></tr>
                <tr><td>Lampiran</td><td>: -</td></tr>
            </table>

            <div class="mt-[6mm] ml-[2mm]">
                Kepada Yth :<br>
                Bapak/Ibu Wali Kelas {{ $classRoom?->name }} dan Guru Mata Pelajaran<br>
                {{ config('school.name') }}<br>
                Di Tempat.
            </div>

            <p class="mt-[5mm] ml-[2mm] font-bold italic">Assalamualaikum Wr. Wb.</p>

            <div class="mt-[3mm] ml-[2mm] text-justify">
                <p class="indent-[14mm]">
                    Dengan ini kami Kepala {{ config('school.name') }} {{ config('school.city') }} memberitahukan
                    bahwa siswa berikut:
                </p>

                <table class="my-[2.5mm] ml-[14mm]">
                    <tr><td class="w-[30mm] align-top">Nama</td><td class="align-top">: <b>{{ $letter->student->user->name }}</b></td></tr>
                    <tr><td class="align-top">NIS</td><td class="align-top">: {{ $letter->student->nis }}</td></tr>
                    <tr><td class="align-top">Kelas</td><td class="align-top">: {{ $classRoom?->name ?? '-' }}</td></tr>
                    <tr><td class="align-top">Keterangan</td><td class="align-top">: <b>{{ strtoupper($kind) }}</b> — {{ $letter->reason }}</td></tr>
                </table>

                <p>
                    tidak dapat mengikuti kegiatan pembelajaran karena {{ $kind }}
                    sebagaimana tersebut di atas. Maka dengan ini kami sampaikan kepada Bapak/Ibu agar
                    berkenan memberikan dispensasi atau kelonggaran kepada siswa yang bersangkutan
                    sesuai ketentuan yang berlaku.
                </p>
                <p class="mt-[1mm] indent-[14mm]">
                    Demikian surat keterangan ini kami sampaikan, atas berkenan dan kerjasamanya kami
                    ucapkan banyak terima kasih.
                </p>
            </div>

            <p class="mt-[4mm] ml-[2mm] font-bold italic">Wassalamu'alaikum Wr. Wb.</p>

            {{-- Tanda tangan digital: QR berada di ruang tanda tangan --}}
            <div class="mt-[8mm] ml-auto w-[78mm]">
                <div>{{ config('school.city') }}, {{ $issued->translatedFormat('d F Y') }}</div>
                <div>Kepala Madrasah,</div>

                <div class="my-[1.5mm] inline-block rounded-[1.5mm] border border-slate-300 p-[1mm]">
                    <img src="{{ $qr }}" alt="QR surat" class="block size-[25mm]">
                </div>

                <div class="font-medium underline underline-offset-2">{{ $headmaster['name'] }}</div>
                <div>NIP : {{ $headmaster['nip'] }}</div>
            </div>

            <footer class="mt-auto pt-[8mm] font-sans text-[7.5pt] leading-snug text-slate-500">
                Surat ini diterbitkan secara digital pada {{ $issued->translatedFormat('d F Y, H:i') }} WIB dan
                diverifikasi oleh {{ $letter->verifiedBy?->name ?? 'petugas madrasah' }}.
                Kode QR dipindai guru untuk mencatat presensi siswa.
            </footer>
        </article>
    </div>
@endsection
