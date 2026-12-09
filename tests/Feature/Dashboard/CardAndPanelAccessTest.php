<?php

use App\Models\AbsenceLetter;
use App\Models\Student;
use App\Models\StudentQR;
use App\Models\Teacher;
use App\Models\TeacherQR;
use App\Models\User;
use App\Services\QrTokenService;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    foreach (['admin', 'teacher', 'student'] as $role) {
        Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
    }
});

test('guests cannot open printable cards', function () {
    $this->get(route('cards.students', ['ids' => 1]))->assertUnauthorized();
});

test('a teacher without permission cannot print student cards', function () {
    $teacher = User::factory()->teacher()->create();
    $student = Student::factory()->create();

    $this->actingAs($teacher)
        ->get(route('cards.students', ['ids' => $student->id]))
        ->assertForbidden();
});

test('an admin can print a student card and a token is created', function () {
    $admin = User::factory()->admin()->create();
    $student = Student::factory()->create();

    expect(StudentQR::where('student_id', $student->id)->exists())->toBeFalse();

    $this->actingAs($admin)
        ->get(route('cards.students', ['ids' => $student->id]))
        ->assertOk()
        ->assertSee($student->nis);

    expect(StudentQR::where('student_id', $student->id)->exists())->toBeTrue();
});

test('only issued absence letters can be printed', function () {
    $admin = User::factory()->admin()->create();
    $pending = AbsenceLetter::factory()->create(['status' => 'pending', 'qr_token' => null]);

    $this->actingAs($admin)
        ->get(route('letters.print', $pending))
        ->assertNotFound();
});

test('qr tokens are stable until regenerated', function () {
    $service = app(QrTokenService::class);
    $student = Student::factory()->create();

    $first = $service->ensureForStudent($student)->token;
    $second = $service->ensureForStudent($student)->token;
    $regenerated = $service->regenerateForStudent($student)->token;

    expect($second)->toBe($first)
        ->and($regenerated)->not->toBe($first)
        ->and($first)->toStartWith('STU-');
});

test('every role can open the dashboard', function (string $role) {
    $this->withoutVite();

    $this->actingAs(User::factory()->{$role}()->create())->get('/dashboard')->assertOk();
})->with(['admin', 'teacher', 'student']);

test('guests are redirected away from the dashboard', function () {
    $this->get('/dashboard')->assertRedirect();
});

test('an expired dynamic teacher qr is replaced by a permanent card token', function () {
    $teacher = Teacher::factory()->create();
    $old = TeacherQR::factory()->create([
        'teacher_id' => $teacher->id,
        'expired_at' => now()->subMinute(),
    ]);

    $qr = app(QrTokenService::class)->ensureForTeacher($teacher);

    expect($qr->token)->not->toBe($old->token)
        ->and($qr->expired_at)->toBeNull();
});

test('the app runs on Jakarta time so school days match local dates', function () {
    expect(config('app.timezone'))->toBe('Asia/Jakarta');
});
