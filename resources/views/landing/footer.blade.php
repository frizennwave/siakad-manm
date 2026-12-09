@php
    $social = collect(config('school.social'))->filter();
    $socialLabels = ['instagram' => 'Instagram', 'facebook' => 'Facebook', 'youtube' => 'YouTube'];
@endphp

<footer class="border-t border-slate-200 bg-white">
    <div class="mx-auto flex max-w-6xl flex-col items-center justify-between gap-6 px-4 py-10 sm:px-6 md:flex-row">
        <div class="flex items-center gap-3">
            <img src="{{ asset('images/logo.png') }}" alt="" class="h-12 w-auto">
            <div class="leading-tight">
                <p class="font-extrabold text-brand-700">{{ config('school.name') }}</p>
                <p class="text-sm text-slate-500">{{ config('school.location') }}</p>
            </div>
        </div>

        <div class="flex flex-col items-center gap-3 md:items-end">
            @if ($social->isNotEmpty())
                <ul class="flex gap-4 text-sm font-semibold text-slate-600">
                    @foreach ($social as $key => $url)
                        <li><a href="{{ $url }}" target="_blank" rel="noopener" class="hover:text-brand-700">{{ $socialLabels[$key] ?? ucfirst($key) }}</a></li>
                    @endforeach
                </ul>
            @endif
            <p class="text-xs text-slate-400">{{ config('school.foundation') }} · NSM {{ config('school.nsm') }} · NPSN {{ config('school.npsn') }}</p>
            <p class="text-sm text-slate-500">© {{ date('Y') }} {{ config('school.name') }}. Seluruh hak cipta dilindungi.</p>
        </div>
    </div>
</footer>
