<?php

use App\Models\AcademicYear;
use App\Models\ClassRoom;
use App\Models\LessonSession;
use App\Models\Schedule;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Carbon;

beforeEach(function () {
    $this->withoutVite();
    $this->seed(RolePermissionSeeder::class);

    Carbon::setTestNow('2026-07-13 07:05:00'); // Senin

    $year = AcademicYear::factory()->active()->create();
    $classRoom = ClassRoom::factory()->create(['academic_year_id' => $year->id]);

    $this->teacherUser = User::factory()->teacher()->create();
    $this->teacher = Teacher::factory()->create(['user_id' => $this->teacherUser->id]);

    $assignment = TeachingAssignment::factory()->create([
        'teacher_id' => $this->teacher->id,
        'class_room_id' => $classRoom->id,
    ]);
    $schedule = Schedule::factory()->create(['teaching_assignment_id' => $assignment->id, 'day_of_week' => 1]);

    $this->session = LessonSession::create([
        'schedule_id' => $schedule->id,
        'session_date' => '2026-07-13',
        'start_time' => '07:00:00',
        'end_time' => '07:45:00',
        'status' => 'scheduled',
    ]);

    $this->admin = User::factory()->admin()->create();
});

afterEach(fn () => Carbon::setTestNow());

test('admin can open every dashboard page', function (string $path) {
    $this->actingAs($this->admin)->get($path)->assertOk();
})->with([
    '/dashboard',
    '/dashboard/school-calendars',
    '/dashboard/schedules',
    '/dashboard/lesson-sessions',
    '/dashboard/teacher-attendances',
    '/dashboard/absence-letters',
    '/dashboard/scan-teacher-attendance',
]);

test('admin can open a lesson session and its scan page', function () {
    $this->actingAs($this->admin)->get("/dashboard/lesson-sessions/{$this->session->id}")->assertOk();
    $this->actingAs($this->admin)->get("/dashboard/lesson-sessions/{$this->session->id}/scan")->assertOk()->assertSee('Scan Presensi Siswa');
});

test('the lesson teacher can scan their own session', function () {
    $this->actingAs($this->teacherUser)
        ->get("/dashboard/lesson-sessions/{$this->session->id}/scan")
        ->assertOk();
});

test('a teacher cannot open another teachers session', function () {
    $other = User::factory()->teacher()->create();
    Teacher::factory()->create(['user_id' => $other->id]);

    $this->actingAs($other)
        ->get("/dashboard/lesson-sessions/{$this->session->id}")
        ->assertNotFound();
});

test('teachers cannot open admin-only pages', function () {
    $this->actingAs($this->teacherUser)->get('/dashboard/scan-teacher-attendance')->assertForbidden();
    $this->actingAs($this->teacherUser)->get('/dashboard/absence-letters')->assertForbidden();
});

test('the public landing page needs no login and shows school data', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee(config('school.name'))
        ->assertSee('Masuk SIAKAD')
        ->assertSee(url('/dashboard'), false);
});
