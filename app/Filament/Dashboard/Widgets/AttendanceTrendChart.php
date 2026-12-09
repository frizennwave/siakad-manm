<?php

namespace App\Filament\Dashboard\Widgets;

use App\Models\Attendance;
use App\Support\Labels;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

class AttendanceTrendChart extends ChartWidget
{
    protected static ?int $sort = 30;

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '280px';

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user !== null
            && ($user->hasRole('admin') || ($user->hasRole('teacher') && $user->teacher !== null));
    }

    public function getHeading(): ?string
    {
        return static::isTeacherView() ? 'Presensi Siswa di Kelas Saya (7 Hari Terakhir)' : 'Presensi Siswa 7 Hari Terakhir';
    }

    /** Guru (non-admin) hanya melihat presensi dari penugasan mengajarnya sendiri. */
    private static function isTeacherView(): bool
    {
        $user = auth()->user();

        return $user !== null && ! $user->hasRole('admin') && $user->hasRole('teacher');
    }

    protected function getType(): string
    {
        return 'bar';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getData(): array
    {
        $days = collect(range(6, 0))->map(fn (int $ago): Carbon => now()->subDays($ago)->startOfDay());

        $rows = Attendance::query()
            ->join('lesson_sessions', 'lesson_sessions.id', '=', 'attendances.lesson_session_id')
            ->when(static::isTeacherView(), fn ($query) => $query->whereHas(
                'lessonSession.schedule.teachingAssignment',
                fn ($inner) => $inner->where('teacher_id', (int) (auth()->user()->teacher?->getKey() ?? 0))
            ))
            ->whereBetween('lesson_sessions.session_date', [
                $days->first()->toDateString(),
                $days->last()->toDateString(),
            ])
            ->selectRaw('lesson_sessions.session_date as day, attendances.status as status, count(*) as total')
            ->groupBy('lesson_sessions.session_date', 'attendances.status')
            ->get();

        $colors = [
            'present' => '#22c55e',
            'sick' => '#f59e0b',
            'permission' => '#3b82f6',
            'absent' => '#ef4444',
        ];

        $datasets = [];

        foreach (Labels::attendanceStatuses() as $status => $label) {
            $datasets[] = [
                'label' => $label,
                'backgroundColor' => $colors[$status],
                'data' => $days->map(fn (Carbon $day): int => (int) $rows
                    ->first(fn ($row): bool => Carbon::parse($row->day)->isSameDay($day) && $row->status === $status)
                    ?->total ?? 0)->all(),
            ];
        }

        return [
            'datasets' => $datasets,
            'labels' => $days->map(fn (Carbon $day): string => $day->translatedFormat('d M'))->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getOptions(): array
    {
        return [
            'plugins' => ['legend' => ['position' => 'bottom']],
            'scales' => ['y' => ['ticks' => ['precision' => 0]]],
        ];
    }
}
