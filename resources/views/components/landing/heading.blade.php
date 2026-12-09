@props(['kicker' => null, 'title', 'text' => null, 'center' => false, 'light' => false])

<div {{ $attributes->class(['max-w-2xl', 'mx-auto text-center' => $center]) }}>
    @if ($kicker)
        <p @class([
            'text-sm font-bold uppercase tracking-widest',
            'text-sun-400' => $light,
            'text-brand-600' => ! $light,
        ])>{{ $kicker }}</p>
    @endif

    <h2 @class([
        'mt-2 text-3xl font-extrabold tracking-tight sm:text-4xl',
        'text-white' => $light,
        'text-slate-900' => ! $light,
    ])>{{ $title }}</h2>

    @if ($text)
        <p @class([
            'mt-4 text-lg leading-relaxed',
            'text-brand-100' => $light,
            'text-slate-600' => ! $light,
        ])>{{ $text }}</p>
    @endif
</div>
