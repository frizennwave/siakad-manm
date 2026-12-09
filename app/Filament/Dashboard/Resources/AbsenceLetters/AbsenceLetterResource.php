<?php

namespace App\Filament\Dashboard\Resources\AbsenceLetters;

use App\Filament\Dashboard\Resources\AbsenceLetters\Pages\ManageAbsenceLetters;
use App\Models\AbsenceLetter;
use App\Models\Student;
use App\Services\QrTokenService;
use App\Support\Labels;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class AbsenceLetterResource extends Resource
{
    protected static ?string $model = AbsenceLetter::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-envelope-open';

    protected static string|UnitEnum|null $navigationGroup = 'Presensi';

    protected static ?string $navigationLabel = 'Surat Izin & Sakit';

    protected static ?string $modelLabel = 'Surat Izin/Sakit';

    protected static ?string $pluralModelLabel = 'Surat Izin & Sakit';

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'id';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['student.user', 'verifiedBy']);
    }

    public static function getNavigationBadge(): ?string
    {
        $pending = AbsenceLetter::query()->where('status', 'pending')->count();

        return $pending > 0 ? (string) $pending : null;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('student_id')
                    ->label('Siswa')
                    ->options(fn (): array => Student::query()
                        ->with('user')
                        ->get()
                        ->mapWithKeys(fn (Student $student): array => [
                            $student->getKey() => $student->user->name.' ('.$student->nis.')',
                        ])
                        ->sort()
                        ->all())
                    ->searchable()
                    ->required(),
                Select::make('type')
                    ->label('Jenis')
                    ->options(Labels::letterTypes())
                    ->required(),
                Textarea::make('reason')
                    ->label('Alasan')
                    ->required()
                    ->rows(4)
                    ->maxLength(1000)
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label('Diajukan')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
                TextColumn::make('student.user.name')
                    ->label('Siswa')
                    ->searchable(),
                TextColumn::make('student.nis')
                    ->label('NIS')
                    ->searchable(),
                TextColumn::make('type')
                    ->label('Jenis')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'sick' ? 'warning' : 'info')
                    ->formatStateUsing(fn (string $state): string => Labels::letterTypes()[$state] ?? $state),
                TextColumn::make('reason')
                    ->label('Alasan')
                    ->limit(40)
                    ->tooltip(fn (AbsenceLetter $record): string => $record->reason),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => Labels::letterColors()[$state] ?? 'gray')
                    ->formatStateUsing(fn (string $state): string => Labels::letterStatuses()[$state] ?? $state),
                TextColumn::make('verifiedBy.name')
                    ->label('Diverifikasi Oleh')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('issued_at')
                    ->label('Diterbitkan')
                    ->dateTime('d M Y H:i')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(Labels::letterStatuses()),
                SelectFilter::make('type')
                    ->label('Jenis')
                    ->options(Labels::letterTypes()),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label('Setujui')
                    ->icon('heroicon-o-check')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (AbsenceLetter $record): bool => $record->status === 'pending' && static::canVerify())
                    ->action(function (AbsenceLetter $record): void {
                        $record->update([
                            'status' => 'approved',
                            'verified_by' => auth()->id(),
                            'verified_at' => now(),
                        ]);

                        Notification::make()->success()->title('Surat disetujui')->send();
                    }),
                Action::make('reject')
                    ->label('Tolak')
                    ->icon('heroicon-o-x-mark')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (AbsenceLetter $record): bool => $record->status === 'pending' && static::canVerify())
                    ->action(function (AbsenceLetter $record): void {
                        $record->update([
                            'status' => 'rejected',
                            'verified_by' => auth()->id(),
                            'verified_at' => now(),
                        ]);

                        Notification::make()->warning()->title('Surat ditolak')->send();
                    }),
                Action::make('issue')
                    ->label('Terbitkan')
                    ->icon('heroicon-o-qr-code')
                    ->color('primary')
                    ->requiresConfirmation()
                    ->modalDescription('Surat akan diberi kode QR unik yang dapat diverifikasi.')
                    ->visible(fn (AbsenceLetter $record): bool => $record->status === 'approved' && static::canVerify())
                    ->action(function (AbsenceLetter $record): void {
                        $record->update([
                            'status' => 'issued',
                            'qr_token' => app(QrTokenService::class)->make('abs'),
                            'issued_at' => now(),
                        ]);

                        Notification::make()->success()->title('Surat diterbitkan')->send();
                    }),
                Action::make('print')
                    ->label('Cetak')
                    ->icon('heroicon-o-printer')
                    ->color('gray')
                    ->url(fn (AbsenceLetter $record): string => route('letters.print', $record))
                    ->openUrlInNewTab()
                    ->visible(fn (AbsenceLetter $record): bool => $record->status === 'issued'),
                EditAction::make()
                    ->visible(fn (AbsenceLetter $record): bool => $record->status === 'pending')
                    ->successNotificationTitle('Surat berhasil diubah!'),
                DeleteAction::make()
                    ->successNotificationTitle('Surat berhasil dihapus!'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    protected static function canVerify(): bool
    {
        return auth()->user()?->can('Update:AbsenceLetter') ?? false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageAbsenceLetters::route('/'),
        ];
    }
}
