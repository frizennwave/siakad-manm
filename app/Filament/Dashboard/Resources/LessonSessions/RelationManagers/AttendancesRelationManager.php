<?php

namespace App\Filament\Dashboard\Resources\LessonSessions\RelationManagers;

use App\Filament\Dashboard\Resources\LessonSessions\LessonSessionResource;
use App\Models\Attendance;
use App\Models\LessonSession;
use App\Services\AttendanceScanService;
use App\Support\CsvExport;
use App\Support\Labels;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * Daftar hadir pertemuan. Hanya baca: status presensi berubah semata-mata
 * lewat scan QR (kartu siswa atau surat izin/sakit).
 */
class AttendancesRelationManager extends RelationManager
{
    protected static string $relationship = 'attendances';

    protected static ?string $title = 'Presensi Siswa';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->modifyQueryUsing(fn ($query) => $query->with('student.user'))
            ->columns([
                TextColumn::make('student.user.name')
                    ->label('Siswa')
                    ->searchable(),
                TextColumn::make('student.nis')
                    ->label('NIS')
                    ->searchable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => Labels::attendanceColors()[$state] ?? 'gray')
                    ->formatStateUsing(fn (string $state): string => Labels::attendanceStatuses()[$state] ?? $state),
                TextColumn::make('scan_time')
                    ->label('Waktu Scan')
                    ->dateTime('H:i')
                    ->placeholder('-'),
                TextColumn::make('absence_letter_id')
                    ->label('Surat')
                    ->formatStateUsing(fn ($state): string => $state ? 'Ada' : '-')
                    ->placeholder('-'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(Labels::attendanceStatuses()),
            ])
            ->headerActions([
                Action::make('scan')
                    ->label('Scan Presensi')
                    ->icon('heroicon-o-qr-code')
                    ->url(fn (): string => LessonSessionResource::getUrl('scan', ['record' => $this->getOwnerRecord()]))
                    ->visible(fn (): bool => app(AttendanceScanService::class)->canScanStudents(auth()->user())
                        && $this->getOwnerRecord()->status === 'scheduled'),
                Action::make('initialize')
                    ->label('Buat Daftar Hadir')
                    ->icon('heroicon-o-user-plus')
                    ->color('gray')
                    ->requiresConfirmation()
                    ->modalDescription('Semua siswa yang terdaftar di kelas ini pada tanggal pertemuan ditambahkan dengan status Alpa. Status hanya berubah lewat scan. Yang sudah ada tidak diubah.')
                    ->visible(fn (): bool => auth()->user()?->can('Create:Attendance') ?? false)
                    ->action(function (): void {
                        /** @var LessonSession $session */
                        $session = $this->getOwnerRecord();

                        $created = $session->initializeAttendances();

                        Notification::make()
                            ->success()
                            ->title($created > 0 ? "{$created} siswa ditambahkan" : 'Daftar hadir sudah lengkap')
                            ->send();
                    }),
                Action::make('export')
                    ->label('Ekspor CSV')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('gray')
                    ->action(function () {
                        /** @var LessonSession $session */
                        $session = $this->getOwnerRecord();

                        return CsvExport::download(
                            'presensi-'.$session->session_date->format('Ymd').'-'.$session->getKey().'.csv',
                            ['Tanggal', 'NIS', 'Nama', 'Status', 'Waktu Scan'],
                            $session->attendances()->with('student.user')->get()->map(fn (Attendance $attendance): array => [
                                $session->session_date->format('Y-m-d'),
                                $attendance->student->nis,
                                $attendance->student->user->name,
                                Labels::attendanceStatuses()[$attendance->status] ?? $attendance->status,
                                $attendance->scan_time?->format('H:i'),
                            ]),
                        );
                    }),
            ]);
    }
}
