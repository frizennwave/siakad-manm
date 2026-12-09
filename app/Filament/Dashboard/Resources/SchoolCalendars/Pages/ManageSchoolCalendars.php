<?php

namespace App\Filament\Dashboard\Resources\SchoolCalendars\Pages;

use App\Filament\Dashboard\Resources\SchoolCalendars\SchoolCalendarResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageSchoolCalendars extends ManageRecords
{
    protected static string $resource = SchoolCalendarResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tambah Hari Libur')
                ->successNotificationTitle('Hari libur berhasil ditambahkan!'),
        ];
    }
}
