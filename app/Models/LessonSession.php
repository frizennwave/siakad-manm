<?php

namespace App\Models;

use Database\Factories\LessonSessionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Override;

#[Fillable(['schedule_id', 'session_date', 'start_time', 'end_time', 'status', 'cancelled_reason'])]
class LessonSession extends Model
{
    /** @use HasFactory<LessonSessionFactory> */
    use HasFactory;

    #[Override]
    protected function casts(): array
    {
        parent::casts();

        return [
            'session_date' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Schedule, $this>
     */
    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class);
    }

    /**
     * @return HasMany<Attendance, $this>
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    /**
     * Buat daftar hadir (status absent) untuk setiap siswa yang terdaftar
     * di kelas pada tanggal pertemuan. Siswa yang sudah punya data dilewati.
     */
    public function initializeAttendances(): int
    {
        $studentIds = $this->enrolledStudentIds();

        $existingIds = $this->attendances()->pluck('student_id');

        $created = 0;

        foreach ($studentIds->diff($existingIds) as $studentId) {
            $this->attendances()->create([
                'student_id' => $studentId,
                'status' => 'absent',
            ]);
            $created++;
        }

        return $created;
    }

    /**
     * ID siswa yang terdaftar di kelas pertemuan ini pada tanggal pertemuan.
     *
     * @return \Illuminate\Support\Collection<int, int>
     */
    public function enrolledStudentIds(): \Illuminate\Support\Collection
    {
        $this->loadMissing('schedule.teachingAssignment');

        $date = $this->session_date->toDateString();

        return StudentEnrollment::query()
            ->where('class_room_id', $this->schedule->teachingAssignment->class_room_id)
            ->whereDate('start_date', '<=', $date)
            ->where(function ($query) use ($date): void {
                $query->whereNull('end_date')->orWhereDate('end_date', '>=', $date);
            })
            ->pluck('student_id')
            ->unique()
            ->values();
    }

    /**
     * Nilai milik penugasan mengajar (mapel + kelas + guru) pertemuan ini.
     *
     * @return HasManyThrough<Grade, Schedule, $this>
     */
    public function grades(): HasManyThrough
    {
        return $this->hasManyThrough(
            Grade::class,
            Schedule::class,
            'id',
            'teaching_assignment_id',
            'schedule_id',
            'teaching_assignment_id',
        );
    }
}
