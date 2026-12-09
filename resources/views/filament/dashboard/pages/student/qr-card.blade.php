@php
    $card = $this->card();
@endphp

<x-filament-panels::page>
    <div class="mx-auto w-full max-w-sm overflow-hidden rounded-2xl bg-white shadow-lg ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
        <div class="flex items-center gap-3 bg-linear-to-r from-primary-800 to-primary-600 px-5 py-4 text-white">
            <img src="{{ asset('images/logo.png') }}" alt="" class="h-12 w-auto">
            <div class="leading-tight">
                <p class="text-sm font-extrabold tracking-wide">MA NUR MUHAMMAD</p>
                <p class="text-[0.7rem] text-white/80">Wonoayu · Mojoagung · Jombang</p>
            </div>
        </div>

        <div class="px-5 py-6 text-center">
            <p class="text-xl font-extrabold text-gray-950 dark:text-white">{{ $card['name'] }}</p>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">{{ $card['label'] }} {{ $card['number'] }} · {{ $card['subtitle'] }}</p>

            @if ($card['status'])
                @php
                    $tone = [
                        'success' => 'bg-success-50 text-success-700 ring-success-600/20 dark:bg-success-400/10 dark:text-success-400',
                        'warning' => 'bg-warning-50 text-warning-700 ring-warning-600/20 dark:bg-warning-400/10 dark:text-warning-400',
                        'gray' => 'bg-gray-50 text-gray-600 ring-gray-500/20 dark:bg-white/5 dark:text-gray-400',
                    ][$card['status']['tone']] ?? 'bg-gray-50 text-gray-600 ring-gray-500/20';
                @endphp
                <span class="mt-3 inline-flex rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset {{ $tone }}">{{ $card['status']['text'] }}</span>
            @endif

            <div class="mx-auto mt-5 w-56 rounded-xl bg-white p-3 ring-1 ring-gray-200">
                <img src="{{ $card['qr'] }}" alt="QR Code presensi {{ $card['name'] }}" class="block w-full">
            </div>

            <p class="mt-4 text-xs leading-relaxed text-gray-500 dark:text-gray-400">{{ $card['hint'] }}</p>
        </div>
    </div>
</x-filament-panels::page>
