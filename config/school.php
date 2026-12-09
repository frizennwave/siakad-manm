<?php

/*
|--------------------------------------------------------------------------
| Profil Madrasah (landing page publik)
|--------------------------------------------------------------------------
| Identitas (Yayasan, NSM, NPSN, alamat, kontak, kepala madrasah) diambil dari
| kop surat resmi dan dapat diganti lewat .env (SCHOOL_*). Teks "about",
| "vision", "missions", dan "values" di bawah adalah contoh umum, ganti dengan
| profil resmi madrasah.
*/

return [

    'name' => 'Madrasah Aliyah Nur Muhammad',
    'short_name' => 'MA Nur Muhammad',
    'foundation' => env('SCHOOL_FOUNDATION') ?: 'Yayasan Nur Muhammad Wonoayu',
    'location' => 'Wonoayu · Mojoagung · Jombang',
    'city' => 'Jombang',

    // Singkatan untuk nomor surat, mis. 305/E/MA.NM/IX/2023
    'code' => env('SCHOOL_CODE') ?: 'MA.NM',

    'nsm' => env('SCHOOL_NSM') ?: '131235170081',
    'npsn' => env('SCHOOL_NPSN') ?: '70006281',

    'tagline' => env('SCHOOL_TAGLINE') ?: 'Mendidik generasi yang beriman, berilmu, dan berakhlak mulia.',

    'address' => env('SCHOOL_ADDRESS') ?: 'Dsn. Wonoayu Ds. Dukuhmojo Kec. Mojoagung Kab. Jombang',
    'phone' => env('SCHOOL_PHONE') ?: '0321-148-92282',
    'email' => env('SCHOOL_EMAIL') ?: 'manurmuhammad07@gmail.com',
    'whatsapp' => env('SCHOOL_WHATSAPP'),   // nomor internasional tanpa +, mis. 6281234567890
    'maps_url' => env('SCHOOL_MAPS_URL'),

    // Penandatangan surat.
    'headmaster' => [
        'name' => env('SCHOOL_HEADMASTER') ?: 'MIFTACHUL MUFALICH, S.Pd.I',
        'nip' => env('SCHOOL_HEADMASTER_NIP') ?: '-',
    ],

    'social' => [
        'instagram' => env('SCHOOL_INSTAGRAM'),
        'facebook' => env('SCHOOL_FACEBOOK'),
        'youtube' => env('SCHOOL_YOUTUBE'),
    ],

    'about' => [
        'Madrasah Aliyah Nur Muhammad berlokasi di Wonoayu, Mojoagung, Kabupaten Jombang. Kami menyelenggarakan pendidikan menengah yang memadukan ilmu pengetahuan umum dengan nilai-nilai keislaman.',
        'Kami berupaya menciptakan lingkungan belajar yang tertib, hangat, dan mendorong setiap siswa tumbuh sesuai potensinya, dengan dukungan guru dan tenaga kependidikan yang berdedikasi.',
    ],

    'values' => [
        ['title' => 'Beriman', 'text' => 'Menumbuhkan keimanan dan ketakwaan dalam keseharian siswa.', 'icon' => 'heroicon-o-building-library'],
        ['title' => 'Berilmu', 'text' => 'Membekali siswa dengan pengetahuan dan keterampilan untuk masa depan.', 'icon' => 'heroicon-o-book-open'],
        ['title' => 'Berakhlak', 'text' => 'Membentuk karakter yang santun, jujur, dan bertanggung jawab.', 'icon' => 'heroicon-o-sparkles'],
    ],

    'vision' => 'Menjadi madrasah yang unggul dalam prestasi, berkarakter islami, dan berdaya saing.',

    'missions' => [
        'Menyelenggarakan pembelajaran yang bermutu dan berlandaskan nilai-nilai keislaman.',
        'Membangun budaya disiplin, jujur, dan saling menghormati di lingkungan madrasah.',
        'Mengembangkan potensi akademik dan non-akademik siswa secara seimbang.',
        'Memanfaatkan teknologi untuk layanan akademik yang transparan dan efisien.',
    ],

];
