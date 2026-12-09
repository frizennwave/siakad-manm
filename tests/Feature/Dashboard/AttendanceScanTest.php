<?php

use App\Models\AbsenceLetter;
use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\ClassRoom;
use App\Models\LessonSession;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\StudentQR;
use App\Models\Teacher;
use App\Models\TeacherAttendance;
use App\Models\TeacherQR;
use App\Models\TeachingAssignment;
use App\Models\User;
use App\Services\AttendanceScanService;
use App\Services\ScanResult;
use Illuminate\Support\Carbon;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    foreach (['admin', 'teacher', 'student'] as $role) {
        Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
    }

    Permission::firstOrCreate(['name' => 'Scan:Attendance', 'guard_name' => 'web']);
    Role::findByName('teacher')->givePermissionTo('Scan:Attendance');

    Carbon::setTestNow('2026-07-13 07:05:00'); // Senin

    $this->service = app(AttendanceScanService::class);

    $year = AcademicYear::factory()->active()->create();
    $this->classRoom = ClassRoom::factory()->create(['academic_year_id' => $year->id]);

    $this->teacherUser = User::factory()->teacher()->create();
    $this->teacher = Teacher::factory()->create(['user_id' => $this->teacherUser->id, 'status' => true]);

    $assignment = TeachingAssignment::factory()->create([
        'teacher_id' => $this->teacher->id,
        'class_room_id' => $this->classRoom->id,
    ]);

    $schedule = Schedule::factory()->create([
        'teaching_assignment_id' => $assignment->id,
        'day_of_week' => 1,
    ]);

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
    $this->studentQr = StudentQR::factory()->create(['student_id' => $this->student->id]);
});

afterEach(fn () => Carbon::setTestNow());

test('the lesson teacher can scan a student as present', function () {
    $result = $this->service->scanStudent($this->session, $this->studentQr->token, $this->teacherUser);

    expect($result->status)->toBe(ScanResult::SUCCESS);

    $attendance = Attendance::where('student_id', $this->student->id)->first();
    expect($attendance->status)->toBe('present')
        ->and($attendance->scan_time)->not->toBeNull();
});

test('scanning an absent placeholder upgrades it to present, and a second scan is a duplicate', function () {
    $this->session->initializeAttendances();
    expect(Attendance::first()->status)->toBe('absent');

    expect($this->service->scanStudent($this->session, $this->studentQr->token, $this->teacherUser)->ok())->toBeTrue();

    $second = $this->service->scanStudent($this->session, $this->studentQr->token, $this->teacherUser);

    expect($second->status)->toBe(ScanResult::DUPLICATE)
        ->and(Attendance::count())->toBe(1);
});

test('another teacher cannot scan this session', function () {
    $other = User::factory()->teacher()->create();
    Teacher::factory()->create(['user_id' => $other->id]);

    $result = $this->service->scanStudent($this->session, $this->studentQr->token, $other);

    expect($result->status)->toBe(ScanResult::ERROR)
        ->and(Attendance::count())->toBe(0);
});

test('students outside the class are rejected', function () {
    $outsider = Student::factory()->create();
    $qr = StudentQR::factory()->create(['student_id' => $outsider->id]);

    expect($this->service->scanStudent($this->session, $qr->token, $this->teacherUser)->status)
        ->toBe(ScanResult::ERROR);
});

test('unknown tokens, cancelled sessions, and other dates are rejected', function () {
    expect($this->service->scanStudent($this->session, 'STU-nope', $this->teacherUser)->status)->toBe(ScanResult::ERROR);

    $this->session->update(['status' => 'cancelled']);
    expect($this->service->scanStudent($this->session, $this->studentQr->token, $this->teacherUser)->status)->toBe(ScanResult::ERROR);

    $this->session->update(['status' => 'scheduled']);
    Carbon::setTestNow('2026-07-14 07:05:00');
    expect($this->service->scanStudent($this->session, $this->studentQr->token, $this->teacherUser)->status)->toBe(ScanResult::ERROR);
});

test('an issued absence letter marks the student sick or on leave', function () {
    $letter = AbsenceLetter::factory()->create([
        'student_id' => $this->student->id,
        'type' => 'sick',
        'status' => 'issued',
        'qr_token' => 'ABS-test-token',
        'issued_at' => now(),
    ]);

    $result = $this->service->scanStudent($this->session, 'ABS-test-token', $this->teacherUser);

    $attendance = Attendance::where('student_id', $this->student->id)->first();

    expect($result->ok())->toBeTrue()
        ->and($attendance->status)->toBe('sick')
        ->and($attendance->absence_letter_id)->toBe($letter->id)
        ->and($attendance->scan_time)->toBeNull();

    expect($this->service->scanStudent($this->session, 'ABS-test-token', $this->teacherUser)->status)
        ->toBe(ScanResult::DUPLICATE);
});

test('pending or expired letters are rejected', function () {
    AbsenceLetter::factory()->create([
        'student_id' => $this->student->id,
        'status' => 'pending',
        'qr_token' => 'ABS-pending',
    ]);
    AbsenceLetter::factory()->create([
        'student_id' => $this->student->id,
        'status' => 'issued',
        'qr_token' => 'ABS-old',
        'issued_at' => now()->subDays(10),
    ]);

    expect($this->service->scanStudent($this->session, 'ABS-pending', $this->teacherUser)->status)->toBe(ScanResult::ERROR)
        ->and($this->service->scanStudent($this->session, 'ABS-old', $this->teacherUser)->status)->toBe(ScanResult::ERROR);
});

test('a letter cannot overwrite a student who is already present', function () {
    $this->service->scanStudent($this->session, $this->studentQr->token, $this->teacherUser);

    AbsenceLetter::factory()->create([
        'student_id' => $this->student->id,
        'status' => 'issued',
        'qr_token' => 'ABS-late',
        'issued_at' => now(),
    ]);

    expect($this->service->scanStudent($this->session, 'ABS-late', $this->teacherUser)->status)->toBe(ScanResult::ERROR)
        ->and(Attendance::first()->status)->toBe('present');
});

test('admin scans a teacher: on time, late, and duplicate', function () {
    $admin = User::factory()->admin()->create();
    $qr = TeacherQR::factory()->create(['teacher_id' => $this->teacher->id, 'expired_at' => null]);

    expect($this->service->scanTeacher($qr->token, $admin)->ok())->toBeTrue()
        ->and(TeacherAttendance::first()->status)->toBe('present')
        ->and($this->service->scanTeacher($qr->token, $admin)->status)->toBe(ScanResult::DUPLICATE)
        ->and(TeacherAttendance::count())->toBe(1);

    TeacherAttendance::query()->delete();
    Carbon::setTestNow('2026-07-13 08:00:00');

    $this->service->scanTeacher($qr->token, $admin);
    expect(TeacherAttendance::first()->status)->toBe('late');
});

test('only admins can scan teachers, and expired or inactive teachers are rejected', function () {
    $qr = TeacherQR::factory()->create(['teacher_id' => $this->teacher->id, 'expired_at' => null]);
    $admin = User::factory()->admin()->create();

    expect($this->service->scanTeacher($qr->token, $this->teacherUser)->status)->toBe(ScanResult::ERROR);

    $qr->update(['expired_at' => now()->subMinute()]);
    expect($this->service->scanTeacher($qr->token, $admin)->status)->toBe(ScanResult::ERROR);

    $qr->update(['expired_at' => null]);
    $this->teacher->update(['status' => false]);
    expect($this->service->scanTeacher($qr->token, $admin)->status)->toBe(ScanResult::ERROR)
        ->and(TeacherAttendance::count())->toBe(0);
});

test('session grades relation returns grades of the same teaching assignment', function () {
    \App\Models\Grade::factory()->create([
        'student_id' => $this->student->id,
        'teaching_assignment_id' => $this->session->schedule->teaching_assignment_id,
    ]);
    \App\Models\Grade::factory()->create(['student_id' => $this->student->id]); // penugasan lain

    expect($this->session->grades()->count())->toBe(1);
});
