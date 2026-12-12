<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400"></a></p>
<h1 align="center">Sistem Informasi Akademik<br>MA Nur Muhammad</h1>
<hr>

**Sistem Informasi Akademik & Presensi Terpadu (SIAKAD)** untuk Madrasah Aliyah Nur Muhammad, Wonoayu, Mojoagung, Jombang, berbasis **Web** (Laravel + Filament).

Project ini membantu pengelolaan data akademik dan presensi sekolah dalam satu sistem terintegrasi. Sistem memanfaatkan **QR Code** untuk presensi siswa, presensi guru/tenaga kependidikan, dan surat izin/sakit yang dapat dipindai.

> **Status ruang lingkup:** versi saat ini adalah **aplikasi web** (dashboard admin, guru, dan siswa) beserta endpoint REST API autentikasi. Aplikasi **mobile** yang tercantum pada rancangan awal belum menjadi bagian repositori ini.

## Fitur Utama

### Admin / Tata Usaha
- Master data: tahun ajaran, jurusan, mata pelajaran, guru & tendik (beserta penugasan mengajar), siswa, kelas, dan penempatan siswa.
- Impor data siswa dari CSV; ekspor CSV untuk nilai, presensi siswa, presensi guru/tendik, dan presensi per pertemuan.
- Kalender akademik (hari libur) dan jadwal pelajaran dengan pencegahan jadwal bentrok.
- Generate pertemuan otomatis dari jadwal mingguan (melewati hari libur, tanpa duplikasi).
- Scan presensi guru/tendik (kamera atau input manual); scan setelah 07:15 dicatat terlambat.
- Verifikasi (setujui/tolak), penerbitan, dan cetak Surat Izin/Sakit ber-QR Code.
- Cetak kartu QR siswa dan guru; reset QR.

### Guru / Tenaga Kependidikan
- Melihat kalender akademik dan jadwal.
- Membuat daftar hadir dan memindai QR kartu siswa atau QR surat izin/sakit pada pertemuan yang diampu.
- Input dan kelola nilai (Tugas, UTS, UAS; 0 sampai 100) pada penugasan miliknya.
- Kartu QR pribadi untuk presensi guru/tendik.

### Siswa / Wali Murid
- Melihat jadwal, nilai, dan riwayat presensi sendiri.
- Mengajukan surat izin/sakit dan memantau statusnya.
- Kartu QR pribadi yang dapat dicetak.

### Belum tersedia (rencana pengembangan)
- Aplikasi mobile (scan presensi di perangkat, login via QR kartu, multi-account switching untuk wali murid).
- Impor/ekspor Excel dan PDF (saat ini CSV).
- QR guru dinamis berkedaluwarsa.

## Teknologi

| Komponen | Teknologi |
|---|---|
| Bahasa / Framework | PHP 8.3+, Laravel 13 |
| Dashboard | Filament 5, Livewire 4 |
| Hak akses | Spatie Permission, Filament Shield |
| API | Laravel Sanctum |
| Database | MySQL 8.4 |
| Front-end | Vite, Tailwind CSS 4 |
| Lingkungan | Docker / Laravel Sail |
| Kualitas kode | Laravel Pint, PHPStan (Larastan), Pest |
| Pengujian UI | Playwright (folder `QA/`) |

## Pengguna

1. **Admin / Tata Usaha**: mengelola data dan administrasi.
2. **Guru / Tenaga Kependidikan**: presensi siswa, nilai, dan kartu QR pribadi.
3. **Siswa / Wali Murid**: melihat presensi dan informasi akademik, serta mengajukan surat.

## Instalasi

```bash
# 1. Salin konfigurasi lingkungan
cp .env.example .env

# 2. Jalankan container (Sail), lalu pasang dependensi
./vendor/bin/sail up -d          # atau: composer install terlebih dahulu bila vendor belum ada
./vendor/bin/sail composer install
./vendor/bin/sail artisan key:generate

# 3. Migrasi dan data contoh
./vendor/bin/sail artisan migrate:fresh --seed

# 4. Front-end
./vendor/bin/sail npm install
./vendor/bin/sail npm run build
```

Aplikasi dapat diakses pada `http://localhost`, dengan dashboard di `/dashboard`. Pastikan `.env` memakai `DB_CONNECTION=mysql`.

Akun contoh dibuat oleh `database/seeders/DatabaseSeeder.php`, antara lain:

| Peran | Email |
|---|---|
| Admin | `admin@manurmuhammad.sch.id` |
| Guru | `guru.a@manurmuhammad.sch.id` |
| Siswa | `budi@manurmuhammad.sch.id` |

Kata sandi mengikuti definisi `UserFactory`; gunakan hanya untuk pengembangan dan ganti sebelum produksi.

## Pengujian dan Kualitas Kode

```bash
composer lint        # format kode (Pint)
composer types:check # analisis statis (PHPStan)
composer test        # Pint --test, PHPStan, dan php artisan test
```

CI (GitHub Actions) menjalankan pemeriksaan yang sama. Test otomatis Pest berada di `tests/Feature`.

**Pengujian antarmuka (QA, Playwright)** berada di folder [`QA`](./QA). Hasil terakhir (9 Desember 2026): dari 71 test case terdaftar, 17 dieksekusi dengan **13 Pass** dan **4 Fail**; keempat Fail dianalisis sebagai kesalahan skrip uji/kendala eksekusi, bukan bug aplikasi. Cakupan eksekusi baru 23,94%, sehingga sisa test case masih perlu dijalankan. Laporan lengkap: `QA/reports/Website_QA_Testing_Report`.

## Screenshot

Initial Project
![initial-project](./docs/images/initial-project.png)

Screenshot hasil implementasi per fitur tersedia pada laporan dokumentasi aplikasi dan pada `QA/discovery/screenshots`.

---

## Kendala & Solusi

| Kendala | Solusi |
|---|---|
| Presensi manual berpotensi menyebabkan kesalahan dan manipulasi data | Presensi berbasis QR Code dengan alur scan terpusat pada satu service (`AttendanceScanService`) |
| Data akademik dan presensi perlu dikelola dalam satu sistem | Satu dashboard Filament dengan basis data MySQL dan hak akses per peran |
| Siswa tidak boleh berada di dua kelas aktif sekaligus | Kolom virtual `active_marker` dengan indeks unik pada `student_enrollments` |
| Jadwal guru/kelas dapat bentrok | Validasi bentrok saat menyimpan jadwal (`Schedule::findConflict`) |
| Surat izin/sakit perlu dapat diverifikasi keasliannya | Token QR berawalan `ABS-` yang hanya berlaku bila surat berstatus terbit dan belum kedaluwarsa (3 hari) |
| QR Code perlu mencegah pemalsuan | Token acak unik per siswa, guru, dan surat; token dapat di-reset |

---

## Dokumen Pendukung

Dokumen pendukung tersedia di folder [`docs`](./docs) (proposal, use case, activity, sequence, dan class diagram, LKP, serta screenshot) dan [`QA`](./QA) (discovery, skrip uji, bukti, dan laporan pengujian).

---

## Status

🚧 **Development**

Project ini dikembangkan sebagai tugas perkuliahan sekaligus implementasi Sistem Informasi Akademik dan Presensi Terpadu untuk MA Nur Muhammad Jombang.
