@php
    $summary = $this->summary();
    $cards = [
        ['label' => 'Kehadiran', 'value' => $summary['percent'] === null ? '-' : $summary['percent'].'%', 'tone' => 'text-primary-600 dark:text-primary-400'],
        ['label' => 'Hadir', 'value' => $summary['present'], 'tone' => 'text-success-600 dark:text-success-400'],
        ['label' => 'Sakit', 'value' => $summary['sick'], 'tone' => 'text-warning-600 dark:text-warning-400'],
        ['label' => 'Izin', 'value' => $summary['permission'], 'tone' => 'text-info-600 dark:text-info-400'],
        ['label' => 'Alpa', 'value' => $summary['absent'], 'tone' => 'text-danger-600 dark:text-danger-400'],
    ];
@endphp

<x-filament-panels::page>
    <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
        @foreach ($cards as $card)
            <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ $card['label'] }}</p>
                <p class="mt-1 text-3xl leading-none font-extrabold {{ $card['tone'] }}">{{ $card['value'] }}</p>
            </div>
        @endforeach
    </div>

    {{ $this->table }}
</x-filament-panels::page>
