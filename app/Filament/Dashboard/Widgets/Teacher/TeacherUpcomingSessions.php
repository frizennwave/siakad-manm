<?php

namespace App\Filament\Dashboard\Widgets\Teacher;

use App\Filament\Dashboard\Concerns\InteractsWithTeacher;
use App\Filament\Dashboard\Resources\LessonSessions\LessonSessionResource;
use App\Models\LessonSession;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class TeacherUpcomingSessions extends TableWidget
{
    use InteractsWithTeacher;

    protected static ?int $sort = 40;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Pertemuan Mendatang')
            ->description('5 pertemuan terjadwal berikutnya')
            ->query(fn () => $this->mySessions()
                ->where('status', 'scheduled')
                ->whereDate('session_date', '>', now()->toDateString())
                ->orderBy('session_date')
                ->orderBy('start_time')
                ->limit(5))
            ->columns([
                TextColumn::make('session_date')
                    ->label('Tanggal')
                    ->date('l, d M Y'),
                TextColumn::make('start_time')
                    ->label('Jam')
                    ->formatStateUsing(fn (LessonSession $record): string => substr($record->start_time, 0, 5).' - '.substr($record->end_time, 0, 5)),
                TextColumn::make('schedule.teachingAssignment.subject.name')
                    ->label('Mata Pelajaran')
                    ->weight('semibold'),
                TextColumn::make('schedule.teachingAssignment.classRoom.name')
                    ->label('Kelas'),
            ])
            ->recordActions([
                Action::make('detail')
                    ->label('Detail')
                    ->icon('heroicon-o-eye')
                    ->color('gray')
                    ->url(fn (LessonSession $record): string => LessonSessionResource::getUrl('view', ['record' => $record])),
            ])
            ->paginated(false)
            ->emptyStateHeading('Belum ada pertemuan mendatang')
            ->emptyStateDescription('Admin dapat membuat pertemuan dari menu Pertemuan → Generate Pertemuan.');
    }
}
