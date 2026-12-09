<?php

namespace App\Filament\Dashboard\Widgets\Teacher;

use App\Filament\Dashboard\Concerns\InteractsWithTeacher;
use App\Models\StudentEnrollment;
use App\Models\TeacherAttendance;
use App\Models\TeachingAssignment;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;

class TeacherStats extends StatsOverviewWidget
{
    use InteractsWithTeacher;

    protected static ?int $sort = 10;

    protected function getStats(): array
    {
        $teacher = $this->teacher();
        $today = now()->toDateString();

        $todayTotal = $this->mySessions()->whereDate('session_date', $today)->where('status', '!=', 'cancelled')->count();
        $todayDone = $this->mySessions()->whereDate('session_date', $today)->where('status', 'completed')->count();

        $classIds = TeachingAssignment::query()
            ->where('teacher_id', $teacher->getKey())
            ->whereHas('classRoom.academic_year', fn (Builder $query) => $query->where('status', true))
            ->pluck('class_room_id')
            ->unique();

        $students = StudentEnrollment::query()
            ->whereIn('class_room_id', $classIds)
            ->where('status', 'active')
            ->distinct()
            ->count('student_id');

        $attendance = TeacherAttendance::query()
            ->where('teacher_id', $teacher->getKey())
            ->whereDate('date', $today)
            ->first();

        $unclosed = $this->mySessions()
            ->where('status', 'scheduled')
            ->whereDate('session_date', '<', $today)
            ->count();

        return [
            Stat::make('Pertemuan Hari Ini', $todayTotal)
                ->description($todayTotal === 0 ? 'Tidak ada jadwal mengajar' : "{$todayDone} selesai · ".($todayTotal - $todayDone).' belum selesai')
                ->color($todayTotal === 0 ? 'gray' : 'primary')
                ->icon('heroicon-o-presentation-chart-bar'),
            Stat::make('Kelas Diampu', $classIds->count())
                ->description("{$students} siswa aktif")
                ->icon('heroicon-o-academic-cap'),
            Stat::make('Presensi Saya', match (true) {
                $attendance === null => 'Belum scan',
                $attendance->status === 'late' => 'Terlambat',
                default => 'Hadir',
            })
                ->description($attendance ? 'Dipindai pukul '.substr($attendance->scan_time, 0, 5) : 'Tunjukkan Kartu QR Anda ke admin')
                ->color(match (true) {
                    $attendance === null => 'gray',
                    $attendance->status === 'late' => 'warning',
                    default => 'success',
                })
                ->icon('heroicon-o-identification'),
            Stat::make('Perlu Ditutup', $unclosed)
                ->description($unclosed > 0 ? 'Pertemuan lampau belum ditandai selesai' : 'Semua pertemuan lampau sudah ditutup')
                ->color($unclosed > 0 ? 'warning' : 'success')
                ->icon('heroicon-o-clipboard-document-check'),
        ];
    }
}
