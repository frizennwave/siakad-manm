<?php

namespace App\Filament\Dashboard\Resources\TeacherAttendances\Pages;

use App\Filament\Dashboard\Pages\ScanTeacherAttendance;
use App\Filament\Dashboard\Resources\TeacherAttendances\TeacherAttendanceResource;
use App\Models\TeacherAttendance;
use App\Support\CsvExport;
use App\Support\Labels;
use Filament\Actions\Action;
use Filament\Resources\Pages\ManageRecords;

class ManageTeacherAttendances extends ManageRecords
{
    protected static string $resource = TeacherAttendanceResource::class;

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
                        'presensi-guru-'.now()->format('Ymd-His').'.csv',
                        ['Tanggal', 'NIP', 'Nama', 'Jabatan', 'Jam Masuk', 'Status'],
                        $records->map(fn (TeacherAttendance $attendance): array => [
                            $attendance->date->format('Y-m-d'),
                            $attendance->teacher->nip,
                            $attendance->teacher->user->name,
                            $attendance->teacher->position,
                            substr($attendance->scan_time, 0, 5),
                            Labels::teacherAttendanceStatuses()[$attendance->status] ?? $attendance->status,
                        ]),
                    );
                }),
            Action::make('scan')
                ->label('Scan Presensi Guru')
                ->icon('heroicon-o-qr-code')
                ->url(fn (): string => ScanTeacherAttendance::getUrl())
                ->visible(fn (): bool => ScanTeacherAttendance::canAccess()),
        ];
    }
}
