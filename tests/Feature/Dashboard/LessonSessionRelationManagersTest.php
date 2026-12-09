<?php

use App\Filament\Dashboard\Resources\LessonSessions\Pages\ViewLessonSession;
use App\Filament\Dashboard\Resources\LessonSessions\RelationManagers\AttendancesRelationManager;
use App\Filament\Dashboard\Resources\LessonSessions\RelationManagers\GradesRelationManager;
use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\ClassRoom;
use App\Models\Grade;
use App\Models\LessonSession;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    Filament::setCurrentPanel('dashboard');
    $this->seed(RolePermissionSeeder::class);

    $year = AcademicYear::factory()->active()->create();
    $this->classRoom = ClassRoom::factory()->create(['academic_year_id' => $year->id]);

    $assignment = TeachingAssignment::factory()->create([
        'teacher_id' => Teacher::factory()->create()->id,
        'class_room_id' => $this->classRoom->id,
    ]);
    $schedule = Schedule::factory()->create(['teaching_assignment_id' => $assignment->id, 'day_of_week' => 1]);

    $this->session = LessonSession::create([
        'schedule_id' => $schedule->id,
        'session_date' => '2026-07-13',
        'start_time' => '07:00:00',
        'end_time' => '07:45:00',
        'status' => 'scheduled',
    ]);

    $this->student = Student::factory()->create();
    StudentEnrollment::factory()->create([
        'student_id' => $this->student->id,
        'class_room_id' => $this->classRoom->id,
        'start_date' => '2026-07-01',
    ]);

    $this->actingAs(User::factory()->admin()->create());
});

function relationManager(string $class, LessonSession $session)
{
    return Livewire::test($class, ['ownerRecord' => $session, 'pageClass' => ViewLessonSession::class]);
}

test('the attendance tab can build the roll call but offers no manual editing', function () {
    $component = relationManager(AttendancesRelationManager::class, $this->session)
        ->assertSuccessful()
        ->callAction(TestAction::make('initialize')->table());

    expect(Attendance::where('lesson_session_id', $this->session->id)->count())->toBe(1);

    $attendance = Attendance::first();

    $component
        ->assertCanSeeTableRecords([$attendance])
        ->assertActionDoesNotExist(TestAction::make('edit')->table($attendance))
        ->assertActionDoesNotExist(TestAction::make('delete')->table($attendance));
});

test('the grades tab lists grades of the same teaching assignment and creates new ones', function () {
    $existing = Grade::factory()->create([
        'student_id' => $this->student->id,
        'teaching_assignment_id' => $this->session->schedule->teaching_assignment_id,
        'assessment_name' => 'Tugas 1',
    ]);
    $foreign = Grade::factory()->create(); // penugasan lain

    relationManager(GradesRelationManager::class, $this->session)
        ->assertSuccessful()
        ->assertCanSeeTableRecords([$existing])
        ->assertCanNotSeeTableRecords([$foreign])
        ->callAction(TestAction::make('create')->table(), [
            'student_id' => $this->student->id,
            'type' => 'midterm',
            'assessment_name' => 'UTS Ganjil',
            'score' => 88.5,
        ])
        ->assertHasNoFormErrors();

    $created = Grade::where('assessment_name', 'UTS Ganjil')->first();

    expect($created)->not->toBeNull()
        ->and($created->teaching_assignment_id)->toBe($this->session->schedule->teaching_assignment_id)
        ->and((float) $created->score)->toBe(88.5);
});

test('grade scores outside 0-100 and duplicate names are rejected', function () {
    Grade::factory()->create([
        'student_id' => $this->student->id,
        'teaching_assignment_id' => $this->session->schedule->teaching_assignment_id,
        'type' => 'assignment',
        'assessment_name' => 'Tugas 1',
    ]);

    relationManager(GradesRelationManager::class, $this->session)
        ->callAction(TestAction::make('create')->table(), [
            'student_id' => $this->student->id,
            'type' => 'assignment',
            'assessment_name' => 'Tugas 1',
            'score' => 150,
        ])
        ->assertHasFormErrors(['score', 'assessment_name']);
});
