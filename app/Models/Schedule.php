<?php

namespace App\Models;

use Database\Factories\ScheduleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Override;

#[Fillable(['teaching_assignment_id', 'day_of_week', 'start_time', 'end_time'])]
class Schedule extends Model
{
    /** @use HasFactory<ScheduleFactory> */
    use HasFactory;

    #[Override]
    protected function casts(): array
    {
        parent::casts();

        return [
            'day_of_week' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<TeachingAssignment, $this>
     */
    public function teachingAssignment(): BelongsTo
    {
        return $this->belongsTo(TeachingAssignment::class);
    }

    /**
     * @return HasMany<LessonSession, $this>
     */
    public function lessonSessions(): HasMany
    {
        return $this->hasMany(LessonSession::class);
    }

    /**
     * Cari jadwal lain yang bentrok (guru yang sama ATAU kelas yang sama,
     * pada hari dan semester yang sama, dengan jam yang beririsan).
     */
    public static function findConflict(
        int $teachingAssignmentId,
        int $dayOfWeek,
        string $startTime,
        string $endTime,
        ?int $ignoreId = null,
    ): ?self {
        $assignment = TeachingAssignment::query()->find($teachingAssignmentId);

        if ($assignment === null) {
            return null;
        }

        $start = Carbon::parse($startTime)->format('H:i:s');
        $end = Carbon::parse($endTime)->format('H:i:s');

        return static::query()
            ->with(['teachingAssignment.subject', 'teachingAssignment.classRoom', 'teachingAssignment.teacher.user'])
            ->where('day_of_week', $dayOfWeek)
            ->where('start_time', '<', $end)
            ->where('end_time', '>', $start)
            ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
            ->whereHas('teachingAssignment', function ($query) use ($assignment): void {
                $query->where('semester', $assignment->semester)
                    ->where(function ($inner) use ($assignment): void {
                        $inner->where('teacher_id', $assignment->teacher_id)
                            ->orWhere('class_room_id', $assignment->class_room_id);
                    });
            })
            ->first();
    }
}
