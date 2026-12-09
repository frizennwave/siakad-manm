<?php

namespace App\Filament\Dashboard\Concerns;

use App\Models\Student;

/**
 * Halaman/widget portal siswa: hanya untuk akun siswa yang punya profil siswa,
 * dan seluruh data dibatasi ke siswa yang sedang login.
 */
trait InteractsWithStudent
{
    public static function canAccess(): bool
    {
        return static::currentStudent() !== null;
    }

    public static function canView(): bool
    {
        return static::currentStudent() !== null;
    }

    protected static function currentStudent(): ?Student
    {
        $user = auth()->user();

        if ($user === null || ! $user->hasRole('student') || $user->hasAnyRole(['admin', 'teacher'])) {
            return null;
        }

        return $user->student;
    }

    protected function student(): Student
    {
        $student = static::currentStudent();

        abort_if($student === null, 403);

        return $student;
    }
}
