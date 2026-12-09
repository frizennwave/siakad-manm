<?php

namespace App\Filament\Dashboard\Resources\LessonSessions;

use App\Filament\Dashboard\Concerns\ScopesToTeacher;
use App\Filament\Dashboard\Resources\LessonSessions\Pages\ListLessonSessions;
use App\Filament\Dashboard\Resources\LessonSessions\Pages\ScanLessonSession;
use App\Filament\Dashboard\Resources\LessonSessions\Pages\ViewLessonSession;
use App\Filament\Dashboard\Resources\LessonSessions\RelationManagers\AttendancesRelationManager;
use App\Filament\Dashboard\Resources\LessonSessions\RelationManagers\GradesRelationManager;
use App\Models\ClassRoom;
use App\Models\LessonSession;
use App\Services\AttendanceScanService;
use App\Support\Labels;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Override;
use UnitEnum;

class LessonSessionResource extends Resource
{
    use ScopesToTeacher;

    protected static ?string $model = LessonSession::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-presentation-chart-bar';

    protected static string|UnitEnum|null $navigationGroup = 'Presensi';

    protected static ?string $navigationLabel = 'Pertemuan';

    protected static ?string $modelLabel = 'Pertemuan';

    protected static ?string $pluralModelLabel = 'Pertemuan';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'id';

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()
            ->with([
                'schedule.teachingAssignment.subject',
                'schedule.teachingAssignment.classRoom',
                'schedule.teachingAssignment.teacher.user',
            ])
            ->withCount('attendances');

        return static::scopeTeachingAssignment($query, 'schedule.teachingAssignment');
    }

    public static function canCreate(): bool
    {
        // Pertemuan dibuat lewat aksi "Generate Pertemuan" dari jadwal.
        return false;
    }

    public static function getRecordTitle(?Model $record): string|Htmlable|null
    {
        if (! $record instanceof LessonSession) {
            return null;
        }

        $record->loadMissing('schedule.teachingAssignment.subject', 'schedule.teachingAssignment.classRoom');
        $assignment = $record->schedule->teachingAssignment;

        return $assignment->subject->name.' — '.$assignment->classRoom->name
            .' · '.$record->session_date->translatedFormat('d F Y');
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columnSpanFull()
                    ->columns(['default' => 1, 'md' => 3])
                    ->schema([
                        TextEntry::make('schedule.teachingAssignment.subject.name')
                            ->label('Mata Pelajaran'),
                        TextEntry::make('schedule.teachingAssignment.classRoom.name')
                            ->label('Kelas'),
                        TextEntry::make('schedule.teachingAssignment.teacher.user.name')
                            ->label('Guru'),
                        TextEntry::make('session_date')
                            ->label('Tanggal')
                            ->date('l, d F Y'),
                        TextEntry::make('start_time')
                            ->label('Jam')
                            ->formatStateUsing(fn (LessonSession $record): string => substr($record->start_time, 0, 5).' - '.substr($record->end_time, 0, 5)),
                        TextEntry::make('status')
                            ->label('Status')
                            ->badge()
                            ->color(fn (string $state): string => match ($state) {
                                'completed' => 'success',
                                'cancelled' => 'danger',
                                default => 'gray',
                            })
                            ->formatStateUsing(fn (string $state): string => Labels::sessionStatuses()[$state] ?? $state),
                        TextEntry::make('cancelled_reason')
                            ->label('Alasan Pembatalan')
                            ->visible(fn (LessonSession $record): bool => filled($record->cancelled_reason))
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->defaultSort('session_date', 'desc')
            ->columns([
                TextColumn::make('session_date')
                    ->label('Tanggal')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('start_time')
                    ->label('Jam')
                    ->formatStateUsing(fn (LessonSession $record): string => substr($record->start_time, 0, 5).' - '.substr($record->end_time, 0, 5)),
                TextColumn::make('schedule.teachingAssignment.subject.name')
                    ->label('Mata Pelajaran')
                    ->searchable(),
                TextColumn::make('schedule.teachingAssignment.classRoom.name')
                    ->label('Kelas')
                    ->searchable(),
                TextColumn::make('schedule.teachingAssignment.teacher.user.name')
                    ->label('Guru')
                    ->searchable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'completed' => 'success',
                        'cancelled' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => Labels::sessionStatuses()[$state] ?? $state),
                TextColumn::make('attendances_count')
                    ->label('Presensi')
                    ->suffix(' siswa'),
            ])
            ->filters([
                Filter::make('today')
                    ->label('Hari ini')
                    ->toggle()
                    ->query(fn (Builder $query): Builder => $query->whereDate('session_date', now()->toDateString())),
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(Labels::sessionStatuses()),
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
                            'schedule.teachingAssignment',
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
                        ->when($data['from'] ?? null, fn (Builder $query, $date): Builder => $query->whereDate('session_date', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $query, $date): Builder => $query->whereDate('session_date', '<=', $date))),
            ])
            ->recordActions([
                ViewAction::make()->label('Detail'),
                Action::make('scan')
                    ->label('Scan')
                    ->icon('heroicon-o-qr-code')
                    ->url(fn (LessonSession $record): string => static::getUrl('scan', ['record' => $record]))
                    ->visible(fn (LessonSession $record): bool => $record->status === 'scheduled'
                        && $record->session_date->isToday()
                        && app(AttendanceScanService::class)->canScanStudents(auth()->user())),
                ActionGroup::make([
                Action::make('cancel')
                    ->label('Batalkan')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (LessonSession $record): bool => $record->status !== 'cancelled'
                        && (auth()->user()?->can('Update:LessonSession') ?? false))
                    ->schema([
                        Textarea::make('cancelled_reason')
                            ->label('Alasan')
                            ->required()
                            ->maxLength(255),
                    ])
                    ->action(function (LessonSession $record, array $data): void {
                        $record->update([
                            'status' => 'cancelled',
                            'cancelled_reason' => $data['cancelled_reason'],
                        ]);

                        Notification::make()->success()->title('Pertemuan dibatalkan')->send();
                    }),
                Action::make('complete')
                    ->label('Tandai Selesai')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (LessonSession $record): bool => $record->status === 'scheduled'
                        && (auth()->user()?->can('Update:LessonSession') ?? false))
                    ->action(function (LessonSession $record): void {
                        $record->update(['status' => 'completed']);

                        Notification::make()->success()->title('Pertemuan ditandai selesai')->send();
                    }),
                Action::make('reopen')
                    ->label('Buka Kembali')
                    ->icon('heroicon-o-arrow-path')
                    ->color('gray')
                    ->requiresConfirmation()
                    ->visible(fn (LessonSession $record): bool => $record->status !== 'scheduled'
                        && (auth()->user()?->can('Update:LessonSession') ?? false))
                    ->action(function (LessonSession $record): void {
                        $record->update(['status' => 'scheduled', 'cancelled_reason' => null]);

                        Notification::make()->success()->title('Pertemuan dibuka kembali')->send();
                    }),
                ]),
            ]);
    }

    #[Override]
    public static function getRelations(): array
    {
        return [
            AttendancesRelationManager::class,
            GradesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLessonSessions::route('/'),
            'view' => ViewLessonSession::route('/{record}'),
            'scan' => ScanLessonSession::route('/{record}/scan'),
        ];
    }
}
