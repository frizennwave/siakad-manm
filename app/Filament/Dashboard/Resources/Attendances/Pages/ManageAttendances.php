<?php

namespace App\Filament\Dashboard\Resources\Attendances\Pages;

use App\Filament\Dashboard\Resources\Attendances\AttendanceResource;
use App\Models\Attendance;
use App\Support\CsvExport;
use App\Support\Labels;
use Filament\Actions\Action;
use Filament\Resources\Pages\ManageRecords;

class ManageAttendances extends ManageRecords
{
    protected static string $resource = AttendanceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')
                ->label('Ekspor CSV')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->action(function () {
                    $records = $this->getFilteredTableQuery()->get();

                    return CsvExport::download(
                        'presensi-siswa-'.now()->format('Ymd-His').'.csv',
                        ['Tanggal', 'NIS', 'Nama', 'Kelas', 'Mata Pelajaran', 'Status', 'Waktu Scan'],
                        $records->map(fn (Attendance $attendance): array => [
                            $attendance->lessonSession->session_date->format('Y-m-d'),
                            $attendance->student->nis,
                            $attendance->student->user->name,
                            $attendance->lessonSession->schedule->teachingAssignment->classRoom->name,
                            $attendance->lessonSession->schedule->teachingAssignment->subject->name,
                            Labels::attendanceStatuses()[$attendance->status] ?? $attendance->status,
                            $attendance->scan_time?->format('H:i'),
                        ]),
                    );
                }),
        ];
    }
}
