<?php

namespace App\Filament\Dashboard\Concerns;

use App\Models\LessonSession;
use App\Models\Teacher;
use Illuminate\Database\Eloquent\Builder;

/**
 * Widget beranda guru: hanya untuk akun guru (non-admin) yang punya profil
 * guru, dan seluruh data dibatasi ke penugasan mengajarnya sendiri.
 */
trait InteractsWithTeacher
{
    public static function canView(): bool
    {
        return static::currentTeacher() !== null;
    }

    protected static function currentTeacher(): ?Teacher
    {
        $user = auth()->user();

        if ($user === null || ! $user->hasRole('teacher') || $user->hasRole('admin')) {
            return null;
        }

        return $user->teacher;
    }

    protected function teacher(): Teacher
    {
        $teacher = static::currentTeacher();

        abort_if($teacher === null, 403);

        return $teacher;
    }

    /**
     * @return Builder<LessonSession>
     */
    protected function mySessions(): Builder
    {
        return LessonSession::query()
            ->with([
                'schedule.teachingAssignment.subject',
                'schedule.teachingAssignment.classRoom',
            ])
            ->whereHas(
                'schedule.teachingAssignment',
                fn (Builder $query) => $query->where('teacher_id', $this->teacher()->getKey())
            );
    }
}
