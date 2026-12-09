<?php

namespace App\Filament\Dashboard\Resources\LessonSessions\Pages;

use App\Filament\Dashboard\Concerns\HandlesScanResults;
use App\Filament\Dashboard\Resources\LessonSessions\LessonSessionResource;
use App\Models\LessonSession;
use App\Services\AttendanceScanService;
use Filament\Actions\Action;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;

/**
 * Guru memindai QR kartu siswa atau QR surat izin/sakit untuk satu pertemuan.
 *
 * @property LessonSession $record
 */
class ScanLessonSession extends Page
{
    use HandlesScanResults;
    use InteractsWithRecord;

    protected static string $resource = LessonSessionResource::class;

    protected string $view = 'filament.dashboard.pages.scan';

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);

        abort_unless(app(AttendanceScanService::class)->canScanStudents(auth()->user()), 403);
    }

    public function getTitle(): string
    {
        return 'Scan Presensi Siswa';
    }

    public function scanHeading(): string
    {
        $assignment = $this->record->schedule->teachingAssignment;

        return $assignment->subject->name.' — '.$assignment->classRoom->name
            .' ('.$this->record->session_date->translatedFormat('d F Y').')';
    }

    public function scanHint(): string
    {
        return 'Pindai QR kartu pelajar untuk mencatat hadir, atau QR surat izin/sakit yang sudah diterbitkan.';
    }

    public function scanSummary(): array
    {
        $counts = $this->record->attendances()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return [
            'Hadir' => (int) ($counts['present'] ?? 0),
            'Sakit' => (int) ($counts['sick'] ?? 0),
            'Izin' => (int) ($counts['permission'] ?? 0),
            'Belum scan' => (int) ($counts['absent'] ?? 0),
        ];
    }

    public function handleScan(string $token): void
    {
        $this->report(
            app(AttendanceScanService::class)->scanStudent($this->record, $token, auth()->user())
        );
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')
                ->label('Kembali ke Pertemuan')
                ->color('gray')
                ->url(LessonSessionResource::getUrl('view', ['record' => $this->record])),
        ];
    }
}
