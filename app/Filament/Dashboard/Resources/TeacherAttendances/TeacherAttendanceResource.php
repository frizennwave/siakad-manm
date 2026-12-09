<?php

namespace App\Filament\Dashboard\Resources\TeacherAttendances;

use App\Filament\Dashboard\Resources\TeacherAttendances\Pages\ManageTeacherAttendances;
use App\Models\Teacher;
use App\Models\TeacherAttendance;
use App\Support\Labels;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class TeacherAttendanceResource extends Resource
{
    protected static ?string $model = TeacherAttendance::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-identification';

    protected static string|UnitEnum|null $navigationGroup = 'Presensi';

    protected static ?string $navigationLabel = 'Presensi Guru & Tendik';

    protected static ?string $modelLabel = 'Presensi Guru';

    protected static ?string $pluralModelLabel = 'Presensi Guru & Tendik';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'id';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('teacher.user');
    }

    /**
     * Presensi guru hanya tercatat lewat scan admin (menu "Scan Presensi Guru").
     * Data di sini tidak dapat ditambah, diubah, atau dihapus.
     */
    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->defaultSort('date', 'desc')
            ->columns([
                TextColumn::make('date')
                    ->label('Tanggal')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('teacher.user.name')
                    ->label('Nama')
                    ->searchable(),
                TextColumn::make('teacher.position')
                    ->label('Jabatan')
                    ->toggleable(),
                TextColumn::make('scan_time')
                    ->label('Jam Masuk')
                    ->formatStateUsing(fn (?string $state): string => $state ? substr($state, 0, 5) : '-'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'late' ? 'warning' : 'success')
                    ->formatStateUsing(fn (string $state): string => Labels::teacherAttendanceStatuses()[$state] ?? $state),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(Labels::teacherAttendanceStatuses()),
                SelectFilter::make('teacher_id')
                    ->label('Guru / Tendik')
                    ->options(fn (): array => Teacher::query()
                        ->with('user')
                        ->get()
                        ->mapWithKeys(fn (Teacher $teacher): array => [$teacher->getKey() => $teacher->user->name])
                        ->sort()
                        ->all())
                    ->searchable(),
                Filter::make('date')
                    ->label('Tanggal')
                    ->schema([
                        DatePicker::make('from')->label('Dari'),
                        DatePicker::make('until')->label('Sampai'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $query, $date): Builder => $query->whereDate('date', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $query, $date): Builder => $query->whereDate('date', '<=', $date))),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageTeacherAttendances::route('/'),
        ];
    }
}
