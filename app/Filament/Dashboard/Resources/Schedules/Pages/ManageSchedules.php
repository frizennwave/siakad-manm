<?php

namespace App\Filament\Dashboard\Resources\Schedules\Pages;

use App\Filament\Dashboard\Resources\Schedules\ScheduleResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageSchedules extends ManageRecords
{
    protected static string $resource = ScheduleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tambah Jadwal')
                ->before(function (CreateAction $action, array $data): void {
                    ScheduleResource::haltOnConflict($action, $data);
                })
                ->successNotificationTitle('Jadwal berhasil ditambahkan!'),
        ];
    }
}
