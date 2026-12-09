<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\ClassRoom;
use App\Models\Student;
use App\Models\StudentEnrollment;
use Illuminate\Database\Eloquent\Builder;

/**
 * Data ringkas untuk portal siswa di dashboard.
 */
class StudentPortal
{
    public function activeEnrollment(Student $student): ?StudentEnrollment
    {
        return StudentEnrollment::query()
            ->with('classRoom.academic_year')
            ->where('student_id', $student->getKey())
            ->where('status', 'active')
            ->latest('start_date')
            ->first();
    }

    public function classRoom(Student $student): ?ClassRoom
    {
        return $this->activeEnrollment($student)?->classRoom;
    }

    /**
     * Presensi milik siswa yang layak ditampilkan: pertemuan yang dibatalkan
     * dilewati, dan baris "Alpa" awal dari pertemuan yang belum selesai tidak
     * dihitung (belum tentu siswa tidak hadir, mungkin belum dipindai).
     *
     * @return Builder<Attendance>
     */
    public function attendanceQuery(Student $student): Builder
    {
        return Attendance::query()
            ->where('student_id', $student->getKey())
            ->whereHas('lessonSession', fn (Builder $session) => $session->where('status', '!=', 'cancelled'))
            ->where(function (Builder $query): void {
                $query->where('status', '!=', 'absent')
                    ->orWhereHas('lessonSession', function (Builder $session): void {
                        $session->where('status', 'completed')
                            ->orWhereDate('session_date', '<', now()->toDateString());
                    });
            });
    }

    /**
     * @return array{present: int, sick: int, permission: int, absent: int, total: int, percent: int|null}
     */
    public function attendanceSummary(Student $student): array
    {
        $counts = $this->attendanceQuery($student)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $present = (int) ($counts['present'] ?? 0);
        $sick = (int) ($counts['sick'] ?? 0);
        $permission = (int) ($counts['permission'] ?? 0);
        $absent = (int) ($counts['absent'] ?? 0);
        $total = $present + $sick + $permission + $absent;

        return [
            'present' => $present,
            'sick' => $sick,
            'permission' => $permission,
            'absent' => $absent,
            'total' => $total,
            'percent' => $total > 0 ? (int) round($present / $total * 100) : null,
        ];
    }
}
