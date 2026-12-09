<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Izin untuk resource Akademik, Presensi, dan Penilaian.
 *
 * Project ini memakai `define_via_gate => false` (config/filament-shield.php),
 * jadi role `admin` TIDAK lolos otomatis: semua izin harus diberikan ke role-nya.
 * Seeder ini memberi admin seluruh izin di bawah. Role `teacher` hanya mendapat
 * izin yang dibutuhkan guru, dan datanya dibatasi ke penugasan mengajarnya
 * sendiri oleh trait ScopesToTeacher.
 */
class RolePermissionSeeder extends Seeder
{
    private const ACTIONS = [
        'ViewAny', 'View', 'Create', 'Update', 'Delete', 'DeleteAny',
        'Restore', 'ForceDelete', 'ForceDeleteAny', 'RestoreAny', 'Replicate', 'Reorder',
    ];

    private const MODELS = [
        'SchoolCalendar', 'Schedule', 'LessonSession', 'Attendance',
        'TeacherAttendance', 'AbsenceLetter', 'Grade',
    ];

    /** Izin khusus di luar CRUD. Admin lolos lewat super admin. */
    private const SCAN_PERMISSIONS = ['Scan:Attendance'];

    /** @var array<string, list<string>> */
    private const TEACHER = [
        'SchoolCalendar' => ['ViewAny', 'View'],
        'Schedule' => ['ViewAny', 'View'],
        'LessonSession' => ['ViewAny', 'View', 'Update'],
        // Presensi hanya berubah lewat scan, jadi guru tidak diberi izin Update.
        'Attendance' => ['ViewAny', 'View', 'Create'],
        'Grade' => ['ViewAny', 'View', 'Create', 'Update', 'Delete', 'DeleteAny'],
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $all = [];

        foreach (self::MODELS as $model) {
            foreach (self::ACTIONS as $action) {
                $all[] = Permission::firstOrCreate(['name' => "{$action}:{$model}", 'guard_name' => 'web'])->name;
            }
        }

        foreach (self::SCAN_PERMISSIONS as $name) {
            $all[] = Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web'])->name;
        }

        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web'])->givePermissionTo($all);

        $teacher = Role::firstOrCreate(['name' => 'teacher', 'guard_name' => 'web']);

        // Bersihkan izin edit presensi yang mungkin sudah terpasang dari versi sebelumnya.
        $teacher->revokePermissionTo('Update:Attendance');
        $teacher->givePermissionTo(self::SCAN_PERMISSIONS);

        foreach (self::TEACHER as $model => $actions) {
            foreach ($actions as $action) {
                $teacher->givePermissionTo("{$action}:{$model}");
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
