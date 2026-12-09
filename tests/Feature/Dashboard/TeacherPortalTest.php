<?php

use App\Filament\Dashboard\Pages\Teacher\TeacherQrCard;
use App\Filament\Dashboard\Widgets\AttendanceTrendChart;
use App\Filament\Dashboard\Widgets\Teacher\TeacherStats;
use App\Filament\Dashboard\Widgets\Teacher\TeacherTodaySessions;
use App\Filament\Dashboard\Widgets\Teacher\TeacherUpcomingSessions;
use App\Filament\Dashboard\Widgets\WelcomeWidget;
use App\Models\AbsenceLetter;
use App\Models\AcademicYear;
use App\Models\ClassRoom;
use App\Models\LessonSession;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\Teacher;
use App\Models\TeacherAttendance;
use App\Models\TeachingAssignment;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Filament\Facades\Filament;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

function teacherSession(TeachingAssignment $assignment, string $date, string $status = 'scheduled'): LessonSession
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

    Carbon::setTestNow('2026-07-13 08:00:00'); // Senin

    $year = AcademicYear::factory()->active()->create();
    $this->classRoom = ClassRoom::factory()->create(['academic_year_id' => $year->id]);

    $this->user = User::factory()->teacher()->create();
    $this->teacher = Teacher::factory()->create(['user_id' => $this->user->id, 'status' => true, 'nip' => '198001012005011001']);
    $this->assignment = TeachingAssignment::factory()->create([
        'teacher_id' => $this->teacher->id,
        'class_room_id' => $this->classRoom->id,
    ]);

    $otherUser = User::factory()->teacher()->create();
    $this->otherTeacher = Teacher::factory()->create(['user_id' => $otherUser->id]);
    $this->otherAssignment = TeachingAssignment::factory()->create(['teacher_id' => $this->otherTeacher->id]);

    $this->actingAs($this->user);
});

afterEach(fn () => Carbon::setTestNow());

test('a teacher can open the dashboard and the QR card page', function () {
    $this->get('/dashboard')->assertOk();
    $this->get('/dashboard/teacher-qr-card')
        ->assertOk()
        ->assertSee($this->teacher->nip)
        ->assertSee('data:image/svg+xml;base64', false);

    expect($this->teacher->teacherQr()->exists())->toBeTrue();
});

test('students and admins without a teacher profile cannot open the teacher QR card', function (string $role) {
    $this->actingAs(User::factory()->{$role}()->create())->get('/dashboard/teacher-qr-card')->assertForbidden();
})->with(['student', 'admin']);

test('the teacher QR card shows today\'s attendance status', function () {
    Livewire::test(TeacherQrCard::class)->assertSee('belum dipindai');

    TeacherAttendance::create([
        'teacher_id' => $this->teacher->id,
        'date' => '2026-07-13',
        'scan_time' => '06:55:00',
        'status' => 'present',
    ]);

    Livewire::test(TeacherQrCard::class)->assertSee('Hadir hari ini pukul 06:55');
});

test('today\'s sessions widget lists only my own sessions', function () {
    $mine = teacherSession($this->assignment, '2026-07-13');
    $theirs = teacherSession($this->otherAssignment, '2026-07-13');
    $yesterday = teacherSession($this->assignment, '2026-07-12');

    Livewire::test(TeacherTodaySessions::class)
        ->assertCanSeeTableRecords([$mine])
        ->assertCanNotSeeTableRecords([$theirs, $yesterday]);
});

test('upcoming widget lists future scheduled sessions of mine only', function () {
    $future = teacherSession($this->assignment, '2026-07-20');
    $today = teacherSession($this->assignment, '2026-07-13');
    $theirs = teacherSession($this->otherAssignment, '2026-07-20');
    $cancelled = teacherSession($this->assignment, '2026-07-21', 'cancelled');

    Livewire::test(TeacherUpcomingSessions::class)
        ->assertCanSeeTableRecords([$future])
        ->assertCanNotSeeTableRecords([$today, $theirs, $cancelled]);
});

test('stats widget counts classes, students, and unclosed sessions', function () {
    $student = Student::factory()->create();
    StudentEnrollment::factory()->create(['student_id' => $student->id, 'class_room_id' => $this->classRoom->id, 'start_date' => '2026-07-01']);

    teacherSession($this->assignment, '2026-07-13');
    teacherSession($this->assignment, '2026-07-06'); // lampau, belum ditutup

    Livewire::test(TeacherStats::class)
        ->assertSee('Pertemuan Hari Ini')
        ->assertSee('1 siswa aktif')
        ->assertSee('Belum scan')
        ->assertSee('Pertemuan lampau belum ditandai selesai');
});

test('teacher widgets are hidden from admins and students', function (string $role) {
    $this->actingAs(User::factory()->{$role}()->create());

    expect(TeacherStats::canView())->toBeFalse()
        ->and(TeacherTodaySessions::canView())->toBeFalse()
        ->and(TeacherUpcomingSessions::canView())->toBeFalse();
})->with(['admin', 'student']);

test('the teacher welcome widget links to the QR card and schedule', function () {
    Livewire::test(WelcomeWidget::class)
        ->assertSee('Kartu QR saya')
        ->assertSee('Pertemuan hari ini');
});

test('the attendance chart is available to teachers with a teacher specific heading', function () {
    expect(AttendanceTrendChart::canView())->toBeTrue();

    Livewire::test(AttendanceTrendChart::class)->assertSee('Kelas Saya');
});

test('a teacher can print their own card but not another teachers', function () {
    $this->get(route('cards.teachers', ['ids' => $this->teacher->id]))
        ->assertOk()
        ->assertSee('Kartu Guru & Tendik')
        ->assertSee('data:image/svg+xml;base64', false);

    $this->get(route('cards.teachers', ['ids' => $this->otherTeacher->id]))->assertForbidden();
});

test('printed cards use the official school identity and have front and back sides', function () {
    $admin = User::factory()->admin()->create();
    $student = Student::factory()->create();

    $this->actingAs($admin)
        ->get(route('cards.students', ['ids' => $student->id]))
        ->assertOk()
        ->assertSee('NSM 131235170081')
        ->assertSee('NPSN 70006281')
        ->assertSee('Yayasan Nur Muhammad Wonoayu')
        ->assertSee('KETENTUAN')
        ->assertSee('data:image/svg+xml;base64', false);
});

test('the printed absence letter follows the official letterhead and numbering', function () {
    $admin = User::factory()->admin()->create();
    $student = Student::factory()->create();
    StudentEnrollment::factory()->create(['student_id' => $student->id, 'class_room_id' => $this->classRoom->id, 'start_date' => '2026-07-01']);

    $letter = AbsenceLetter::factory()->create([
        'id' => 7,
        'student_id' => $student->id,
        'type' => 'sick',
        'reason' => 'Demam tinggi',
        'status' => 'issued',
        'qr_token' => 'ABS-test',
        'issued_at' => '2026-09-14 09:00:00',
        'verified_by' => $admin->id,
    ]);

    $this->actingAs($admin)
        ->get(route('letters.print', $letter))
        ->assertOk()
        ->assertSee('YAYASAN NUR MUHAMMAD WONOAYU', false)
        ->assertSee('MADRASAH ALIYAH NUR MUHAMMAD', false)
        ->assertSee('NSM : 131235170081', false)
        ->assertSee('manurmuhammad07@gmail.com')
        ->assertSee('007/E/MA.NM/IX/2026')
        ->assertSee('Surat Keterangan Sakit')
        ->assertSee($student->user->name)
        ->assertSee('Kelas '.$this->classRoom->name, false)
        ->assertSee('MIFTACHUL MUFALICH, S.Pd.I')
        ->assertSee('data:image/svg+xml;base64', false);
});
