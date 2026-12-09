<?php

use App\Models\AcademicYear;
use App\Models\ClassRoom;
use App\Models\LessonSession;
use App\Models\Schedule;
use App\Models\SchoolCalendar;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\TeachingAssignment;
use App\Services\LessonSessionGenerator;
use Illuminate\Support\Carbon;

beforeEach(function () {
    $this->year = AcademicYear::factory()->active()->create();
    $this->classRoom = ClassRoom::factory()->create(['academic_year_id' => $this->year->id]);
    $this->assignment = TeachingAssignment::factory()->create([
        'class_room_id' => $this->classRoom->id,
        'semester' => 1,
    ]);
    $this->schedule = Schedule::factory()->create([
        'teaching_assignment_id' => $this->assignment->id,
        'day_of_week' => 1, // Senin
        'start_time' => '07:00:00',
        'end_time' => '07:45:00',
    ]);
});

test('generates one session per matching weekday in range', function () {
    // 13 dan 20 Juli 2026 adalah hari Senin.
    $result = app(LessonSessionGenerator::class)->generate(
        Carbon::parse('2026-07-13'),
        Carbon::parse('2026-07-26'),
    );

    expect($result)->toBe(['created' => 2, 'existing' => 0, 'skipped_holiday' => 0])
        ->and(LessonSession::count())->toBe(2);
});

test('running the generator twice does not duplicate sessions', function () {
    $generator = app(LessonSessionGenerator::class);

    $generator->generate(Carbon::parse('2026-07-13'), Carbon::parse('2026-07-26'));
    $second = $generator->generate(Carbon::parse('2026-07-13'), Carbon::parse('2026-07-26'));

    expect($second['created'])->toBe(0)
        ->and($second['existing'])->toBe(2)
        ->and(LessonSession::count())->toBe(2);
});

test('holidays from the school calendar are skipped', function () {
    SchoolCalendar::factory()->create([
        'academic_year_id' => $this->year->id,
        'date' => '2026-07-20',
    ]);

    $result = app(LessonSessionGenerator::class)->generate(
        Carbon::parse('2026-07-13'),
        Carbon::parse('2026-07-26'),
    );

    expect($result['created'])->toBe(1)
        ->and($result['skipped_holiday'])->toBe(1);
});

test('schedules from other academic years are ignored', function () {
    $otherYear = AcademicYear::factory()->create();
    $otherClass = ClassRoom::factory()->create(['academic_year_id' => $otherYear->id]);
    $otherAssignment = TeachingAssignment::factory()->create(['class_room_id' => $otherClass->id]);
    Schedule::factory()->create([
        'teaching_assignment_id' => $otherAssignment->id,
        'day_of_week' => 1,
    ]);

    $result = app(LessonSessionGenerator::class)->generate(
        Carbon::parse('2026-07-13'),
        Carbon::parse('2026-07-13'),
        $this->year->id,
    );

    expect($result['created'])->toBe(1);
});

test('attendance list only includes students enrolled on the session date', function () {
    $session = LessonSession::create([
        'schedule_id' => $this->schedule->id,
        'session_date' => '2026-07-13',
        'start_time' => '07:00:00',
        'end_time' => '07:45:00',
        'status' => 'scheduled',
    ]);

    $enrolled = Student::factory()->create();
    StudentEnrollment::factory()->create([
        'student_id' => $enrolled->id,
        'class_room_id' => $this->classRoom->id,
        'start_date' => '2026-07-01',
    ]);

    $joinedLater = Student::factory()->create();
    StudentEnrollment::factory()->create([
        'student_id' => $joinedLater->id,
        'class_room_id' => $this->classRoom->id,
        'start_date' => '2026-09-15',
    ]);

    $alreadyLeft = Student::factory()->create();
    StudentEnrollment::factory()->transferred()->create([
        'student_id' => $alreadyLeft->id,
        'class_room_id' => $this->classRoom->id,
        'start_date' => '2026-01-01',
        'end_date' => '2026-07-01',
    ]);

    expect($session->initializeAttendances())->toBe(1)
        ->and($session->attendances()->pluck('student_id')->all())->toBe([$enrolled->id])
        ->and($session->attendances()->first()->status)->toBe('absent');

    // Panggilan kedua tidak menggandakan data.
    expect($session->initializeAttendances())->toBe(0);
});
