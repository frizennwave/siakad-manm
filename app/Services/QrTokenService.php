<?php

namespace App\Services;

use App\Models\Student;
use App\Models\StudentQR;
use App\Models\Teacher;
use App\Models\TeacherQR;
use Illuminate\Support\Str;

class QrTokenService
{
    /**
     * Token acak yang tidak dapat ditebak. Prefix membantu aplikasi mobile
     * mengenali jenis QR sebelum memverifikasi ke server.
     */
    public function make(string $prefix): string
    {
        return strtoupper($prefix).'-'.Str::random(48);
    }

    public function ensureForStudent(Student $student): StudentQR
    {
        return StudentQR::query()->firstOrCreate(
            ['student_id' => $student->getKey()],
            ['token' => $this->make('stu')],
        );
    }

    public function regenerateForStudent(Student $student): StudentQR
    {
        return StudentQR::query()->updateOrCreate(
            ['student_id' => $student->getKey()],
            ['token' => $this->make('stu')],
        );
    }

    /**
     * QR kartu guru bersifat tetap (tanpa kedaluwarsa). Jika yang tersimpan
     * adalah token dinamis yang sudah kedaluwarsa, diganti dengan token tetap
     * agar kartu yang dicetak tetap dapat dipindai.
     */
    public function ensureForTeacher(Teacher $teacher): TeacherQR
    {
        $qr = TeacherQR::query()->firstOrCreate(
            ['teacher_id' => $teacher->getKey()],
            ['token' => $this->make('tch'), 'expired_at' => null],
        );

        if ($qr->expired_at !== null && $qr->expired_at->isPast()) {
            $qr->update(['token' => $this->make('tch'), 'expired_at' => null]);
        }

        return $qr;
    }

    public function regenerateForTeacher(Teacher $teacher): TeacherQR
    {
        return TeacherQR::query()->updateOrCreate(
            ['teacher_id' => $teacher->getKey()],
            ['token' => $this->make('tch'), 'expired_at' => null],
        );
    }
}
