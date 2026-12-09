<?php

namespace App\Filament\Dashboard\Widgets\Student;

use App\Filament\Dashboard\Concerns\InteractsWithStudent;
use App\Services\StudentPortal;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StudentAttendanceStats extends StatsOverviewWidget
{
    use InteractsWithStudent;

    protected static ?int $sort = 10;

    protected function getStats(): array
    {
        $summary = app(StudentPortal::class)->attendanceSummary($this->student());
        $percent = $summary['percent'];

        return [
            Stat::make('Kehadiran Saya', $percent === null ? '-' : "{$percent}%")
                ->description("{$summary['present']} hadir dari {$summary['total']} pertemuan")
                ->color($percent === null ? 'gray' : ($percent >= 90 ? 'success' : ($percent >= 75 ? 'warning' : 'danger')))
                ->icon('heroicon-o-clipboard-document-check'),
            Stat::make('Sakit & Izin', $summary['sick'] + $summary['permission'])
                ->description("{$summary['sick']} sakit, {$summary['permission']} izin")
                ->color('info')
                ->icon('heroicon-o-envelope-open'),
            Stat::make('Alpa', $summary['absent'])
                ->color($summary['absent'] > 0 ? 'danger' : 'success')
                ->icon('heroicon-o-exclamation-circle'),
        ];
    }
}
