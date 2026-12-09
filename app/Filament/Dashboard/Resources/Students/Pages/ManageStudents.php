<?php

namespace App\Filament\Dashboard\Resources\Students\Pages;

use App\Filament\Dashboard\Resources\Students\StudentResource;
use App\Models\Student;
use App\Models\User;
use App\Services\QrTokenService;
use App\Support\CsvExport;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class ManageStudents extends ManageRecords
{
    protected static string $resource = StudentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('template')
                ->label('Unduh Template CSV')
                ->icon('heroicon-o-document-arrow-down')
                ->color('gray')
                ->action(fn () => CsvExport::download(
                    'template-impor-siswa.csv',
                    ['nis', 'name', 'email', 'password'],
                    [['260101', 'Nama Siswa', 'siswa@example.com', 'password-min-8']],
                )),
            Action::make('import')
                ->label('Impor CSV')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('gray')
                ->visible(fn (): bool => auth()->user()?->can('Create:Student') ?? false)
                ->modalDescription('Kolom wajib: nis, name, email, password (minimal 8 karakter). Baris yang tidak valid dilewati.')
                ->schema([
                    FileUpload::make('file')
                        ->label('File CSV')
                        ->acceptedFileTypes(['text/csv', 'text/plain', 'application/vnd.ms-excel'])
                        ->storeFiles(false)
                        ->required(),
                ])
                ->action(function (array $data): void {
                    $this->importStudents($data['file']->getRealPath());
                }),
            CreateAction::make()
                ->label('Tambah Data Siswa')
                ->using(function (array $data): Model {
                    return DB::transaction(function () use ($data): Student {
                        $user = User::create([
                            'name' => $data['name'],
                            'email' => $data['email'],
                            'password' => $data['password'],
                            'email_verified_at' => null,
                        ]);

                        $user->assignRole('student');

                        $student = Student::create([
                            'user_id' => $user->id,
                            'nis' => $data['nis'],
                            'gender' => $data['gender'] ?? null,
                            'address' => $data['address'] ?? null,
                        ]);

                        app(QrTokenService::class)->ensureForStudent($student);

                        return $student;
                    });
                }),
        ];
    }

    private function importStudents(string $path): void
    {
        $handle = fopen($path, 'r');

        if ($handle === false) {
            Notification::make()->danger()->title('File tidak dapat dibaca')->send();

            return;
        }

        $header = fgetcsv($handle);

        // Buang BOM UTF-8 dan samakan huruf kecil.
        $header = array_map(
            fn ($column): string => strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $column))),
            $header ?: [],
        );

        if (array_diff(['nis', 'name', 'email', 'password'], $header) !== []) {
            fclose($handle);

            Notification::make()
                ->danger()
                ->title('Header CSV tidak sesuai')
                ->body('Kolom wajib: nis, name, email, password.')
                ->send();

            return;
        }

        $created = 0;
        $errors = [];
        $line = 1;

        while (($row = fgetcsv($handle)) !== false) {
            $line++;

            if (count($row) !== count($header)) {
                $errors[] = "Baris {$line}: jumlah kolom tidak sesuai.";

                continue;
            }

            $values = array_map('trim', array_combine($header, $row));

            $validator = Validator::make($values, [
                'nis' => ['required', 'max:30', Rule::unique('students', 'nis')],
                'name' => ['required', 'max:255'],
                'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
                'password' => ['required', 'min:8', 'max:255'],
            ]);

            if ($validator->fails()) {
                $errors[] = "Baris {$line}: ".$validator->errors()->first();

                continue;
            }

            DB::transaction(function () use ($values): void {
                $user = User::create([
                    'name' => $values['name'],
                    'email' => $values['email'],
                    'password' => $values['password'],
                    'email_verified_at' => null,
                ]);

                $user->assignRole('student');

                $student = Student::create([
                    'user_id' => $user->id,
                    'nis' => $values['nis'],
                ]);

                app(QrTokenService::class)->ensureForStudent($student);
            });

            $created++;
        }

        fclose($handle);

        $notification = Notification::make()
            ->title("{$created} siswa berhasil diimpor")
            ->body($errors === [] ? null : implode("\n", array_slice($errors, 0, 5)).(count($errors) > 5 ? "\n…dan ".(count($errors) - 5).' baris lain.' : ''));

        ($errors === [] ? $notification->success() : $notification->warning())->persistent()->send();
    }
}
