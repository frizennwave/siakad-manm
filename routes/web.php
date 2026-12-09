<?php

use App\Http\Controllers\CardController;
use App\Http\Controllers\LandingController;
use Illuminate\Support\Facades\Route;

// Landing page publik (company profile), tanpa login.
Route::get('/', [LandingController::class, 'index'])->name('landing');

// Halaman cetak untuk panel admin. Otorisasi dicek per permission di controller.
Route::prefix('dashboard/print')->group(function (): void {
    Route::get('cards/students', [CardController::class, 'students'])->name('cards.students');
    Route::get('cards/teachers', [CardController::class, 'teachers'])->name('cards.teachers');
    Route::get('letters/{absenceLetter}', [CardController::class, 'letter'])->name('letters.print');
});
