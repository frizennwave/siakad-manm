<?php

namespace App\Filament\Dashboard\Pages\Student;

use App\Filament\Dashboard\Concerns\InteractsWithStudent;
use App\Services\QrImage;
use App\Services\QrTokenService;
use App\Services\StudentPortal;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use UnitEnum;

class MyQrCard extends Page
{
    use InteractsWithStudent;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-qr-code';

    protected static string|UnitEnum|null $navigationGroup = 'Presensi';

    protected static ?string $navigationLabel = 'Kartu QR Saya';

    protected static ?string $title = 'Kartu QR Saya';

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.dashboard.pages.student.qr-card';

    /**
     * @return array{name: string, label: string, number: string, subtitle: string, qr: string, status: null, hint: string}
     */
    public function card(): array
    {
        $student = $this->student();
        $token = app(QrTokenService::class)->ensureForStudent($student)->token;
        $classRoom = app(StudentPortal::class)->classRoom($student);

        return [
            'name' => $student->user->name,
            'label' => 'NIS',
            'number' => $student->nis,
            'subtitle' => $classRoom ? 'Kelas '.$classRoom->name : 'Belum ada kelas aktif',
            'qr' => app(QrImage::class)->dataUri($token),
            'status' => null,
            'hint' => 'Tunjukkan kode ini kepada guru untuk dipindai saat presensi. Jangan bagikan kepada orang lain.',
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('print')
                ->label('Cetak Kartu')
                ->icon('heroicon-o-printer')
                ->color('gray')
                ->url(fn (): string => route('cards.students', ['ids' => $this->student()->getKey()]))
                ->openUrlInNewTab(),
        ];
    }
}
