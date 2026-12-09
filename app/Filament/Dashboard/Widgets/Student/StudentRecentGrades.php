<?php

namespace App\Filament\Dashboard\Widgets\Student;

use App\Filament\Dashboard\Concerns\InteractsWithStudent;
use App\Models\Grade;
use App\Support\Labels;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class StudentRecentGrades extends TableWidget
{
    use InteractsWithStudent;

    protected static ?int $sort = 30;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Nilai Terbaru')
            ->query(fn () => Grade::query()
                ->with('teachingAssignment.subject')
                ->where('student_id', $this->student()->getKey())
                ->latest()
                ->limit(5))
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
                    ->color(fn ($state): string => (float) $state < 60 ? 'danger' : 'success'),
            ])
            ->paginated(false)
            ->emptyStateHeading('Belum ada nilai');
    }
}
