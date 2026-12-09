<?php

namespace App\Services;

use App\Models\AbsenceLetter;
use App\Models\Attendance;
use App\Models\LessonSession;
use App\Models\Student;
use App\Models\StudentQR;
use App\Models\TeacherAttendance;
use App\Models\TeacherQR;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * Satu-satunya jalur pencatatan presensi.
 *
 * - Presensi siswa dipindai oleh guru pengajar (atau admin) pada pertemuan.
 * - Presensi guru & tendik dipindai oleh admin.
 *
 * Dashboard web dan REST API mobile memakai service yang sama supaya aturannya konsisten.
 */
class AttendanceScanService
{
    public function canScanStudents(?User $user): bool
    {
        return $user !== null
            && ($user->hasRole('admin') || $user->can('Scan:Attendance'));
    }

    public function canScanTeachers(?User $user): bool
    {
        return $user !== null && $user->hasRole('admin');
    }

    /**
     * Pindai QR kartu siswa (hadir) atau QR surat izin/sakit (sakit/izin).
     */
    public function scanStudent(LessonSession $session, string $token, User $by, ?CarbonInterface $now = null): ScanResult
    {
        $now ??= now();
        $token = trim($token);

        if ($error = $this->sessionError($session, $by, $now)) {
            return $error;
        }

        if (str_starts_with($token, 'ABS-')) {
            return $this->scanLetter($session, $token, $now);
        }

        $qr = StudentQR::query()->with('student.user')->where('token', $token)->first();

        if ($qr === null) {
            return ScanResult::error('QR tidak dikenali.');
        }

        $student = $qr->student;
        $name = $student->user->name;

        if (! $this->isEnrolled($session, $student)) {
            return ScanResult::error("{$name} bukan siswa kelas ini.");
        }

        $attendance = Attendance::query()->firstOrNew([
            'lesson_session_id' => $session->getKey(),
            'student_id' => $student->getKey(),
        ]);

        if ($attendance->exists && $attendance->status === 'present') {
            return ScanResult::duplicate("{$name} sudah tercatat hadir.", $name);
        }

        $attendance->fill([
            'status' => 'present',
            'scan_time' => $now,
            'absence_letter_id' => null,
        ])->save();

        return ScanResult::success("{$name} hadir.", $name);
    }

    /**
     * Pindai QR presensi guru & tendik (khusus admin). Berlaku untuk hari ini.
     */
    public function scanTeacher(string $token, User $by, ?CarbonInterface $now = null): ScanResult
    {
        $now ??= now();

        if (! $this->canScanTeachers($by)) {
            return ScanResult::error('Hanya admin yang dapat memindai presensi guru.');
        }

        $qr = TeacherQR::query()->with('teacher.user')->where('token', trim($token))->first();

        if ($qr === null) {
            return ScanResult::error('QR tidak dikenali.');
        }

        $teacher = $qr->teacher;
        $name = $teacher->user->name;

        if ($qr->expired_at !== null && $qr->expired_at->isPast()) {
            return ScanResult::error("QR {$name} sudah kedaluwarsa.");
        }

        if (! $teacher->status) {
            return ScanResult::error("{$name} berstatus nonaktif.");
        }

        $existing = TeacherAttendance::query()
            ->where('teacher_id', $teacher->getKey())
            ->whereDate('date', $now->toDateString())
            ->first();

        if ($existing !== null) {
            return ScanResult::duplicate(
                "{$name} sudah tercatat pukul ".substr($existing->scan_time, 0, 5).'.',
                $name,
            );
        }

        $late = $now->format('H:i') > config('attendance.teacher_late_after');

        try {
            TeacherAttendance::query()->create([
                'teacher_id' => $teacher->getKey(),
                'date' => $now->toDateString(),
                'scan_time' => $now->format('H:i:s'),
                'status' => $late ? 'late' : 'present',
            ]);
        } catch (UniqueConstraintViolationException) {
            return ScanResult::duplicate("{$name} sudah tercatat hari ini.", $name);
        }

        return ScanResult::success(
            $late ? "{$name} tercatat terlambat." : "{$name} hadir.",
            $name,
        );
    }

    private function scanLetter(LessonSession $session, string $token, CarbonInterface $now): ScanResult
    {
        $letter = AbsenceLetter::query()->with('student.user')->where('qr_token', $token)->first();

        if ($letter === null || $letter->status !== 'issued') {
            return ScanResult::error('Surat tidak valid atau belum diterbitkan.');
        }

        $validUntil = $letter->issued_at->copy()->addDays((int) config('attendance.letter_valid_days'))->endOfDay();

        if ($validUntil->lt($now)) {
            return ScanResult::error('Surat sudah melewati masa berlaku.');
        }

        $student = $letter->student;
        $name = $student->user->name;

        if (! $this->isEnrolled($session, $student)) {
            return ScanResult::error("{$name} bukan siswa kelas ini.");
        }

        $attendance = Attendance::query()->firstOrNew([
            'lesson_session_id' => $session->getKey(),
            'student_id' => $student->getKey(),
        ]);

        if ($attendance->exists && $attendance->absence_letter_id === $letter->getKey()) {
            return ScanResult::duplicate("Surat {$name} sudah dipindai.", $name);
        }

        if ($attendance->exists && $attendance->status === 'present') {
            return ScanResult::error("{$name} sudah tercatat hadir pada pertemuan ini.");
        }

        $attendance->fill([
            'status' => $letter->type,
            'scan_time' => null,
            'absence_letter_id' => $letter->getKey(),
        ])->save();

        $label = $letter->type === 'sick' ? 'sakit' : 'izin';

        return ScanResult::success("{$name} tercatat {$label} (surat).", $name);
    }

    private function sessionError(LessonSession $session, User $by, CarbonInterface $now): ?ScanResult
    {
        if (! $this->canScanStudents($by)) {
            return ScanResult::error('Anda tidak memiliki akses memindai presensi.');
        }

        $session->loadMissing('schedule.teachingAssignment');

        if (! $by->hasRole('admin')
            && $session->schedule->teachingAssignment->teacher_id !== $by->teacher?->getKey()) {
            return ScanResult::error('Anda bukan pengajar pada pertemuan ini.');
        }

        if ($session->status === 'cancelled') {
            return ScanResult::error('Pertemuan ini dibatalkan.');
        }

        if ($session->status === 'completed') {
            return ScanResult::error('Pertemuan sudah ditandai selesai. Buka kembali untuk memindai.');
        }

        if (! $session->session_date->isSameDay($now)) {
            return ScanResult::error('Presensi hanya dapat dipindai pada tanggal pertemuan.');
        }

        return null;
    }

    private function isEnrolled(LessonSession $session, Student $student): bool
    {
        return $session->enrolledStudentIds()->contains($student->getKey());
    }
}
