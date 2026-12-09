<?php

namespace App\Filament\Dashboard\Concerns;

use Illuminate\Database\Eloquent\Builder;

/**
 * Admin melihat seluruh data. Guru (non-admin) hanya melihat data
 * dari penugasan mengajarnya sendiri.
 */
trait ScopesToTeacher
{
    protected static function isTeacherScoped(): bool
    {
        $user = auth()->user();

        return $user !== null
            && ! $user->hasRole('admin')
            && $user->hasRole('teacher');
    }

    protected static function currentTeacherId(): int
    {
        return (int) (auth()->user()?->teacher?->getKey() ?? 0);
    }

    /**
     * @param  Builder<\Illuminate\Database\Eloquent\Model>  $query
     * @return Builder<\Illuminate\Database\Eloquent\Model>
     */
    protected static function scopeTeachingAssignment(Builder $query, string $relation): Builder
    {
        if (! static::isTeacherScoped()) {
            return $query;
        }

        return $query->whereHas(
            $relation,
            fn (Builder $inner): Builder => $inner->where('teacher_id', static::currentTeacherId())
        );
    }
}
