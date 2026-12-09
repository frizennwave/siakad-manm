<?php

namespace App\Filament\Dashboard\Pages\Teacher;

use App\Models\TeacherAttendance;
use App\Services\QrImage;
use App\Services\QrTokenService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use UnitEnum;

/**
 * Kartu QR guru & tendik, dipindai admin untuk presensi harian.
 */
class TeacherQrCard extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-qr-code';

    protected static string|UnitEnum|null $navigationGroup = 'Presensi';

    protected static ?string $navigationLabel = 'Kartu QR Saya';

    protected static ?string $title = 'Kartu QR Saya';

    protected static ?int $navigationSort = 5;

    protected string $view = 'filament.dashboard.pages.student.qr-card';

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null
            && $user->hasAnyRole(['teacher', 'admin'])
            && $user->teacher !== null;
    }

    /**
     * @return array{name: string, label: string, number: string, subtitle: string, qr: string, status: array{text: string, tone: string}|null, hint: string}
     */
    public function card(): array
    {
        $teacher = auth()->user()->teacher;
        $token = app(QrTokenService::class)->ensureForTeacher($teacher)->token;

        $today = TeacherAttendance::query()
            ->where('teacher_id', $teacher->getKey())
            ->whereDate('date', now()->toDateString())
            ->first();

        return [
            'name' => $teacher->user->name,
            'label' => 'NIP',
            'number' => $teacher->nip ?: '-',
            'subtitle' => $teacher->position,
            'qr' => app(QrImage::class)->dataUri($token),
            'status' => $today
                ? [
                    'text' => ($today->status === 'late' ? 'Terlambat' : 'Hadir').' hari ini pukul '.substr($today->scan_time, 0, 5),
                    'tone' => $today->status === 'late' ? 'warning' : 'success',
                ]
                : ['text' => 'Presensi hari ini belum dipindai', 'tone' => 'gray'],
            'hint' => 'Tunjukkan kode ini kepada petugas presensi (admin) setiap hari kerja. Jangan bagikan kepada orang lain.',
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('print')
                ->label('Cetak Kartu')
                ->icon('heroicon-o-printer')
                ->color('gray')
                ->url(fn (): string => route('cards.teachers', ['ids' => auth()->user()->teacher->getKey()]))
                ->openUrlInNewTab(),
        ];
    }
}
