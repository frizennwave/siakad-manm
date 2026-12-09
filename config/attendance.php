<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Batas keterlambatan guru & tendik (format H:i, zona waktu aplikasi)
    |--------------------------------------------------------------------------
    | Scan setelah jam ini dicatat sebagai "late" (terlambat).
    */
    'teacher_late_after' => env('ATTENDANCE_TEACHER_LATE_AFTER', '07:15'),

    /*
    |--------------------------------------------------------------------------
    | Masa berlaku surat izin/sakit (hari, dihitung dari tanggal terbit)
    |--------------------------------------------------------------------------
    | Surat yang sudah lewat masa berlaku tidak dapat dipindai untuk presensi.
    */
    'letter_valid_days' => (int) env('ATTENDANCE_LETTER_VALID_DAYS', 3),

];
