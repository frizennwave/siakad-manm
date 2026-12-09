<?php

namespace App\Filament\Dashboard\Pages\Student;

use App\Filament\Dashboard\Concerns\InteractsWithStudent;
use App\Models\Grade;
use App\Support\Labels;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Tables\Columns\Summarizers\Average;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class MyGrades extends Page implements HasTable
{
    use InteractsWithStudent;
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar';

    protected static string|UnitEnum|null $navigationGroup = 'Akademik';

    protected static ?string $navigationLabel = 'Nilai Saya';

    protected static ?string $title = 'Nilai Saya';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.dashboard.pages.student.table';

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => Grade::query()
                ->with('teachingAssignment.subject')
                ->where('student_id', $this->student()->getKey())
                ->latest())
            ->columns([
                TextColumn::make('teachingAssignment.subject.name')
                    ->label('Mata Pelajaran')
                    ->weight('semibold'),
                TextColumn::make('type')
                    ->label('Jenis')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => Labels::gradeTypes()[$state] ?? $state),
                TextColumn::make('assessment_name')
                    ->label('Penilaian'),
                TextColumn::make('score')
                    ->label('Nilai')
                    ->numeric(decimalPlaces: 2)
                    ->color(fn ($state): string => (float) $state < 60 ? 'danger' : 'success')
                    ->summarize(
                        Average::make()
                            ->label('Rata-rata')
                            ->formatStateUsing(fn ($state): string => number_format((float) $state, 2, ',', '.'))
                    ),
            ])
            ->filters([
                SelectFilter::make('teaching_assignment_id')
                    ->label('Mata Pelajaran')
                    ->options(fn (): array => Grade::query()
                        ->with('teachingAssignment.subject')
                        ->where('student_id', $this->student()->getKey())
                        ->get()
                        ->mapWithKeys(fn (Grade $grade): array => [
                            $grade->teaching_assignment_id => $grade->teachingAssignment->subject->name,
                        ])
                        ->sort()
                        ->all()),
                SelectFilter::make('type')
                    ->label('Jenis')
                    ->options(Labels::gradeTypes()),
            ])
            ->emptyStateHeading('Belum ada nilai')
            ->emptyStateDescription('Nilai akan muncul di sini setelah guru memasukkannya.');
    }
}
