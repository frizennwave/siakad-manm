<?php

namespace App\Filament\Dashboard\Pages\Student;

use App\Filament\Dashboard\Concerns\InteractsWithStudent;
use App\Models\LessonSession;
use App\Services\StudentPortal;
use App\Support\Labels;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class MyAttendance extends Page implements HasTable
{
    use InteractsWithStudent;
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static string|UnitEnum|null $navigationGroup = 'Presensi';

    protected static ?string $navigationLabel = 'Presensi Saya';

    protected static ?string $title = 'Presensi Saya';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.dashboard.pages.student.attendance';

    /**
     * @return array{present: int, sick: int, permission: int, absent: int, total: int, percent: int|null}
     */
    public function summary(): array
    {
        return app(StudentPortal::class)->attendanceSummary($this->student());
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => app(StudentPortal::class)
                ->attendanceQuery($this->student())
                ->with(['lessonSession.schedule.teachingAssignment.subject'])
                ->orderByDesc(
                    LessonSession::query()
                        ->select('session_date')
                        ->whereColumn('lesson_sessions.id', 'attendances.lesson_session_id')
                ))
            ->columns([
                TextColumn::make('lessonSession.session_date')
                    ->label('Tanggal')
                    ->date('l, d M Y'),
                TextColumn::make('lessonSession.schedule.teachingAssignment.subject.name')
                    ->label('Mata Pelajaran')
                    ->weight('semibold'),
                TextColumn::make('lessonSession.start_time')
                    ->label('Jam')
                    ->formatStateUsing(fn ($state, $record): string => substr($record->lessonSession->start_time, 0, 5).' - '.substr($record->lessonSession->end_time, 0, 5)),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => Labels::attendanceColors()[$state] ?? 'gray')
                    ->formatStateUsing(fn (string $state): string => Labels::attendanceStatuses()[$state] ?? $state),
                TextColumn::make('scan_time')
                    ->label('Waktu Scan')
                    ->dateTime('H:i')
                    ->placeholder('-'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(Labels::attendanceStatuses()),
                Filter::make('session_date')
                    ->label('Tanggal')
                    ->schema([
                        DatePicker::make('from')->label('Dari'),
                        DatePicker::make('until')->label('Sampai'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $query, $date): Builder => $query->whereHas(
                            'lessonSession',
                            fn (Builder $inner): Builder => $inner->whereDate('session_date', '>=', $date)
                        ))
                        ->when($data['until'] ?? null, fn (Builder $query, $date): Builder => $query->whereHas(
                            'lessonSession',
                            fn (Builder $inner): Builder => $inner->whereDate('session_date', '<=', $date)
                        ))),
            ])
            ->emptyStateHeading('Belum ada riwayat presensi')
            ->emptyStateDescription('Presensi akan tercatat saat guru memindai kartu QR Anda.');
    }
}
