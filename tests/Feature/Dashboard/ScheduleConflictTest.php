<?php

use App\Models\AcademicYear;
use App\Models\ClassRoom;
use App\Models\Schedule;
use App\Models\Teacher;
use App\Models\TeachingAssignment;

beforeEach(function () {
    $year = AcademicYear::factory()->active()->create();
    $this->classA = ClassRoom::factory()->create(['academic_year_id' => $year->id]);
    $this->classB = ClassRoom::factory()->create(['academic_year_id' => $year->id]);
    $this->teacher = Teacher::factory()->create();

    $this->existingAssignment = TeachingAssignment::factory()->create([
        'teacher_id' => $this->teacher->id,
        'class_room_id' => $this->classA->id,
        'semester' => 1,
    ]);

    $this->existing = Schedule::factory()->create([
        'teaching_assignment_id' => $this->existingAssignment->id,
        'day_of_week' => 2,
        'start_time' => '07:00:00',
        'end_time' => '08:30:00',
    ]);
});

test('same teacher cannot teach two classes at overlapping times', function () {
    $other = TeachingAssignment::factory()->create([
        'teacher_id' => $this->teacher->id,
        'class_room_id' => $this->classB->id,
        'semester' => 1,
    ]);

    $conflict = Schedule::findConflict($other->id, 2, '08:00', '09:00');

    expect($conflict?->id)->toBe($this->existing->id);
});

test('same class cannot have two lessons at overlapping times', function () {
    $other = TeachingAssignment::factory()->create([
        'class_room_id' => $this->classA->id,
        'semester' => 1,
    ]);

    expect(Schedule::findConflict($other->id, 2, '07:30', '08:00'))->not->toBeNull();
});

test('back to back lessons do not conflict', function () {
    $other = TeachingAssignment::factory()->create([
        'teacher_id' => $this->teacher->id,
        'class_room_id' => $this->classB->id,
        'semester' => 1,
    ]);

    expect(Schedule::findConflict($other->id, 2, '08:30', '09:15'))->toBeNull();
});

test('a different day or semester does not conflict', function () {
    $sameSemester = TeachingAssignment::factory()->create([
        'teacher_id' => $this->teacher->id,
        'class_room_id' => $this->classB->id,
        'semester' => 1,
    ]);
    $otherSemester = TeachingAssignment::factory()->create([
        'teacher_id' => $this->teacher->id,
        'class_room_id' => $this->classB->id,
        'semester' => 2,
    ]);

    expect(Schedule::findConflict($sameSemester->id, 3, '07:00', '08:30'))->toBeNull()
        ->and(Schedule::findConflict($otherSemester->id, 2, '07:00', '08:30'))->toBeNull();
});

test('editing a schedule ignores itself', function () {
    expect(Schedule::findConflict(
        $this->existingAssignment->id,
        2,
        '07:00',
        '08:30',
        $this->existing->id,
    ))->toBeNull();
});
