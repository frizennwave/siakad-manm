<?php

namespace App\Filament\Dashboard\Widgets;

use App\Filament\Dashboard\Resources\AbsenceLetters\AbsenceLetterResource;
use App\Models\AbsenceLetter;
use App\Support\Labels;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class PendingAbsenceLetters extends TableWidget
{
    protected static ?int $sort = 40;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return auth()->user()?->hasRole('admin') ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Surat Izin/Sakit Menunggu Verifikasi')
            ->query(fn () => AbsenceLetter::query()
                ->with('student.user')
                ->where('status', 'pending')
                ->latest())
            ->columns([
                TextColumn::make('created_at')
                    ->label('Diajukan')
                    ->dateTime('d M Y H:i'),
                TextColumn::make('student.user.name')
                    ->label('Siswa'),
                TextColumn::make('type')
                    ->label('Jenis')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => Labels::letterTypes()[$state] ?? $state),
                TextColumn::make('reason')
                    ->label('Alasan')
                    ->limit(60),
            ])
            ->recordUrl(fn (): string => AbsenceLetterResource::getUrl('index'))
            ->paginated([5])
            ->emptyStateHeading('Tidak ada surat yang menunggu');
    }
}
