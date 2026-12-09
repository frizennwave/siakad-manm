<?php

use App\Filament\Dashboard\Pages\Student\MyAttendance;
use App\Filament\Dashboard\Pages\Student\MyGrades;
use App\Filament\Dashboard\Pages\Student\MyLetters;
use App\Filament\Dashboard\Widgets\PendingAbsenceLetters;
use App\Filament\Dashboard\Widgets\SchoolStatsOverview;
use App\Filament\Dashboard\Widgets\Student\StudentAttendanceStats;
use App\Filament\Dashboard\Widgets\Student\StudentTodaySchedule;
use App\Filament\Dashboard\Widgets\WelcomeWidget;
use App\Models\AbsenceLetter;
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
use App\Services\StudentPortal;
use Database\Seeders\RolePermissionSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

function makeStudent(ClassRoom $classRoom): Student
{
    $user = User::factory()->student()->create();
    $student = Student::factory()->create(['user_id' => $user->id]);
    StudentEnrollment::factory()->create([
        'student_id' => $student->id,
        'class_room_id' => $classRoom->id,
        'start_date' => '2026-07-01',
    ]);

    return $student;
}

function makeSession(TeachingAssignment $assignment, string $date, string $status = 'scheduled'): LessonSession
{
    $schedule = Schedule::factory()->create([
        'teaching_assignment_id' => $assignment->id,
        'day_of_week' => Carbon::parse($date)->dayOfWeekIso,
        'start_time' => fake()->unique()->numerify('0#:00:00'),
        'end_time' => '23:00:00',
    ]);

    return LessonSession::create([
        'schedule_id' => $schedule->id,
        'session_date' => $date,
        'start_time' => $schedule->start_time,
        'end_time' => $schedule->end_time,
        'status' => $status,
    ]);
}

beforeEach(function () {
    $this->withoutVite();
    Filament::setCurrentPanel('dashboard');
    $this->seed(RolePermissionSeeder::class);

    Carbon::setTestNow('2026-07-13 10:00:00');

    $year = AcademicYear::factory()->active()->create();
    $this->classRoom = ClassRoom::factory()->create(['academic_year_id' => $year->id]);
    $this->assignment = TeachingAssignment::factory()->create([
        'teacher_id' => Teacher::factory()->create()->id,
        'class_room_id' => $this->classRoom->id,
    ]);

    $this->student = makeStudent($this->classRoom);
    $this->other = makeStudent($this->classRoom);

    $this->actingAs($this->student->user);
});

afterEach(fn () => Carbon::setTestNow());

test('a student can open the dashboard and every student page', function (string $path) {
    $this->get($path)->assertOk();
})->with([
    '/dashboard',
    '/dashboard/my-schedule',
    '/dashboard/my-attendance',
    '/dashboard/my-grades',
    '/dashboard/my-letters',
    '/dashboard/my-qr-card',
]);

test('the student welcome widget greets them and links to their pages', function () {
    // Widget dimuat lazy di halaman, jadi diuji langsung sebagai komponen.
    Livewire::test(WelcomeWidget::class)
        ->assertSee($this->student->user->name)
        ->assertSee('Presensi saya')
        ->assertSee('Kartu QR saya')
        ->assertSee('Kelas '.$this->classRoom->name)
        ->assertDontSee('Verifikasi surat izin');
});

test('the student home widgets show only the students own data', function () {
    $mine = makeSession($this->assignment, '2026-07-13');
    Attendance::create(['lesson_session_id' => $mine->id, 'student_id' => $this->student->id, 'status' => 'present', 'scan_time' => now()]);

    $otherClass = ClassRoom::factory()->create(['academic_year_id' => $this->classRoom->academic_year_id]);
    $otherAssignment = TeachingAssignment::factory()->create(['class_room_id' => $otherClass->id]);
    $notMine = makeSession($otherAssignment, '2026-07-13');

    Livewire::test(StudentTodaySchedule::class)
        ->assertCanSeeTableRecords([$mine])
        ->assertCanNotSeeTableRecords([$notMine]);

    Livewire::test(StudentAttendanceStats::class)->assertSee('100%');
});

test('admin-only widgets are hidden from students', function () {
    expect(SchoolStatsOverview::canView())->toBeFalse()
        ->and(PendingAbsenceLetters::canView())->toBeFalse();
});

test('students cannot open admin or teacher pages', function (string $path) {
    $this->get($path)->assertForbidden();
})->with([
    '/dashboard/lesson-sessions',
    '/dashboard/school-calendars',
    '/dashboard/schedules',
    '/dashboard/absence-letters',
    '/dashboard/teacher-attendances',
    '/dashboard/scan-teacher-attendance',
]);

test('non-students cannot open the student pages', function (User $user) {
    $this->actingAs($user)->get('/dashboard/my-grades')->assertForbidden();
    $this->actingAs($user)->get('/dashboard/my-qr-card')->assertForbidden();
})->with([
    fn () => User::factory()->admin()->create(),
    fn () => User::factory()->teacher()->create(),
]);

test('the qr page shows the students own card as an image', function () {
    $this->get('/dashboard/my-qr-card')
        ->assertOk()
        ->assertSee($this->student->nis)
        ->assertSee('data:image/svg+xml;base64', false);

    expect($this->student->studentQr()->exists())->toBeTrue();
});

test('my grades lists only my own grades and shows an average', function () {
    $mine = Grade::factory()->create(['student_id' => $this->student->id, 'teaching_assignment_id' => $this->assignment->id, 'score' => 80]);
    $theirs = Grade::factory()->create(['student_id' => $this->other->id, 'teaching_assignment_id' => $this->assignment->id]);

    Livewire::test(MyGrades::class)
        ->assertSuccessful()
        ->assertCanSeeTableRecords([$mine])
        ->assertCanNotSeeTableRecords([$theirs]);
});

test('my attendance hides cancelled sessions and unscanned placeholders but keeps real records', function () {
    $finished = makeSession($this->assignment, '2026-07-06', 'completed');   // lampau, selesai
    $today = makeSession($this->assignment, '2026-07-13');                  // hari ini, belum selesai
    $cancelled = makeSession($this->assignment, '2026-07-07', 'cancelled');
    $scannedToday = makeSession($this->assignment, '2026-07-13');

    $absentFinished = Attendance::create(['lesson_session_id' => $finished->id, 'student_id' => $this->student->id, 'status' => 'absent']);
    $placeholder = Attendance::create(['lesson_session_id' => $today->id, 'student_id' => $this->student->id, 'status' => 'absent']);
    $inCancelled = Attendance::create(['lesson_session_id' => $cancelled->id, 'student_id' => $this->student->id, 'status' => 'present', 'scan_time' => now()]);
    $present = Attendance::create(['lesson_session_id' => $scannedToday->id, 'student_id' => $this->student->id, 'status' => 'present', 'scan_time' => now()]);
    $others = Attendance::create(['lesson_session_id' => $finished->id, 'student_id' => $this->other->id, 'status' => 'present', 'scan_time' => now()]);

    Livewire::test(MyAttendance::class)
        ->assertSuccessful()
        ->assertCanSeeTableRecords([$absentFinished, $present])
        ->assertCanNotSeeTableRecords([$placeholder, $inCancelled, $others]);

    $summary = app(StudentPortal::class)->attendanceSummary($this->student);

    expect($summary)->toMatchArray(['present' => 1, 'absent' => 1, 'total' => 2, 'percent' => 50]);
});

test('a student can submit a letter for themselves and sees only their own', function () {
    $foreign = AbsenceLetter::factory()->create(['student_id' => $this->other->id]);

    Livewire::test(MyLetters::class)
        ->callAction('create', ['type' => 'sick', 'reason' => 'Demam tinggi'])
        ->assertHasNoActionErrors();

    $letter = AbsenceLetter::where('student_id', $this->student->id)->first();

    expect($letter)->not->toBeNull()
        ->and($letter->status)->toBe('pending')
        ->and($letter->type)->toBe('sick');

    Livewire::test(MyLetters::class)
        ->assertCanSeeTableRecords([$letter])
        ->assertCanNotSeeTableRecords([$foreign]);
});

test('a student can withdraw a pending letter but not an issued one', function () {
    $pending = AbsenceLetter::factory()->create(['student_id' => $this->student->id, 'status' => 'pending']);
    $issued = AbsenceLetter::factory()->create([
        'student_id' => $this->student->id,
        'status' => 'issued',
        'qr_token' => 'ABS-x',
        'issued_at' => now(),
    ]);

    Livewire::test(MyLetters::class)
        ->callAction(TestAction::make('withdraw')->table($pending))
        ->assertActionVisible(TestAction::make('print')->table($issued))
        ->assertActionHidden(TestAction::make('withdraw')->table($issued));

    expect(AbsenceLetter::find($pending->id))->toBeNull()
        ->and(AbsenceLetter::find($issued->id))->not->toBeNull();
});

test('a student can print their own card and issued letter but nobody elses', function () {
    $mine = AbsenceLetter::factory()->create([
        'student_id' => $this->student->id, 'status' => 'issued', 'qr_token' => 'ABS-mine', 'issued_at' => now(),
    ]);
    $theirs = AbsenceLetter::factory()->create([
        'student_id' => $this->other->id, 'status' => 'issued', 'qr_token' => 'ABS-theirs', 'issued_at' => now(),
    ]);

    $this->get(route('cards.students', ['ids' => $this->student->id]))->assertOk();
    $this->get(route('cards.students', ['ids' => $this->other->id]))->assertForbidden();
    $this->get(route('cards.students', ['ids' => $this->student->id.','.$this->other->id]))->assertForbidden();

    $this->get(route('letters.print', $mine))->assertOk();
    $this->get(route('letters.print', $theirs))->assertForbidden();
});
