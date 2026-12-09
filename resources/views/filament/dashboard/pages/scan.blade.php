<x-filament-panels::page>
    <div class="grid items-start gap-6 lg:grid-cols-2">
        <x-filament::section :heading="$this->scanHeading()" :description="$this->scanHint()">
            {{-- Kamera: dibiarkan di luar jangkauan morphing Livewire. --}}
            <div
                wire:ignore
                x-data="{
                    scanner: null,
                    running: false,
                    error: null,
                    lastToken: null,
                    lastAt: 0,
                    loadLib() {
                        return new Promise((resolve, reject) => {
                            if (window.Html5Qrcode) return resolve();
                            const s = document.createElement('script');
                            s.src = 'https://cdn.jsdelivr.net/npm/html5-qrcode@2.3.8/html5-qrcode.min.js';
                            s.onload = resolve;
                            s.onerror = reject;
                            document.head.appendChild(s);
                        });
                    },
                    async start() {
                        this.error = null;
                        try {
                            await this.loadLib();
                            this.scanner = new Html5Qrcode('qr-reader');
                            await this.scanner.start(
                                { facingMode: 'environment' },
                                { fps: 10, qrbox: { width: 240, height: 240 } },
                                (text) => this.onScan(text),
                                () => {}
                            );
                            this.running = true;
                        } catch (e) {
                            this.error = 'Kamera tidak dapat diakses. Gunakan input manual atau alat scan.';
                        }
                    },
                    async stop() {
                        if (this.scanner && this.running) {
                            await this.scanner.stop();
                            this.running = false;
                        }
                    },
                    destroy() {
                        this.stop();
                    },
                    onScan(text) {
                        const now = Date.now();
                        if (text === this.lastToken && now - this.lastAt < 3000) return;
                        this.lastToken = text;
                        this.lastAt = now;
                        $wire.handleScan(text);
                    },
                }"
                x-on:beforeunload.window="stop()"
            >
                <div id="qr-reader" class="mx-auto w-full max-w-md overflow-hidden rounded-xl"></div>

                <p x-show="error" x-text="error" class="mt-3 text-center text-sm text-danger-600"></p>

                <div class="mt-4 flex justify-center gap-2">
                    <x-filament::button x-show="!running" x-on:click="start()" icon="heroicon-o-camera">
                        Mulai Kamera
                    </x-filament::button>
                    <x-filament::button x-show="running" x-cloak x-on:click="stop()" color="gray" icon="heroicon-o-stop">
                        Hentikan Kamera
                    </x-filament::button>
                </div>
            </div>

            <form wire:submit="submitManual" class="mt-6 flex gap-2">
                <div class="flex-1">
                    <x-filament::input.wrapper>
                        <x-filament::input
                            type="text"
                            wire:model="manualToken"
                            placeholder="Input manual / alat scan USB, lalu Enter"
                            autocomplete="off"
                        />
                    </x-filament::input.wrapper>
                </div>
                <x-filament::button type="submit" color="gray">Kirim</x-filament::button>
            </form>
        </x-filament::section>

        <div class="grid gap-6">
            @php
                $latest = $recentScans[0] ?? null;
            @endphp

            @if ($latest)
                @php
                    $tone = [
                        'success' => 'from-green-700 to-green-500',
                        'duplicate' => 'from-amber-700 to-amber-500',
                        'error' => 'from-red-700 to-red-500',
                    ][$latest['status']] ?? 'from-red-700 to-red-500';
                @endphp
                <div class="rounded-xl bg-linear-to-r {{ $tone }} px-5 py-4 text-lg font-bold text-white shadow">
                    {{ $latest['message'] }}
                    <span class="mt-0.5 block text-xs font-medium text-white/85">
                        {{ match ($latest['status']) { 'success' => 'Berhasil dicatat', 'duplicate' => 'Sudah tercatat sebelumnya', default => 'Tidak dapat dicatat' } }}
                        · {{ $latest['time'] }}
                    </span>
                </div>
            @else
                <div class="rounded-xl border-2 border-dashed border-gray-300 px-5 py-4 text-sm text-gray-500 dark:border-white/20 dark:text-gray-400">
                    Menunggu scan pertama…
                </div>
            @endif

            @if ($this->scanSummary() !== [])
                <x-filament::section heading="Ringkasan">
                    <div class="grid grid-cols-[repeat(auto-fit,minmax(5.5rem,1fr))] gap-4">
                        @foreach ($this->scanSummary() as $label => $value)
                            <div>
                                <div class="text-3xl leading-none font-extrabold text-primary-600 dark:text-primary-400">{{ $value }}</div>
                                <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ $label }}</div>
                            </div>
                        @endforeach
                    </div>
                </x-filament::section>
            @endif

            <x-filament::section heading="Riwayat Scan">
                @forelse ($recentScans as $scan)
                    <div class="flex items-baseline gap-3 border-b border-gray-200/70 py-2 text-sm last:border-b-0 dark:border-white/10">
                        <span class="tabular-nums text-gray-500">{{ $scan['time'] }}</span>
                        <x-filament::badge
                            :color="match ($scan['status']) { 'success' => 'success', 'duplicate' => 'warning', default => 'danger' }"
                        >
                            {{ match ($scan['status']) { 'success' => 'Berhasil', 'duplicate' => 'Duplikat', default => 'Gagal' } }}
                        </x-filament::badge>
                        <span>{{ $scan['message'] }}</span>
                    </div>
                @empty
                    <p class="text-sm text-gray-500">Belum ada scan.</p>
                @endforelse
            </x-filament::section>
        </div>
    </div>
</x-filament-panels::page>
