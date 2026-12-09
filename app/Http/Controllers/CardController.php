<?php

namespace App\Http\Controllers;

use App\Models\AbsenceLetter;
use App\Models\AcademicYear;
use App\Models\Student;
use App\Models\Teacher;
use App\Services\QrImage;
use App\Services\QrTokenService;
use App\Services\StudentPortal;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class CardController extends Controller
{
    public function __construct(
        private readonly QrTokenService $qr,
        private readonly QrImage $image,
    ) {}

    public function students(Request $request): View
    {
        $ids = $this->ids($request);

        abort_if($ids->isEmpty(), 404);

        // Siswa boleh mencetak kartunya sendiri; selain itu perlu izin.
        $ownStudentId = $request->user()?->student?->getKey();

        if ($ownStudentId === null || $ids->count() !== 1 || $ids->first() !== $ownStudentId) {
            $this->authorizeAction($request, 'View:Student');
        }

        $year = AcademicYear::query()->where('status', true)->value('year');

        $cards = Student::query()
            ->with(['user', 'enrollments' => fn ($query) => $query->where('status', 'active')->with('classRoom')])
            ->whereKey($ids)
            ->get()
            ->map(fn (Student $student): array => [
                'name' => $student->user->name,
                'role' => 'Siswa',
                'rows' => [
                    'NIS' => $student->nis,
                    'Kelas' => $student->enrollments->first()?->classRoom?->name ?? '-',
                    'Tahun Ajaran' => $year ?? '-',
                ],
                'qr' => $this->image->dataUri($this->qr->ensureForStudent($student)->token),
                'rules' => [
                    'Kartu ini milik MA Nur Muhammad dan hanya berlaku untuk pemegang yang tertera.',
                    'Bawa kartu setiap hari dan tunjukkan kode QR kepada guru saat presensi.',
                    'Jaga kerahasiaan kode QR dan jangan dipinjamkan kepada orang lain.',
                ],
            ]);

        return view('cards.index', ['title' => 'Kartu Pelajar', 'cards' => $cards]);
    }

    public function teachers(Request $request): View
    {
        $ids = $this->ids($request);

        abort_if($ids->isEmpty(), 404);

        // Guru/tendik boleh mencetak kartunya sendiri; selain itu perlu izin.
        $ownTeacherId = $request->user()?->teacher?->getKey();

        if ($ownTeacherId === null || $ids->count() !== 1 || $ids->first() !== $ownTeacherId) {
            $this->authorizeAction($request, 'View:Teacher');
        }

        $cards = Teacher::query()
            ->with('user')
            ->whereKey($ids)
            ->get()
            ->map(fn (Teacher $teacher): array => [
                'name' => $teacher->user->name,
                'role' => 'Guru & Tendik',
                'rows' => [
                    'NIP' => $teacher->nip ?: '-',
                    'Jabatan' => $teacher->position,
                ],
                'qr' => $this->image->dataUri($this->qr->ensureForTeacher($teacher)->token),
                'rules' => [
                    'Kartu ini milik MA Nur Muhammad dan hanya berlaku untuk pemegang yang tertera.',
                    'Pindaikan kode QR kepada petugas presensi setiap hari kerja.',
                    'Jaga kerahasiaan kode QR dan jangan dipinjamkan kepada orang lain.',
                ],
            ]);

        return view('cards.index', ['title' => 'Kartu Guru & Tendik', 'cards' => $cards]);
    }

    public function letter(Request $request, AbsenceLetter $absenceLetter): View
    {
        // Pemilik surat (siswa) boleh mencetak suratnya sendiri; selain itu perlu izin.
        if ($request->user()?->student?->getKey() !== $absenceLetter->student_id) {
            $this->authorizeAction($request, 'View:AbsenceLetter');
        }

        abort_unless($absenceLetter->status === 'issued' && $absenceLetter->qr_token, 404);

        $absenceLetter->load(['student.user', 'verifiedBy']);

        $issuedAt = $absenceLetter->issued_at;
        $romans = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];

        return view('letters.print', [
            'letter' => $absenceLetter,
            'classRoom' => app(StudentPortal::class)->classRoom($absenceLetter->student),
            // Mengikuti pola nomor surat resmi, mis. 305/E/MA.NM/IX/2023
            'number' => sprintf(
                '%03d/E/%s/%s/%s',
                $absenceLetter->getKey(),
                config('school.code'),
                $romans[$issuedAt->month - 1],
                $issuedAt->year,
            ),
            'qr' => $this->image->dataUri($absenceLetter->qr_token),
        ]);
    }

    private function authorizeAction(Request $request, string $permission): void
    {
        $user = $request->user();

        abort_unless($user !== null, 401);
        abort_unless($user->hasRole('admin') || $user->can($permission), 403);
    }

    /**
     * @return Collection<int, int>
     */
    private function ids(Request $request): Collection
    {
        return collect(explode(',', (string) $request->query('ids')))
            ->map(fn (string $id): int => (int) $id)
            ->filter()
            ->unique()
            ->take(200)
            ->values();
    }
}
