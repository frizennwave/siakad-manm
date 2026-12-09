<?php

namespace App\Filament\Dashboard\Pages\Student;

use App\Filament\Dashboard\Concerns\InteractsWithStudent;
use App\Models\Schedule;
use App\Services\StudentPortal;
use App\Support\Labels;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class MySchedule extends Page implements HasTable
{
    use InteractsWithStudent;
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clock';

    protected static string|UnitEnum|null $navigationGroup = 'Akademik';

    protected static ?string $navigationLabel = 'Jadwal Saya';

    protected static ?string $title = 'Jadwal Saya';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.dashboard.pages.student.table';

    public function table(Table $table): Table
    {
        return $table
            ->query(function (): Builder {
                $classRoomId = app(StudentPortal::class)->classRoom($this->student())?->getKey() ?? 0;

                return Schedule::query()
                    ->with(['teachingAssignment.subject', 'teachingAssignment.teacher.user'])
                    ->whereHas('teachingAssignment', fn (Builder $query) => $query->where('class_room_id', $classRoomId))
                    ->orderBy('day_of_week')
                    ->orderBy('start_time');
            })
            ->columns([
                TextColumn::make('day_of_week')
                    ->label('Hari')
                    ->formatStateUsing(fn ($state): string => Labels::days()[(int) $state] ?? '-'),
                TextColumn::make('start_time')
                    ->label('Jam')
                    ->formatStateUsing(fn (Schedule $record): string => substr($record->start_time, 0, 5).' - '.substr($record->end_time, 0, 5)),
                TextColumn::make('teachingAssignment.subject.name')
                    ->label('Mata Pelajaran')
                    ->weight('semibold'),
                TextColumn::make('teachingAssignment.teacher.user.name')
                    ->label('Guru'),
                TextColumn::make('teachingAssignment.semester')
                    ->label('Semester')
                    ->formatStateUsing(fn ($state): string => 'Semester '.$state),
            ])
            ->filters([
                SelectFilter::make('day_of_week')
                    ->label('Hari')
                    ->options(Labels::days()),
            ])
            ->paginated(false)
            ->emptyStateHeading('Belum ada jadwal')
            ->emptyStateDescription('Anda belum terdaftar di kelas aktif, atau jadwal belum dibuat.');
    }
}
