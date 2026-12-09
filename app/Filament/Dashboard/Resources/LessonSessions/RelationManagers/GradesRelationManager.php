<?php

namespace App\Filament\Dashboard\Resources\LessonSessions\RelationManagers;

use App\Models\Grade;
use App\Models\LessonSession;
use App\Models\Student;
use App\Support\CsvExport;
use App\Support\Labels;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;

/**
 * Nilai untuk mapel + kelas pertemuan ini. Nilai melekat pada penugasan
 * mengajar, jadi daftar yang sama muncul di semua pertemuan mapel/kelas tersebut.
 */
class GradesRelationManager extends RelationManager
{
    protected static string $relationship = 'grades';

    protected static ?string $title = 'Nilai';

    public function isReadOnly(): bool
    {
        return false;
    }

    private function assignmentId(): int
    {
        /** @var LessonSession $session */
        $session = $this->getOwnerRecord();
        $session->loadMissing('schedule');

        return (int) $session->schedule->teaching_assignment_id;
    }

    private function classRoomId(): int
    {
        /** @var LessonSession $session */
        $session = $this->getOwnerRecord();
        $session->loadMissing('schedule.teachingAssignment');

        return (int) $session->schedule->teachingAssignment->class_room_id;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('student_id')
                    ->label('Siswa')
                    ->helperText('Siswa yang aktif di kelas ini.')
                    ->options(function (?Grade $record): array {
                        $classRoomId = $this->classRoomId();

                        return Student::query()
                            ->with('user')
                            ->where(function (Builder $query) use ($classRoomId, $record): void {
                                $query->whereHas(
                                    'enrollments',
                                    fn (Builder $inner): Builder => $inner
                                        ->where('class_room_id', $classRoomId)
                                        ->where('status', 'active')
                                );

                                if ($record !== null) {
                                    $query->orWhere('id', $record->student_id);
                                }
                            })
                            ->get()
                            ->mapWithKeys(fn (Student $student): array => [
                                $student->getKey() => $student->user->name.' ('.$student->nis.')',
                            ])
                            ->sort()
                            ->all();
                    })
                    ->searchable()
                    ->required(),
                Select::make('type')
                    ->label('Jenis Penilaian')
                    ->options(Labels::gradeTypes())
                    ->required()
                    ->live(),
                TextInput::make('assessment_name')
                    ->label('Nama Penilaian')
                    ->placeholder('Contoh: Tugas 1, UTS Ganjil')
                    ->required()
                    ->maxLength(255)
                    ->rules(fn (Get $get, ?Grade $record): array => [
                        Rule::unique('grades', 'assessment_name')
                            ->where('student_id', $get('student_id'))
                            ->where('teaching_assignment_id', $this->assignmentId())
                            ->where('type', $get('type'))
                            ->ignore($record?->getKey()),
                    ])
                    ->validationMessages([
                        'unique' => 'Nilai dengan nama penilaian ini sudah ada untuk siswa tersebut.',
                    ]),
                TextInput::make('score')
                    ->label('Nilai')
                    ->numeric()
                    ->minValue(0)
                    ->maxValue(100)
                    ->step(0.01)
                    ->required(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('assessment_name')
            ->modifyQueryUsing(fn ($query) => $query->with('student.user'))
            ->defaultSort('assessment_name')
            ->columns([
                TextColumn::make('student.user.name')
                    ->label('Siswa')
                    ->searchable(),
                TextColumn::make('student.nis')
                    ->label('NIS')
                    ->searchable(),
                TextColumn::make('type')
                    ->label('Jenis')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => Labels::gradeTypes()[$state] ?? $state),
                TextColumn::make('assessment_name')
                    ->label('Penilaian')
                    ->searchable(),
                TextColumn::make('score')
                    ->label('Nilai')
                    ->numeric(decimalPlaces: 2)
                    ->color(fn ($state): string => (float) $state < 60 ? 'danger' : 'success')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label('Jenis')
                    ->options(Labels::gradeTypes()),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Tambah Nilai')
                    ->using(fn (array $data): Grade => Grade::query()->create($data + [
                        'teaching_assignment_id' => $this->assignmentId(),
                    ]))
                    ->successNotificationTitle('Nilai berhasil ditambahkan!'),
                Action::make('export')
                    ->label('Ekspor CSV')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('gray')
                    ->action(function () {
                        /** @var LessonSession $session */
                        $session = $this->getOwnerRecord();
                        $session->loadMissing('schedule.teachingAssignment.subject', 'schedule.teachingAssignment.classRoom');
                        $assignment = $session->schedule->teachingAssignment;

                        return CsvExport::download(
                            'nilai-'.$assignment->classRoom->name.'-'.$assignment->subject->name.'-'.now()->format('Ymd').'.csv',
                            ['NIS', 'Nama', 'Jenis', 'Penilaian', 'Nilai'],
                            Grade::query()
                                ->with('student.user')
                                ->where('teaching_assignment_id', $assignment->getKey())
                                ->get()
                                ->map(fn (Grade $grade): array => [
                                    $grade->student->nis,
                                    $grade->student->user->name,
                                    Labels::gradeTypes()[$grade->type] ?? $grade->type,
                                    $grade->assessment_name,
                                    $grade->score,
                                ]),
                        );
                    }),
            ])
            ->recordActions([
                EditAction::make()
                    ->successNotificationTitle('Nilai berhasil diubah!'),
                DeleteAction::make()
                    ->successNotificationTitle('Nilai berhasil dihapus!'),
            ]);
    }
}
