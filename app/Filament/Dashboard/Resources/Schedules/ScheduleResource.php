<?php

namespace App\Filament\Dashboard\Resources\Schedules;

use App\Filament\Dashboard\Concerns\ScopesToTeacher;
use App\Filament\Dashboard\Resources\Schedules\Pages\ManageSchedules;
use App\Models\ClassRoom;
use App\Models\Schedule;
use App\Models\Teacher;
use App\Support\Labels;
use BackedEnum;
use Closure;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TimePicker;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class ScheduleResource extends Resource
{
    use ScopesToTeacher;

    protected static ?string $model = Schedule::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clock';

    protected static string|UnitEnum|null $navigationGroup = 'Akademik';

    protected static ?string $navigationLabel = 'Jadwal Pelajaran';

    protected static ?string $modelLabel = 'Jadwal';

    protected static ?string $pluralModelLabel = 'Jadwal Pelajaran';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'id';

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with([
            'teachingAssignment.subject',
            'teachingAssignment.classRoom.academic_year',
            'teachingAssignment.teacher.user',
        ]);

        return static::scopeTeachingAssignment($query, 'teachingAssignment');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('teaching_assignment_id')
                    ->label('Penugasan Mengajar')
                    ->helperText('Hanya penugasan pada tahun ajaran aktif.')
                    ->options(fn (): array => Labels::teachingAssignmentOptions())
                    ->searchable()
                    ->required()
                    ->columnSpanFull(),
                Select::make('day_of_week')
                    ->label('Hari')
                    ->options(Labels::days())
                    ->required(),
                TimePicker::make('start_time')
                    ->label('Jam Mulai')
                    ->seconds(false)
                    ->required()
                    ->live(),
                TimePicker::make('end_time')
                    ->label('Jam Selesai')
                    ->seconds(false)
                    ->required()
                    ->rule(fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                        $start = $get('start_time');

                        if ($start && $value && strtotime((string) $value) <= strtotime((string) $start)) {
                            $fail('Jam selesai harus setelah jam mulai.');
                        }
                    }),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->defaultSort('day_of_week')
            ->columns([
                TextColumn::make('day_of_week')
                    ->label('Hari')
                    ->formatStateUsing(fn ($state): string => Labels::days()[(int) $state] ?? '-')
                    ->sortable(),
                TextColumn::make('start_time')
                    ->label('Jam')
                    ->formatStateUsing(fn (Schedule $record): string => substr($record->start_time, 0, 5).' - '.substr($record->end_time, 0, 5))
                    ->sortable(),
                TextColumn::make('teachingAssignment.subject.name')
                    ->label('Mata Pelajaran')
                    ->searchable(),
                TextColumn::make('teachingAssignment.classRoom.name')
                    ->label('Kelas')
                    ->searchable(),
                TextColumn::make('teachingAssignment.teacher.user.name')
                    ->label('Guru')
                    ->searchable(),
                TextColumn::make('teachingAssignment.semester')
                    ->label('Semester')
                    ->formatStateUsing(fn ($state): string => 'Semester '.$state),
            ])
            ->filters([
                SelectFilter::make('day_of_week')
                    ->label('Hari')
                    ->options(Labels::days()),
                SelectFilter::make('class_room_id')
                    ->label('Kelas')
                    ->options(fn (): array => ClassRoom::query()
                        ->whereHas('academic_year', fn ($query) => $query->where('status', true))
                        ->orderBy('name')
                        ->pluck('name', 'id')
                        ->all())
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        $data['value'] ?? null,
                        fn (Builder $query, $value): Builder => $query->whereHas(
                            'teachingAssignment',
                            fn (Builder $inner): Builder => $inner->where('class_room_id', $value)
                        )
                    )),
                SelectFilter::make('teacher_id')
                    ->label('Guru')
                    ->options(fn (): array => Teacher::query()
                        ->with('user')
                        ->get()
                        ->mapWithKeys(fn (Teacher $teacher): array => [$teacher->getKey() => $teacher->user->name])
                        ->all())
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        $data['value'] ?? null,
                        fn (Builder $query, $value): Builder => $query->whereHas(
                            'teachingAssignment',
                            fn (Builder $inner): Builder => $inner->where('teacher_id', $value)
                        )
                    )),
            ])
            ->recordActions([
                EditAction::make()
                    ->before(function (EditAction $action, Schedule $record, array $data): void {
                        static::haltOnConflict($action, $data, $record->getKey());
                    })
                    ->successNotificationTitle('Jadwal berhasil diubah!'),
                DeleteAction::make()
                    ->successNotificationTitle('Jadwal berhasil dihapus!'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    /**
     * Hentikan aksi simpan jika jadwal bentrok dengan jadwal guru/kelas lain.
     *
     * @param  array<string, mixed>  $data
     */
    public static function haltOnConflict(object $action, array $data, ?int $ignoreId = null): void
    {
        $conflict = Schedule::findConflict(
            (int) $data['teaching_assignment_id'],
            (int) $data['day_of_week'],
            (string) $data['start_time'],
            (string) $data['end_time'],
            $ignoreId,
        );

        if ($conflict === null) {
            return;
        }

        Notification::make()
            ->danger()
            ->title('Jadwal bentrok')
            ->body(sprintf(
                'Bentrok dengan %s (%s, %s - %s) milik %s.',
                $conflict->teachingAssignment->subject->name,
                Labels::days()[$conflict->day_of_week] ?? '-',
                substr($conflict->start_time, 0, 5),
                substr($conflict->end_time, 0, 5),
                $conflict->teachingAssignment->teacher->user->name,
            ))
            ->send();

        $action->halt();
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageSchedules::route('/'),
        ];
    }
}
