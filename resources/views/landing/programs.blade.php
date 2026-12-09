@if (count($majors))
    <section id="program" class="scroll-mt-20 border-y border-slate-200 bg-white py-20 sm:py-24">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <x-landing.heading center kicker="Program Keahlian" title="Pilihan program di madrasah kami"
                               text="Program keahlian yang saat ini tersedia." />

            <ul class="mt-12 flex flex-wrap justify-center gap-4">
                @foreach ($majors as $major)
                    <li class="group flex w-full items-center gap-4 rounded-2xl border border-slate-200 bg-slate-50 p-5 transition hover:border-brand-300 hover:bg-brand-50 sm:w-[calc(50%-0.5rem)] lg:w-[calc(33.333%-0.7rem)]">
                        <span class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-white text-brand-600 shadow-sm ring-1 ring-slate-200 group-hover:ring-brand-200">
                            <x-heroicon-o-academic-cap class="size-6" />
                        </span>
                        <span class="font-bold text-slate-900">{{ $major }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>
@endif
