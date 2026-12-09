<?php

namespace App\Filament\Dashboard\Pages;

use App\Filament\Dashboard\Concerns\HandlesScanResults;
use App\Models\Teacher;
use App\Models\TeacherAttendance;
use App\Services\AttendanceScanService;
use BackedEnum;
use Filament\Pages\Page;
use UnitEnum;

/**
 * Admin memindai QR kartu guru & tendik untuk presensi harian.
 */
class ScanTeacherAttendance extends Page
{
    use HandlesScanResults;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-qr-code';

    protected static string|UnitEnum|null $navigationGroup = 'Presensi';

    protected static ?string $navigationLabel = 'Scan Presensi Guru';

    protected static ?int $navigationSort = 2;

    protected static ?string $title = 'Scan Presensi Guru & Tendik';

    protected string $view = 'filament.dashboard.pages.scan';

    public static function canAccess(): bool
    {
        return app(AttendanceScanService::class)->canScanTeachers(auth()->user());
    }

    public function scanHeading(): string
    {
        return 'Presensi tanggal '.now()->translatedFormat('l, d F Y');
    }

    public function scanHint(): string
    {
        return 'Pindai QR kartu guru atau tenaga kependidikan. Scan setelah pukul '
            .config('attendance.teacher_late_after').' dicatat terlambat.';
    }

    public function scanSummary(): array
    {
        $today = now()->toDateString();

        return [
            'Hadir' => TeacherAttendance::query()->whereDate('date', $today)->where('status', 'present')->count(),
            'Terlambat' => TeacherAttendance::query()->whereDate('date', $today)->where('status', 'late')->count(),
            'Guru aktif' => Teacher::query()->where('status', true)->count(),
        ];
    }

    public function handleScan(string $token): void
    {
        $this->report(
            app(AttendanceScanService::class)->scanTeacher($token, auth()->user())
        );
    }
}
