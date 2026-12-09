<?php

namespace App\Filament\Dashboard\Concerns;

use App\Services\ScanResult;
use Filament\Notifications\Notification;

/**
 * Perilaku bersama halaman scan: input manual (juga untuk alat scan USB yang
 * mengetik token lalu Enter), riwayat hasil scan, dan notifikasi.
 */
trait HandlesScanResults
{
    public string $manualToken = '';

    /** @var list<array{time: string, status: string, message: string}> */
    public array $recentScans = [];

    abstract public function handleScan(string $token): void;

    abstract public function scanHeading(): string;

    abstract public function scanHint(): string;

    /**
     * @return array<string, int|string>
     */
    public function scanSummary(): array
    {
        return [];
    }

    public function submitManual(): void
    {
        $token = trim($this->manualToken);
        $this->manualToken = '';

        if ($token !== '') {
            $this->handleScan($token);
        }
    }

    protected function report(ScanResult $result): void
    {
        array_unshift($this->recentScans, [
            'time' => now()->format('H:i:s'),
            'status' => $result->status,
            'message' => $result->message,
        ]);

        $this->recentScans = array_slice($this->recentScans, 0, 10);

        $notification = Notification::make()->title($result->message)->duration(2500);

        match ($result->status) {
            ScanResult::SUCCESS => $notification->success(),
            ScanResult::DUPLICATE => $notification->warning(),
            default => $notification->danger(),
        };

        $notification->send();
    }
}
