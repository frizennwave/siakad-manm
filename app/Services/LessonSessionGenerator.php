<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\LessonSession;
use App\Models\Schedule;
use App\Models\SchoolCalendar;
use Carbon\CarbonInterface;
use Carbon\CarbonPeriod;

class LessonSessionGenerator
{
    /**
     * Buat pertemuan (lesson session) dari jadwal mingguan pada rentang tanggal.
     * Tanggal yang ada di kalender akademik (libur) dilewati dan pertemuan
     * yang sudah ada tidak dibuat ulang.
     *
     * @return array{created: int, existing: int, skipped_holiday: int}
     */
    public function generate(CarbonInterface $from, CarbonInterface $to, ?int $academicYearId = null): array
    {
        $result = ['created' => 0, 'existing' => 0, 'skipped_holiday' => 0];

        $academicYearId ??= AcademicYear::query()->where('status', true)->value('id');

        if ($academicYearId === null) {
            return $result;
        }

        $schedulesByDay = Schedule::query()
            ->whereHas(
                'teachingAssignment.classRoom',
                fn ($query) => $query->where('academic_year_id', $academicYearId)
            )
            ->get()
            ->groupBy('day_of_week');

        $holidays = SchoolCalendar::query()
            ->where('academic_year_id', $academicYearId)
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->get()
            ->map(fn (SchoolCalendar $calendar): string => $calendar->date->toDateString())
            ->all();

        $period = CarbonPeriod::create($from->copy()->startOfDay(), $to->copy()->startOfDay());

        foreach ($period as $date) {
            $daySchedules = $schedulesByDay->get($date->dayOfWeekIso);

            if ($daySchedules === null || $daySchedules->isEmpty()) {
                continue;
            }

            if (in_array($date->toDateString(), $holidays, true)) {
                $result['skipped_holiday'] += $daySchedules->count();

                continue;
            }

            foreach ($daySchedules as $schedule) {
                $session = LessonSession::query()->firstOrCreate(
                    [
                        'schedule_id' => $schedule->getKey(),
                        'session_date' => $date->toDateString(),
                    ],
                    [
                        'start_time' => $schedule->start_time,
                        'end_time' => $schedule->end_time,
                        'status' => 'scheduled',
                    ],
                );

                $result[$session->wasRecentlyCreated ? 'created' : 'existing']++;
            }
        }

        return $result;
    }
}
