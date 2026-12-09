<?php

namespace App\Filament\Dashboard\Resources\Grades;

use App\Filament\Dashboard\Concerns\ScopesToTeacher;
use App\Filament\Dashboard\Resources\Grades\Pages\ManageGrades;
use App\Models\Grade;
use App\Models\Student;
use App\Models\TeachingAssignment;
use App\Support\Labels;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use UnitEnum;

class GradeResource extends Resource
{
    use ScopesToTeacher;

    protected static ?string $model = Grade::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar';

    protected static string|UnitEnum|null $navigationGroup = 'Penilaian';

    protected static ?string $navigationLabel = 'Nilai';

    protected static ?string $modelLabel = 'Nilai';

    protected static ?string $pluralModelLabel = 'Nilai';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'assessment_name';

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with([
            'student.user',
            'teachingAssignment.subject',
            'teachingAssignment.classRoom',
        ]);

        return static::scopeTeachingAssignment($query, 'teachingAssignment');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('teaching_assignment_id')
                    ->label('Mata Pelajaran & Kelas')
                    ->helperText('Hanya penugasan pada tahun ajaran aktif.')
                    ->options(fn (): array => Labels::teachingAssignmentOptions())
                    ->searchable()
                    ->required()
                    ->live()
                    ->afterStateUpdated(fn (Set $set) => $set('student_id', null))
                    ->columnSpanFull(),
                Select::make('student_id')
                    ->label('Siswa')
                    ->helperText('Siswa yang aktif di kelas penugasan tersebut.')
                    ->options(function (Get $get, ?Grade $record): array {
                        $assignment = TeachingAssignment::query()->find($get('teaching_assignment_id'));

                        $students = Student::query()
                            ->with('user')
                            ->where(function (Builder $query) use ($assignment, $record): void {
                                if ($assignment !== null) {
                                    $query->whereHas(
                                        'enrollments',
                                        fn (Builder $inner): Builder => $inner
                                            ->where('class_room_id', $assignment->class_room_id)
                                            ->where('status', 'active')
                                    );
                                } else {
                                    $query->whereRaw('1 = 0');
                                }

                                if ($record !== null) {
                                    $query->orWhere('id', $record->student_id);
                                }
                            })
                            ->get();

                        return $students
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
                            ->where('teaching_assignment_id', $get('teaching_assignment_id'))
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

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('assessment_name')
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('student.user.name')
                    ->label('Siswa')
                    ->searchable(),
                TextColumn::make('student.nis')
                    ->label('NIS')
                    ->searchable(),
                TextColumn::make('teachingAssignment.subject.name')
                    ->label('Mata Pelajaran')
                    ->searchable(),
                TextColumn::make('teachingAssignment.classRoom.name')
                    ->label('Kelas')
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
                SelectFilter::make('teaching_assignment_id')
                    ->label('Mata Pelajaran & Kelas')
                    ->options(fn (): array => Labels::teachingAssignmentOptions())
                    ->searchable(),
            ])
            ->recordActions([
                EditAction::make()
                    ->successNotificationTitle('Nilai berhasil diubah!'),
                DeleteAction::make()
                    ->successNotificationTitle('Nilai berhasil dihapus!'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageGrades::route('/'),
        ];
    }
}
