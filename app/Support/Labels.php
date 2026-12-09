<?php

namespace App\Support;

use App\Models\TeachingAssignment;

class Labels
{
    /** @return array<int, string> */
    public static function days(): array
    {
        return [
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
            7 => 'Minggu',
        ];
    }

    /** @return array<string, string> */
    public static function attendanceStatuses(): array
    {
        return [
            'present' => 'Hadir',
            'sick' => 'Sakit',
            'permission' => 'Izin',
            'absent' => 'Alpa',
        ];
    }

    /** @return array<string, string> */
    public static function attendanceColors(): array
    {
        return [
            'present' => 'success',
            'sick' => 'warning',
            'permission' => 'info',
            'absent' => 'danger',
        ];
    }

    /** @return array<string, string> */
    public static function teacherAttendanceStatuses(): array
    {
        return [
            'present' => 'Hadir',
            'late' => 'Terlambat',
        ];
    }

    /** @return array<string, string> */
    public static function sessionStatuses(): array
    {
        return [
            'scheduled' => 'Terjadwal',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
        ];
    }

    /** @return array<string, string> */
    public static function calendarTypes(): array
    {
        return [
            'national_holiday' => 'Libur Nasional',
            'school_holiday' => 'Libur Sekolah',
        ];
    }

    /** @return array<string, string> */
    public static function gradeTypes(): array
    {
        return [
            'assignment' => 'Tugas',
            'midterm' => 'UTS',
            'final' => 'UAS',
        ];
    }

    /** @return array<string, string> */
    public static function letterTypes(): array
    {
        return [
            'sick' => 'Sakit',
            'permission' => 'Izin',
        ];
    }

    /** @return array<string, string> */
    public static function letterStatuses(): array
    {
        return [
            'pending' => 'Menunggu',
            'approved' => 'Disetujui',
            'rejected' => 'Ditolak',
            'issued' => 'Diterbitkan',
        ];
    }

    /** @return array<string, string> */
    public static function letterColors(): array
    {
        return [
            'pending' => 'gray',
            'approved' => 'info',
            'rejected' => 'danger',
            'issued' => 'success',
        ];
    }

    public static function teachingAssignment(TeachingAssignment $assignment): string
    {
        return sprintf(
            '%s — %s (%s) — %s · Sem %d',
            $assignment->subject->name,
            $assignment->classRoom->name,
            $assignment->classRoom->academic_year->year ?? '-',
            $assignment->teacher->user->name,
            $assignment->semester,
        );
    }

    /**
     * Opsi penugasan mengajar pada tahun ajaran aktif. Guru (non-admin)
     * hanya mendapat penugasannya sendiri.
     *
     * @return array<int, string>
     */
    public static function teachingAssignmentOptions(): array
    {
        $user = auth()->user();

        $teacherId = $user !== null && ! $user->hasRole('admin') && $user->hasRole('teacher')
            ? (int) ($user->teacher?->getKey() ?? 0)
            : null;

        return TeachingAssignment::query()
            ->with(['subject', 'classRoom.academic_year', 'teacher.user'])
            ->whereHas('classRoom.academic_year', fn ($query) => $query->where('status', true))
            ->when($teacherId !== null, fn ($query) => $query->where('teacher_id', $teacherId))
            ->get()
            ->mapWithKeys(fn (TeachingAssignment $assignment): array => [
                $assignment->getKey() => self::teachingAssignment($assignment),
            ])
            ->sort()
            ->all();
    }
}
