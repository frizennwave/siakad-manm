<section id="tentang" class="scroll-mt-20 py-20 sm:py-24">
    <div class="mx-auto max-w-6xl px-4 sm:px-6">
        <div class="grid gap-12 lg:grid-cols-2 lg:gap-16">
            <div>
                <x-landing.heading kicker="Tentang Kami" title="Mengenal {{ config('school.short_name') }}" />

                <div class="mt-6 space-y-4 text-lg leading-relaxed text-slate-600">
                    @foreach (config('school.about') as $paragraph)
                        <p>{{ $paragraph }}</p>
                    @endforeach
                </div>
            </div>

            <ul class="grid gap-4 sm:grid-cols-3 lg:grid-cols-1">
                @foreach (config('school.values') as $value)
                    <li class="flex gap-4 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                        <span class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600">
                            <x-dynamic-component :component="$value['icon']" class="size-6" />
                        </span>
                        <div>
                            <h3 class="font-bold text-slate-900">{{ $value['title'] }}</h3>
                            <p class="mt-1 text-sm leading-relaxed text-slate-600">{{ $value['text'] }}</p>
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>

        <div class="mt-16 overflow-hidden rounded-3xl bg-linear-to-br from-brand-800 to-brand-600 p-8 text-white shadow-xl sm:p-12">
            <div class="grid gap-10 lg:grid-cols-[0.9fr_1.1fr]">
                <div>
                    <p class="text-sm font-bold uppercase tracking-widest text-sun-400">Visi</p>
                    <p class="mt-3 text-2xl font-bold leading-snug sm:text-3xl">{{ config('school.vision') }}</p>
                </div>
                <div>
                    <p class="text-sm font-bold uppercase tracking-widest text-sun-400">Misi</p>
                    <ol class="mt-3 space-y-3">
                        @foreach (config('school.missions') as $mission)
                            <li class="flex gap-3">
                                <span class="mt-0.5 flex size-6 shrink-0 items-center justify-center rounded-full bg-sun-400 text-xs font-extrabold text-slate-900">{{ $loop->iteration }}</span>
                                <span class="leading-relaxed text-brand-50">{{ $mission }}</span>
                            </li>
                        @endforeach
                    </ol>
                </div>
            </div>
        </div>
    </div>
</section>
