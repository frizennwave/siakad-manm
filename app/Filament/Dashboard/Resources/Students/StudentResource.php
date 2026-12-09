<?php

namespace App\Filament\Dashboard\Resources\Students;

use App\Filament\Dashboard\Resources\Students\Pages\ManageStudents;
use App\Filament\Dashboard\Resources\Students\Pages\ViewStudent;
use App\Filament\Dashboard\Resources\Students\RelationManagers\EnrollmentsRelationManager;
use App\Models\Student;
use BackedEnum;
use App\Services\QrTokenService;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Override;
use UnitEnum;

class StudentResource extends Resource
{
    protected static ?string $model = Student::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-academic-cap';

    protected static string|UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?string $navigationLabel = 'Siswa';

    protected static ?int $navigationSort = 5;

    protected static ?string $recordTitleAttribute = 'user.name';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nama')
                    ->required()
                    ->maxLength(255)
                    ->formatStateUsing(fn (?Student $record): ?string => $record?->user?->name),
                TextInput::make('email')
                    ->label('Email')
                    ->email()
                    ->required()
                    ->rules(function (?Student $record): array {
                        return [
                            Rule::unique('users', 'email')
                                ->ignore($record?->user_id),
                        ];
                    })
                    ->maxLength(255)
                    ->formatStateUsing(fn (?Student $record): ?string => $record?->user?->email),
                TextInput::make('password')
                    ->label('Password')
                    ->password()
                    ->required()
                    ->hiddenOn('edit')
                    ->maxLength(255),
                TextInput::make('nis')
                    ->label('NIS')
                    ->required()
                    ->unique('students', 'nis', ignoreRecord: true)
                    ->maxLength(30),
                Select::make('gender')
                    ->label('Jenis Kelamin')
                    ->options([
                        'laki-laki' => 'Laki-Laki',
                        'perempuan' => 'Perempuan',
                    ]),
                Textarea::make('address')
                    ->label('Alamat')
                    ->rows(3)
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('user.name')
            ->columns([
                TextColumn::make('user.name')
                    ->label('Nama')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('nis')
                    ->label('NIS')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('user.email')
                    ->label('Email'),
                TextColumn::make('gender')
                    ->label('Jenis Kelamin')
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'laki-laki' => 'Laki-Laki',
                        'perempuan' => 'Perempuan',
                        default => '-',
                    }),
                TextColumn::make('address')
                    ->label('Alamat'),
                TextColumn::make('user.email_verified_at')
                    ->label('Verifikasi Email')
                    ->dateTime('d M Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d M Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                Action::make('card')
                    ->label('Kartu QR')
                    ->icon('heroicon-o-qr-code')
                    ->color('gray')
                    ->url(fn (Student $record): string => route('cards.students', ['ids' => $record->getKey()]))
                    ->openUrlInNewTab(),
                Action::make('regenerateQr')
                    ->label('Reset QR')
                    ->icon('heroicon-o-arrow-path')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalDescription('QR lama tidak akan berlaku lagi. Kartu siswa perlu dicetak ulang.')
                    ->action(function (Student $record): void {
                        app(QrTokenService::class)->regenerateForStudent($record);

                        Notification::make()->success()->title('QR siswa berhasil direset')->send();
                    }),
                EditAction::make()
                    ->using(function (Student $record, array $data): Student {
                        return DB::transaction(function () use ($record, $data): Student {
                            $user = $record->user;

                            $emailChanged = strcasecmp($user->email, $data['email']) !== 0;

                            $user->update([
                                'name' => $data['name'],
                                'email' => $data['email'],
                                'email_verified_at' => $emailChanged ? null : $user->email_verified_at,
                            ]);

                            $record->update([
                                'nis' => $data['nis'],
                                'gender' => $data['gender'] ?? null,
                                'address' => $data['address'] ?? null,
                            ]);

                            if ($emailChanged) {
                                DB::afterCommit(function () use ($user): void {
                                    $user->sendEmailVerificationNotification();
                                });
                            }

                            return $record;
                        });
                    })
                    ->successNotificationTitle('Data siswa berhasil diubah!'),
                DeleteAction::make()
                    ->successNotificationTitle('Data siswa berhasil dihapus!'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('printCards')
                        ->label('Cetak Kartu QR')
                        ->icon('heroicon-o-printer')
                        ->action(fn (Collection $records) => redirect()->route('cards.students', [
                            'ids' => $records->pluck('id')->implode(','),
                        ])),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageStudents::route('/'),
            'view' => ViewStudent::route('/{record}'),
        ];
    }

    #[Override]
    public static function getRelations(): array
    {
        return [
            EnrollmentsRelationManager::class,
        ];
    }
}
