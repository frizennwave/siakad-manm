<?php

namespace App\Filament\Dashboard\Resources\Grades\Pages;

use App\Filament\Dashboard\Resources\Grades\GradeResource;
use App\Models\Grade;
use App\Support\CsvExport;
use App\Support\Labels;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageGrades extends ManageRecords
{
    protected static string $resource = GradeResource::class;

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
                        'nilai-'.now()->format('Ymd-His').'.csv',
                        ['NIS', 'Nama', 'Kelas', 'Mata Pelajaran', 'Jenis', 'Penilaian', 'Nilai'],
                        $records->map(fn (Grade $grade): array => [
                            $grade->student->nis,
                            $grade->student->user->name,
                            $grade->teachingAssignment->classRoom->name,
                            $grade->teachingAssignment->subject->name,
                            Labels::gradeTypes()[$grade->type] ?? $grade->type,
                            $grade->assessment_name,
                            $grade->score,
                        ]),
                    );
                }),
            CreateAction::make()
                ->label('Tambah Nilai')
                ->successNotificationTitle('Nilai berhasil ditambahkan!'),
        ];
    }
}
