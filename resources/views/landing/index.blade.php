@extends('layouts.public')

@section('title', config('school.name').' — Mojoagung, Jombang')
@section('description', config('school.name').' di Mojoagung, Jombang. '.config('school.tagline'))

@push('head')
    <script type="application/ld+json">
        {!! json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'EducationalOrganization',
            'name' => config('school.name'),
            'url' => url('/'),
            'logo' => asset('images/logo.png'),
            'address' => [
                '@type' => 'PostalAddress',
                'addressLocality' => 'Mojoagung',
                'addressRegion' => 'Jawa Timur',
                'addressCountry' => 'ID',
            ],
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
    </script>
@endpush

@section('body')
    @include('landing.header')

    <main id="konten">
        @include('landing.hero')
        @include('landing.about')
        @include('landing.programs')
        @include('landing.features')
        @include('landing.contact')
    </main>

    @include('landing.footer')
@endsection
