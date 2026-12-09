<?php

namespace App\Http\Controllers;

use App\Models\ClassRoom;
use App\Models\Major;
use App\Models\StudentEnrollment;
use App\Models\Teacher;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;
use Throwable;

class LandingController extends Controller
{
    public function index(): View
    {
        return view('landing.index', $this->data());
    }

    /**
     * Statistik dan program keahlian diambil dari database dan di-cache
     * singkat. Bila database bermasalah, halaman tetap tampil tanpa angka.
     *
     * @return array{stats: array<string, int>, majors: list<string>}
     */
    private function data(): array
    {
        try {
            return Cache::remember('landing.data', 600, function (): array {
                $majors = Major::query()->where('status', true)->orderBy('name')->pluck('name')->all();

                return [
                    'stats' => [
                        'students' => StudentEnrollment::query()->where('status', 'active')->count(),
                        'teachers' => Teacher::query()->where('status', true)->count(),
                        'classes' => ClassRoom::query()
                            ->whereHas('academic_year', fn ($query) => $query->where('status', true))
                            ->count(),
                        'majors' => count($majors),
                    ],
                    'majors' => $majors,
                ];
            });
        } catch (Throwable $e) {
            report($e);

            return ['stats' => [], 'majors' => []];
        }
    }
}
