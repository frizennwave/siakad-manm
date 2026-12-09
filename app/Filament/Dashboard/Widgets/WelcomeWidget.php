<?php

namespace App\Filament\Dashboard\Widgets;

use App\Filament\Dashboard\Pages\ScanTeacherAttendance;
use App\Filament\Dashboard\Resources\AbsenceLetters\AbsenceLetterResource;
use App\Filament\Dashboard\Resources\LessonSessions\LessonSessionResource;
use App\Models\AbsenceLetter;
use App\Filament\Dashboard\Pages\Student\MyAttendance;
use App\Filament\Dashboard\Pages\Student\MyGrades;
use App\Filament\Dashboard\Pages\Student\MyQrCard;
use App\Filament\Dashboard\Pages\Teacher\TeacherQrCard;
use App\Filament\Dashboard\Resources\Schedules\ScheduleResource;
use App\Filament\Dashboard\Pages\Student\MySchedule;
use App\Models\LessonSession;
use App\Services\StudentPortal;
use Filament\Widgets\Widget;

class WelcomeWidget extends Widget
{
    protected static ?int $sort = -10;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.dashboard.widgets.welcome';

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $user = auth()->user();
        $isAdmin = $user?->hasRole('admin') ?? false;

        $hour = (int) now()->format('G');
        $greeting = match (true) {
            $hour < 11 => 'Selamat pagi',
            $hour < 15 => 'Selamat siang',
            $hour < 18 => 'Selamat sore',
            default => 'Selamat malam',
        };

        if (! $isAdmin && $user?->hasRole('student') && $user->student !== null) {
            return $this->studentViewData($greeting);
        }

        $sessionsToday = LessonSession::query()
            ->whereDate('session_date', now()->toDateString())
            ->when(! $isAdmin, fn ($query) => $query->whereHas(
                'schedule.teachingAssignment',
                fn ($inner) => $inner->where('teacher_id', (int) ($user?->teacher?->getKey() ?? 0))
            ))
            ->count();

        $links = [];

        if (LessonSessionResource::canViewAny()) {
            $links[] = [
                'label' => 'Pertemuan hari ini',
                'url' => LessonSessionResource::getUrl('index', ['filters' => ['today' => ['isActive' => true]]]),
                'badge' => $sessionsToday,
            ];
        }

        if (! $isAdmin && ScheduleResource::canViewAny()) {
            $links[] = [
                'label' => 'Jadwal mengajar',
                'url' => ScheduleResource::getUrl('index'),
                'badge' => null,
            ];
        }

        if ($user?->teacher !== null && TeacherQrCard::canAccess()) {
            $links[] = [
                'label' => 'Kartu QR saya',
                'url' => TeacherQrCard::getUrl(),
                'badge' => null,
            ];
        }

        if ($isAdmin) {
            $links[] = [
                'label' => 'Scan presensi guru',
                'url' => ScanTeacherAttendance::getUrl(),
                'badge' => null,
            ];

            if (AbsenceLetterResource::canViewAny()) {
                $links[] = [
                    'label' => 'Verifikasi surat izin',
                    'url' => AbsenceLetterResource::getUrl('index'),
                    'badge' => AbsenceLetter::query()->where('status', 'pending')->count(),
                ];
            }
        }

        return [
            'greeting' => $greeting,
            'name' => $user?->name,
            'date' => now()->translatedFormat('l, d F Y'),
            'subtitle' => $isAdmin
                ? 'Ringkasan data madrasah hari ini.'
                : ($sessionsToday > 0
                    ? "Anda memiliki {$sessionsToday} pertemuan hari ini."
                    : 'Tidak ada pertemuan terjadwal hari ini.'),
            'links' => $links,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function studentViewData(string $greeting): array
    {
        $user = auth()->user();
        $student = $user->student;
        $classRoom = app(StudentPortal::class)->classRoom($student);

        return [
            'greeting' => $greeting,
            'name' => $user->name,
            'date' => now()->translatedFormat('l, d F Y'),
            'subtitle' => $classRoom
                ? "Kelas {$classRoom->name} · NIS {$student->nis}"
                : 'Anda belum terdaftar di kelas aktif. Hubungi admin madrasah.',
            'links' => [
                ['label' => 'Jadwal saya', 'url' => MySchedule::getUrl(), 'badge' => null],
                ['label' => 'Presensi saya', 'url' => MyAttendance::getUrl(), 'badge' => null],
                ['label' => 'Nilai saya', 'url' => MyGrades::getUrl(), 'badge' => null],
                ['label' => 'Kartu QR saya', 'url' => MyQrCard::getUrl(), 'badge' => null],
            ],
        ];
    }
}
