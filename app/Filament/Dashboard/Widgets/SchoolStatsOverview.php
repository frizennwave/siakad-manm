<?php

namespace App\Filament\Dashboard\Widgets;

use App\Models\AbsenceLetter;
use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\ClassRoom;
use App\Models\LessonSession;
use App\Models\StudentEnrollment;
use App\Models\Teacher;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class SchoolStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 10;

    protected ?string $pollingInterval = '60s';

    public static function canView(): bool
    {
        return auth()->user()?->hasRole('admin') ?? false;
    }

    protected function getStats(): array
    {
        $today = now()->toDateString();

        $activeStudents = StudentEnrollment::query()->where('status', 'active')->count();
        $activeTeachers = Teacher::query()->where('status', true)->count();

        $activeYearId = AcademicYear::query()->where('status', true)->value('id');
        $classCount = ClassRoom::query()->where('academic_year_id', $activeYearId)->count();

        $sessionsToday = LessonSession::query()->whereDate('session_date', $today)->count();

        $attendanceToday = Attendance::query()
            ->whereHas('lessonSession', fn ($query) => $query->whereDate('session_date', $today));

        $totalToday = (clone $attendanceToday)->count();
        $presentToday = (clone $attendanceToday)->where('status', 'present')->count();
        $presentRate = $totalToday > 0 ? round($presentToday / $totalToday * 100) : null;

        $pendingLetters = AbsenceLetter::query()->where('status', 'pending')->count();

        return [
            Stat::make('Siswa Aktif', $activeStudents)
                ->description("{$classCount} kelas tahun ajaran aktif")
                ->icon('heroicon-o-academic-cap'),
            Stat::make('Guru & Tendik Aktif', $activeTeachers)
                ->icon('heroicon-o-user-group'),
            Stat::make('Pertemuan Hari Ini', $sessionsToday)
                ->icon('heroicon-o-presentation-chart-bar'),
            Stat::make('Kehadiran Siswa Hari Ini', $presentRate === null ? '-' : "{$presentRate}%")
                ->description("{$presentToday} dari {$totalToday} presensi tercatat")
                ->color($presentRate === null ? 'gray' : ($presentRate >= 90 ? 'success' : 'warning'))
                ->icon('heroicon-o-clipboard-document-check'),
            Stat::make('Surat Menunggu Verifikasi', $pendingLetters)
                ->color($pendingLetters > 0 ? 'warning' : 'success')
                ->icon('heroicon-o-envelope-open'),
        ];
    }
}
