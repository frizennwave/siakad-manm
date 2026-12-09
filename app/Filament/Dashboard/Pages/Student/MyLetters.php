<?php

namespace App\Filament\Dashboard\Pages\Student;

use App\Filament\Dashboard\Concerns\InteractsWithStudent;
use App\Models\AbsenceLetter;
use App\Support\Labels;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use UnitEnum;

class MyLetters extends Page implements HasTable
{
    use InteractsWithStudent;
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-envelope-open';

    protected static string|UnitEnum|null $navigationGroup = 'Presensi';

    protected static ?string $navigationLabel = 'Surat Izin Saya';

    protected static ?string $title = 'Surat Izin & Sakit Saya';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.dashboard.pages.student.table';

    protected function getHeaderActions(): array
    {
        return [
            Action::make('create')
                ->label('Ajukan Surat')
                ->icon('heroicon-o-plus')
                ->modalHeading('Ajukan surat izin / sakit')
                ->modalDescription('Surat akan diperiksa dan diterbitkan oleh petugas madrasah.')
                ->modalSubmitActionLabel('Ajukan')
                ->schema([
                    Select::make('type')
                        ->label('Jenis')
                        ->options(Labels::letterTypes())
                        ->required(),
                    Textarea::make('reason')
                        ->label('Alasan')
                        ->required()
                        ->rows(4)
                        ->maxLength(1000),
                ])
                ->action(function (array $data): void {
                    AbsenceLetter::query()->create([
                        'student_id' => $this->student()->getKey(),
                        'type' => $data['type'],
                        'reason' => $data['reason'],
                        'status' => 'pending',
                    ]);

                    Notification::make()->success()->title('Surat berhasil diajukan')->send();
                }),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => AbsenceLetter::query()
                ->where('student_id', $this->student()->getKey())
                ->latest())
            ->columns([
                TextColumn::make('created_at')
                    ->label('Diajukan')
                    ->dateTime('d M Y H:i'),
                TextColumn::make('type')
                    ->label('Jenis')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'sick' ? 'warning' : 'info')
                    ->formatStateUsing(fn (string $state): string => Labels::letterTypes()[$state] ?? $state),
                TextColumn::make('reason')
                    ->label('Alasan')
                    ->limit(60)
                    ->wrap(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => Labels::letterColors()[$state] ?? 'gray')
                    ->formatStateUsing(fn (string $state): string => Labels::letterStatuses()[$state] ?? $state),
            ])
            ->recordActions([
                Action::make('print')
                    ->label('Cetak')
                    ->icon('heroicon-o-printer')
                    ->color('gray')
                    ->url(fn (AbsenceLetter $record): string => route('letters.print', $record))
                    ->openUrlInNewTab()
                    ->visible(fn (AbsenceLetter $record): bool => $record->status === 'issued'),
                Action::make('withdraw')
                    ->label('Tarik')
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalDescription('Pengajuan yang belum diproses akan dihapus.')
                    ->visible(fn (AbsenceLetter $record): bool => $record->status === 'pending')
                    ->action(function (AbsenceLetter $record): void {
                        $record->delete();

                        Notification::make()->success()->title('Pengajuan ditarik')->send();
                    }),
            ])
            ->emptyStateHeading('Belum ada pengajuan surat')
            ->emptyStateDescription('Gunakan tombol "Ajukan Surat" jika Anda sakit atau berhalangan hadir.');
    }
}
