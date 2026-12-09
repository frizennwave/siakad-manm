<?php

namespace App\Filament\Dashboard\Resources\Teachers\Pages;

use App\Filament\Dashboard\Resources\Teachers\TeacherResource;
use App\Models\Teacher;
use App\Models\User;
use App\Services\QrTokenService;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class ManageTeachers extends ManageRecords
{
    protected static string $resource = TeacherResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tambah Data Guru')
                ->using(function (array $data): Model {
                    return DB::transaction(function () use ($data): Teacher {
                        $user = User::create([
                            'name' => $data['name'],
                            'email' => $data['email'],
                            'password' => $data['password'],
                            'email_verified_at' => null,
                        ]);

                        $user->assignRole('teacher');

                        // $user->sendEmailVerificationNotification();

                        $teacher = Teacher::create([
                            'user_id' => $user->id,
                            'nip' => $data['nip'] ?: null,
                            'position' => $data['position'],
                            'gender' => $data['gender'] ?? null,
                            'address' => $data['address'] ?? null,
                            'status' => $data['status'],
                        ]);

                        app(QrTokenService::class)->ensureForTeacher($teacher);

                        return $teacher;
                    });
                }),
        ];
    }
}
