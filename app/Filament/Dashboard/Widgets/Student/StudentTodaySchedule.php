<?php

namespace App\Filament\Dashboard\Widgets\Student;

use App\Filament\Dashboard\Concerns\InteractsWithStudent;
use App\Models\LessonSession;
use App\Services\StudentPortal;
use App\Support\Labels;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class StudentTodaySchedule extends TableWidget
{
    use InteractsWithStudent;

    protected static ?int $sort = 20;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Jadwal Hari Ini')
            ->query(function (): Builder {
                $student = $this->student();
                $classRoomId = app(StudentPortal::class)->classRoom($student)?->getKey() ?? 0;

                return LessonSession::query()
                    ->with([
                        'schedule.teachingAssignment.subject',
                        'schedule.teachingAssignment.teacher.user',
                        'attendances' => fn ($query) => $query->where('student_id', $student->getKey()),
                    ])
                    ->whereDate('session_date', now()->toDateString())
                    ->whereHas('schedule.teachingAssignment', fn (Builder $query) => $query->where('class_room_id', $classRoomId))
                    ->orderBy('start_time');
            })
            ->columns([
                TextColumn::make('start_time')
                    ->label('Jam')
                    ->formatStateUsing(fn (LessonSession $record): string => substr($record->start_time, 0, 5).' - '.substr($record->end_time, 0, 5)),
                TextColumn::make('schedule.teachingAssignment.subject.name')
                    ->label('Mata Pelajaran')
                    ->weight('semibold'),
                TextColumn::make('schedule.teachingAssignment.teacher.user.name')
                    ->label('Guru'),
                TextColumn::make('my_attendance')
                    ->label('Presensi Saya')
                    ->badge()
                    ->state(function (LessonSession $record): string {
                        if ($record->status === 'cancelled') {
                            return 'cancelled';
                        }

                        $status = $record->attendances->first()?->status;

                        // "Alpa" awal belum tentu tidak hadir selama pertemuan belum selesai.
                        return $status === null || ($status === 'absent' && $record->status !== 'completed')
                            ? 'pending'
                            : $status;
                    })
                    ->color(fn (string $state): string => Labels::attendanceColors()[$state] ?? 'gray')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'pending' => 'Belum dipindai',
                        'cancelled' => 'Dibatalkan',
                        default => Labels::attendanceStatuses()[$state] ?? $state,
                    }),
            ])
            ->paginated(false)
            ->emptyStateHeading('Tidak ada pelajaran hari ini')
            ->emptyStateDescription('Jadwal akan muncul setelah pertemuan dibuat oleh admin.');
    }
}
