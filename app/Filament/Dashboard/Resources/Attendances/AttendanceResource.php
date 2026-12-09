<?php

namespace App\Filament\Dashboard\Resources\Attendances;

use App\Filament\Dashboard\Concerns\ScopesToTeacher;
use App\Filament\Dashboard\Resources\Attendances\Pages\ManageAttendances;
use App\Models\AbsenceLetter;
use App\Models\Attendance;
use App\Models\ClassRoom;
use App\Support\Labels;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class AttendanceResource extends Resource
{
    use ScopesToTeacher;

    protected static ?string $model = Attendance::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static string|UnitEnum|null $navigationGroup = 'Presensi';

    protected static ?string $navigationLabel = 'Presensi Siswa';

    protected static ?string $modelLabel = 'Presensi Siswa';

    protected static ?string $pluralModelLabel = 'Presensi Siswa';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'id';

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with([
            'student.user',
            'lessonSession.schedule.teachingAssignment.subject',
            'lessonSession.schedule.teachingAssignment.classRoom',
        ]);

        return static::scopeTeachingAssignment($query, 'lessonSession.schedule.teachingAssignment');
    }

    /**
     * Presensi dibuat dari menu Pertemuan (daftar hadir) atau scan QR,
     * bukan dari form manual.
     */
    public static function canCreate(): bool
    {
        return false;
    }

    /**
     * Komponen form status, dipakai juga oleh relation manager Pertemuan.
     *
     * @return array<int, mixed>
     */
    public static function statusComponents(): array
    {
        return [
            Select::make('status')
                ->label('Status')
                ->options(Labels::attendanceStatuses())
                ->required()
                ->live(),
            Select::make('absence_letter_id')
                ->label('Surat Izin/Sakit')
                ->helperText('Opsional. Hanya surat yang sudah diterbitkan.')
                ->options(fn (?Attendance $record): array => $record === null ? [] : AbsenceLetter::query()
                    ->where('student_id', $record->student_id)
                    ->where('status', 'issued')
                    ->get()
                    ->mapWithKeys(fn (AbsenceLetter $letter): array => [
                        $letter->getKey() => (Labels::letterTypes()[$letter->type] ?? $letter->type)
                            .' — '.($letter->issued_at?->format('d M Y') ?? '-'),
                    ])
                    ->all())
                ->visible(fn (Get $get): bool => in_array($get('status'), ['sick', 'permission'], true))
                ->searchable(),
        ];
    }

    /**
     * Rapikan data sebelum disimpan: scan_time hanya relevan untuk "hadir",
     * dan surat hanya untuk sakit/izin.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function normalize(array $data, ?Attendance $record = null): array
    {
        $status = $data['status'] ?? $record?->status;

        if ($status === 'present') {
            $data['scan_time'] = $record?->scan_time ?? now();
            $data['absence_letter_id'] = null;
        } else {
            $data['scan_time'] = null;
        }

        if (! in_array($status, ['sick', 'permission'], true)) {
            $data['absence_letter_id'] = null;
        }

        return $data;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components(static::statusComponents());
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('lessonSession.session_date')
                    ->label('Tanggal')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('student.user.name')
                    ->label('Siswa')
                    ->searchable(),
                TextColumn::make('student.nis')
                    ->label('NIS')
                    ->searchable(),
                TextColumn::make('lessonSession.schedule.teachingAssignment.classRoom.name')
                    ->label('Kelas'),
                TextColumn::make('lessonSession.schedule.teachingAssignment.subject.name')
                    ->label('Mata Pelajaran'),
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
            ->filters(static::filters())
            ->recordActions([
                EditAction::make()
                    ->mutateDataUsing(fn (array $data, Attendance $record): array => static::normalize($data, $record))
                    ->successNotificationTitle('Presensi berhasil diubah!'),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    /**
     * @return array<int, mixed>
     */
    public static function filters(): array
    {
        return [
            SelectFilter::make('status')
                ->label('Status')
                ->options(Labels::attendanceStatuses()),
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
                        'lessonSession.schedule.teachingAssignment',
                        fn (Builder $inner): Builder => $inner->where('class_room_id', $value)
                    )
                )),
            Filter::make('session_date')
                ->label('Tanggal')
                ->schema([
                    DatePicker::make('from')->label('Dari'),
                    DatePicker::make('until')->label('Sampai'),
                ])
                ->query(fn (Builder $query, array $data): Builder => $query
                    ->when(
                        $data['from'] ?? null,
                        fn (Builder $query, $date): Builder => $query->whereHas(
                            'lessonSession',
                            fn (Builder $inner): Builder => $inner->whereDate('session_date', '>=', $date)
                        )
                    )
                    ->when(
                        $data['until'] ?? null,
                        fn (Builder $query, $date): Builder => $query->whereHas(
                            'lessonSession',
                            fn (Builder $inner): Builder => $inner->whereDate('session_date', '<=', $date)
                        )
                    )),
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageAttendances::route('/'),
        ];
    }
}
