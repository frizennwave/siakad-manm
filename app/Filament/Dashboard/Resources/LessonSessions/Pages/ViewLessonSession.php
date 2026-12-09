<?php

namespace App\Filament\Dashboard\Resources\LessonSessions\Pages;

use App\Filament\Dashboard\Resources\LessonSessions\LessonSessionResource;
use App\Services\AttendanceScanService;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Contracts\Support\Htmlable;

class ViewLessonSession extends ViewRecord
{
    protected static string $resource = LessonSessionResource::class;

    public function getTitle(): string|Htmlable
    {
        return LessonSessionResource::getRecordTitle($this->getRecord()) ?? 'Pertemuan';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('scan')
                ->label('Scan Presensi')
                ->icon('heroicon-o-qr-code')
                ->url(fn (): string => LessonSessionResource::getUrl('scan', ['record' => $this->getRecord()]))
                ->visible(fn (): bool => $this->getRecord()->status === 'scheduled'
                    && app(AttendanceScanService::class)->canScanStudents(auth()->user())),
        ];
    }
}
