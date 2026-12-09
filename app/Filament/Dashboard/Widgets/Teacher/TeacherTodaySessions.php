<?php

namespace App\Filament\Dashboard\Widgets\Teacher;

use App\Filament\Dashboard\Concerns\InteractsWithTeacher;
use App\Filament\Dashboard\Resources\LessonSessions\LessonSessionResource;
use App\Models\LessonSession;
use App\Support\Labels;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class TeacherTodaySessions extends TableWidget
{
    use InteractsWithTeacher;

    protected static ?int $sort = 20;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Pertemuan Hari Ini')
            ->query(fn () => $this->mySessions()
                ->withCount([
                    'attendances',
                    'attendances as present_count' => fn ($query) => $query->where('status', 'present'),
                ])
                ->whereDate('session_date', now()->toDateString())
                ->orderBy('start_time'))
            ->columns($this->columns())
            ->recordActions([
                Action::make('scan')
                    ->label('Scan Presensi')
                    ->icon('heroicon-o-qr-code')
                    ->url(fn (LessonSession $record): string => LessonSessionResource::getUrl('scan', ['record' => $record]))
                    ->visible(fn (LessonSession $record): bool => $record->status === 'scheduled'),
                Action::make('detail')
                    ->label('Detail')
                    ->icon('heroicon-o-eye')
                    ->color('gray')
                    ->url(fn (LessonSession $record): string => LessonSessionResource::getUrl('view', ['record' => $record])),
            ])
            ->paginated(false)
            ->emptyStateHeading('Tidak ada pertemuan hari ini')
            ->emptyStateDescription('Pertemuan dibuat oleh admin dari jadwal pelajaran.');
    }

    /**
     * @return array<int, TextColumn>
     */
    protected function columns(): array
    {
        return [
            TextColumn::make('start_time')
                ->label('Jam')
                ->formatStateUsing(fn (LessonSession $record): string => substr($record->start_time, 0, 5).' - '.substr($record->end_time, 0, 5)),
            TextColumn::make('schedule.teachingAssignment.subject.name')
                ->label('Mata Pelajaran')
                ->weight('semibold'),
            TextColumn::make('schedule.teachingAssignment.classRoom.name')
                ->label('Kelas'),
            TextColumn::make('present_count')
                ->label('Hadir')
                ->formatStateUsing(fn (LessonSession $record): string => $record->attendances_count > 0
                    ? "{$record->present_count} / {$record->attendances_count}"
                    : '-'),
            TextColumn::make('status')
                ->label('Status')
                ->badge()
                ->color(fn (string $state): string => match ($state) {
                    'completed' => 'success',
                    'cancelled' => 'danger',
                    default => 'gray',
                })
                ->formatStateUsing(fn (string $state): string => Labels::sessionStatuses()[$state] ?? $state),
        ];
    }
}
