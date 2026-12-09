<?php

namespace App\Filament\Dashboard\Resources\AbsenceLetters\Pages;

use App\Filament\Dashboard\Resources\AbsenceLetters\AbsenceLetterResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageAbsenceLetters extends ManageRecords
{
    protected static string $resource = AbsenceLetterResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tambah Surat')
                ->mutateDataUsing(fn (array $data): array => $data + ['status' => 'pending'])
                ->successNotificationTitle('Surat berhasil ditambahkan!'),
        ];
    }
}
