# GATE 5 — QA Handover (SIAKAD MA Nur Muhammad Jombang)

- **Proyek:** SIAKAD MA Nur Muhammad Jombang (http://localhost, local)
- **Tanggal:** 2026-12-09
- **Sumber acuan (evidence nyata):** `discovery/data/discovery-{public,admin,guru,murid}.json|md`, `discovery/screenshots/` (36 PNG), `discovery/documents/Discovery_Inventory_SIAKAD.xlsx`, `discovery/documents/Application_Discovery_QA_Handover_SIAKAD.docx`, `discovery/diagrams/*.mmd`.
- **Spesifikasi:** TIDAK TERSEDIA (`latihan/SPESIFIKASI_DEMO.md` tidak ditemukan). **Tanpa membaca kode**.
- **Label bukti:** **Verified** = dibuktikan eksekusi/observasi langsung; **Observed** = terlihat di UI/crawl/screenshot; **Inferred** = kesimpulan tak langsung; **Unknown** = belum diverifikasi. (Tanpa label *Documented*.)

## 1. Daftar Fitur Siap Uji (baseline)

| ID | Fitur | Role uji | Prioritas | Status bukti | Siap uji sebagai |
|---|---|---|---:|---|---|
| F-001 | Lihat landing/profil + CTA Masuk SIAKAD | Public | Low | Observed | Smoke/read-only |
| F-002 | Login email+password (+remember) | Admin,Guru,Murid | Critical | **Verified** | Fungsional (positif) + negatif |
| F-003 | Logout/Sign out | Semua role | High | Observed (tombol) | Fungsional (efek sesi perlu diverifikasi) |
| F-004 | Dashboard ringkasan per role | Admin,Guru,Murid | High | Observed | Smoke/read-only per role |
| F-005 | Lihat daftar nilai | Admin,Guru | High | Observed | Read-only |
| F-006 | Tambah nilai | Admin,Guru | High | Observed (tombol) | Fungsional mutasi (butuh konfirmasi field/aturan) |
| F-007 | Edit/hapus nilai | Admin,Guru | High | Observed (tombol) | Fungsional mutasi |
| F-008 | Ekspor CSV nilai | Admin,Guru | Medium | Observed (tombol) | Fungsional (file/isi) |
| F-009 | Lihat kalender akademik | Admin,Guru | Medium | Observed | Read-only |
| F-010 | Tambah hari libur | Admin | Medium | Observed (tombol) | Fungsional mutasi |
| F-011 | Edit/hapus hari libur | Admin | Medium | Observed | Fungsional mutasi |
| F-012 | Lihat jadwal pelajaran | Admin,Guru | High | Observed | Read-only |
| F-013 | Tambah jadwal | Admin | High | Observed (tombol) | Fungsional mutasi |
| F-014 | Edit/hapus jadwal | Admin | High | Observed | Fungsional mutasi |
| F-015 | Lihat daftar pertemuan | Admin,Guru | High | Observed | Read-only |
| F-016 | Filter pertemuan (hari ini) | Admin,Guru | Medium | Observed | Fungsional filter |
| F-017 | Generate pertemuan | Admin | High | Observed (tombol) | Fungsional mutasi |
| F-018 | Lihat detail pertemuan (info+presensi) | Admin,Guru | High | Observed | Read-only |
| F-019 | Kelola presensi siswa per pertemuan (ubah status) | Admin,Guru | High | Observed (UI) | Fungsional mutasi |
| F-020 | Buat daftar hadir (pertemuan) | Admin,Guru | Medium | Observed (tombol) | Fungsional (output) |
| F-021 | Ekspor CSV presensi pertemuan | Admin,Guru | Medium | Observed (tombol) | Fungsional (file) |
| F-022 | Tab Nilai di detail pertemuan | Admin,Guru | Medium | Observed (tab) | Eksplorasi/Unknown isi |
| F-023 | Scan presensi guru via kamera | Admin | Critical | Observed (tombol) | Fungsional (butuh perangkat) |
| F-024 | Input presensi guru manual/USB scan | Admin | Critical | Observed (input+Kirim) | Fungsional mutasi |
| F-025 | Lihat rekap presensi siswa | Admin,Guru | High | Observed | Read-only |
| F-026 | Edit/hapus presensi siswa (rekap) | Admin | Medium | Observed (tombol) | Fungsional mutasi |
| F-027 | Ekspor CSV presensi siswa | Admin,Guru | Medium | Observed (tombol) | Fungsional (file) |
| F-028 | Lihat rekap presensi guru & tendik | Admin | High | Observed | Read-only |
| F-029 | Ekspor CSV presensi guru & tendik | Admin | Medium | Observed (tombol) | Fungsional (file) |
| F-030 | Lihat daftar surat izin/sakit | Admin | High | Observed | Read-only |
| F-031 | Tambah surat izin/sakit (admin) | Admin | Medium | Observed (tombol) | Fungsional mutasi |
| F-032 | Hapus surat izin/sakit | Admin | Medium | Observed (tombol) | Fungsional mutasi |
| F-033 | Verifikasi/setujui/tolak surat | Admin | High | **Unknown** (aksi tidak eksplisit) | Butuh konfirmasi dulu |
| F-034 | Cetak surat izin/sakit | Admin | Medium | Observed | Read-only/cetak |
| F-035 | Lihat jadwal sendiri | Murid | High | Observed | Read-only |
| F-036 | Lihat nilai sendiri | Murid | High | Observed | Read-only |
| F-037 | Lihat presensi sendiri | Murid | High | Observed | Read-only |
| F-038 | Lihat daftar surat izin/sakit sendiri | Murid | High | Observed | Read-only |
| F-039 | Ajukan surat izin/sakit | Murid | High | Observed (tombol) | Fungsional mutasi |
| F-040 | Lihat kartu QR sendiri (murid) | Murid | Medium | Observed | Read-only |
| F-041 | Lihat kartu QR sendiri (guru) | Guru | Medium | Observed | Read-only |
| F-042 | Cetak kartu pelajar | Murid | Low | Observed | Read-only/cetak |
| F-043 | Cetak kartu guru & tendik | Guru | Low | Observed | Read-only/cetak |
| F-044 | Kontrol akses menu berbasis role | Admin,Guru,Murid | Critical | **Verified** (menu); backend Unknown | Security/akses (positif+negatif URL) |

## 2. Expected Behavior (acuan uji awal)

> Baseline dari observasi UI; bukan spesifikasi resmi. Perilaku aktual yang berbeda dari tabel ini = **discrepancy** (perlu cek ke owner sebelum dilabel bug).

| ID | Expected behavior (ringkas) | Sumber |
|---|---|---|
| F-001 | Landing memuat konten profil & CTA menuju dashboard/login. | Observed |
| F-002 | Email+password valid → redirect ke `/dashboard`; sesi aktif; invalid → tetap di login dengan pesan error (detail error Unknown). | Verified/Observed |
| F-003 | Klik Sign out → sesi berakhir, akses `/dashboard` berikutnya redirect ke login. | Inferred (tombol Observed) |
| F-004 | Dashboard menampilkan widget sesuai role (admin: stat/surat menunggu; guru: pertemuan hari ini; murid: jadwal+nilai). | Observed |
| F-005/012/015/025/028/030 | Tabel daftar tampil dengan kolom sesuai modul; data konsisten. | Observed |
| F-006/013/010/031 | Tombol Tambah membuka form; submit valid menyimpan data & tampil di list; invalid ditolak. | Inferred |
| F-007/011/014/026/032 | Edit mengubah data; Delete menghapus (mungkin konfirmasi) & list terbarui. | Inferred |
| F-008/021/027/029 | Ekspor CSV mengunduh file berisi data sesuai tampilan/filter. | Inferred |
| F-016 | Filter “hari ini” menyaring daftar pertemuan; “Remove filter” mengembalikan daftar. | Observed |
| F-017 | Generate pertemuan membuat pertemuan berdasarkan jadwal pada periode/aturan tertentu. | Inferred |
| F-018 | Detail pertemuan menampilkan header mapel-kelas-tanggal & tabel presensi siswa. | Observed |
| F-019 | Perubahan status presensi (hadir/sakit/izin/alpa, dll) tersimpan. | Inferred |
| F-020 | “Buat Daftar Hadir” menghasilkan daftar hadir (cetak/file) untuk pertemuan. | Inferred |
| F-022 | Tab Nilai menampilkan/mengelola nilai terkait pertemuan/kelas. | Unknown |
| F-023/024 | Scan QR atau input manual kode guru yang valid mencatat presensi guru; kode invalid ditolak. | Inferred |
| F-033 | Admin dapat mengubah status surat (setujui/tolak) dan status terlihat ke murid. | Inferred (perlu konfirmasi) |
| F-034/042/043 | Halaman cetak menampilkan data kartu/surat yang benar dan bisa dicetak. | Observed |
| F-035/036/037/038/040/041 | Halaman “Saya” hanya menampilkan data milik user login. | Inferred |
| F-039 | Murid dapat mengajukan surat izin/sakit; pengajuan masuk ke daftar admin. | Inferred |
| F-044 | Menu/URL hanya dapat diakses role yang berhak; role lain ditolak/redirect. | Verified (menu) / Inferred (URL/backend) |

## 3. Preconditions

- Aplikasi berjalan di `http://localhost` (HTTP 200) dan DB ter-seed (ada data contoh: siswa Budi/Siti/Andi, guru, kelas X-A/XI IPA-1, jadwal, pertemuan, nilai, presensi, 1 surat).
- Akun uji tersedia (dari `.env`, jangan dicetak): `admin@manurmuhammad.sch.id`, `guru.a@manurmuhammad.sch.id`, `budi@manurmuhammad.sch.id` (password sesuai `.env`).
- Browser Chromium/Playwright siap; sesi login dapat disimpan via `npm run auth:save -- <role>` atau login via UI.
- Untuk uji mutasi: gunakan environment local/staging, siapkan data uji terisolasi & mekanisme reset/rollback.
- Untuk F-023: perangkat kamera/QR (atau simulasi input manual F-024 sebagai alternatif).
- Untuk ekspor (F-008/021/027/029): folder download dapat diakses.

## 4. Business Rules (sementara)

| BR ID | Rule | Status | Dampak ke test |
|---|---|---|---|
| BR-001 | `/dashboard` butuh autentikasi; unauthenticated redirect ke `/dashboard/login`. | **Verified** | Assert redirect. |
| BR-002 | Menu dibatasi per role (admin/guru/murid). | **Verified** (menu); Unknown (backend) | Uji visibilitas menu + uji akses URL langsung. |
| BR-003 | Jadwal pelajaran adalah dasar generate pertemuan. | Inferred | Uji F-017 bergantung pada jadwal ada. |
| BR-004 | Pertemuan punya status & presensi siswa (status/waktu scan/surat). | Observed/Inferred | Validasi kolom/status. |
| BR-005 | QR guru dipakai untuk scan presensi guru & tendik oleh admin. | Inferred | Uji F-023/F-024 vs F-041. |
| BR-006 | Surat izin/sakit diajukan murid, diverifikasi admin, dapat dicetak. | Inferred | Uji alur end-to-end F-039→F-033→F-034. |
| BR-007 | Nilai terkait siswa/mapel/kelas/jenis (Tugas/UTS/UAS) dan penilaian. | Observed | Validasi field & tampilan. |
| BR-008 | Kalender akademik berisi hari libur per tahun ajaran. | Observed | Validasi CRUD & tampilan. |
| BR-009 | Kartu QR adalah identitas presensi murid/guru. | Inferred | Cek QR tampil/berisi identitas (isi Unknown). |
| BR-010 | Ekspor CSV tersedia di modul nilai/presensi. | Observed (tombol) | Cek download & konten. |
| BR-011 | Login wajib Email address & Password. | Observed | Validasi required. |
| BR-012 | Bobot/rentang nilai, rumus nilai akhir/kelulusan. | **Unknown** (NEEDS CONFIRMATION) | Jangan assert perhitungan tanpa konfirmasi. |
| BR-013 | Validasi form (rentang nilai, tanggal, duplikat jadwal, format file). | **Unknown** | Uji eksploratif, laporkan temuan faktual. |
| BR-014 | Hak aksi (create/edit/delete/export/generate/verify) per role di backend. | **Unknown** | Wajib uji negatif lintas role. |
| BR-015 | Status surat & transisi (diajukan→disetujui/ditolak) serta siapa yang boleh ubah. | **Unknown** | Konfirmasi sebelum assert. |

## 5. Dependency

| Dependency | Keterangan | Dampak |
|---|---|---|
| Auth/session | Semua fitur dashboard bergantung login berhasil (F-002). | Blocker jika login gagal. |
| Data master | Siswa/guru/kelas/mapel/tahun ajaran/semester harus ada untuk jadwal, pertemuan, nilai, presensi. | Data kosong → test tidak representatif. |
| Jadwal → Pertemuan | Generate/list pertemuan bergantung jadwal (F-013/F-012 → F-017/F-015). | Inferred. |
| Pertemuan → Presensi/Nilai | Presensi per pertemuan & tab nilai bergantung pertemuan (F-018→F-019/F-022). | Observed. |
| Kartu QR Guru → Scan presensi guru | Scan (F-023/F-024) bergantung identitas/QR guru (F-041). | Inferred. |
| Pengajuan murid → Verifikasi admin | F-039 bergantung alur admin F-030/F-033/F-034. | Inferred. |
| Browser permission (kamera) | F-023 butuh izin kamera. | Bisa skip di CI/headless. |
| Waktu/tanggal sistem | Filter “hari ini”, presensi harian, kalender bergantung tanggal (hari uji: 2026-12-09). | Data “hari ini” bisa kosong. |

## 6. Keterbatasan

- Discovery **read-only** (tanpa submit form/klik aksi mutasi) — efek CRUD/generate/scan/export/verifikasi **belum diverifikasi**.
- **Tidak ada spesifikasi** (`SPESIFIKASI_DEMO.md` tidak ada); expected behavior banyak bersifat *Observed/Inferred*.
- **Tidak baca kode** (`latihan/demo-app/` dilarang) — tidak ada konfirmasi skema DB/API/aturan backend.
- Belum diuji: akses URL lintas role (IDOR/authorization), validasi negatif/boundary, upload lampiran surat, performa, aksesibilitas mendalam, keamanan.
- Data contoh kecil; beberapa route filter duplikat karena encoding query.
- Tes mutasi berisiko mengubah data local; butuh seed/reset.
- Pengujian kamera QR (F-023) terbatas di lingkungan headless.

## 7. Hal yang Butuh Konfirmasi (sebelum assert keras / sebelum produksi)

1. Lokasi/isi **SPESIFIKASI_DEMO.md** atau dokumen kebutuhan resmi.
2. **Role resmi** & hak akses aksi (create/edit/delete/export/generate/verify) per role, termasuk apakah “Tendik” akun terpisah.
3. **Business rule nilai**: rentang, bobot, rumus nilai akhir, jenis penilaian yang valid.
4. **Alur generate pertemuan** (F-017): sumber data, periode, idempotensi/duplikat.
5. **Alur presensi**: definisi status (Hadir/Sakit/Izin/Alpa), siapa boleh ubah, apakah scan QR murid ada (belum teramati).
6. **Alur surat izin/sakit**: field wajib, lampiran, status & transisi (diajukan/disetujui/ditolak), notifikasi.
7. **Format/isi ekspor CSV** (nilai/presensi/pertemuan) dan kolom wajib.
8. **Aturan kalender/jadwal**: duplikat, bentrok jam/ruang/guru, hari libur mempengaruhi pertemuan?
9. **Kebijakan akses URL langsung** lintas role (expected: 403/redirect?) dan perilaku session timeout/logout.
10. **Kriteria “lulus uji”** untuk QA Automation (scope modul prioritas, environment, data seed/reset).

## 8. Rekomendasi Urutan Eksekusi QA Automation

1. **Smoke (read-only):** F-001, F-002, F-004, F-044(visibilitas menu), F-005/F-009/F-012/F-015/F-025/F-028/F-030/F-035-F-038/F-040/F-041.
2. **Auth & akses negatif:** F-002 negatif, F-003, F-044 akses URL lintas role.
3. **Mutasi utama (local, terkendali):** F-010/F-013/F-017/F-006/F-019/F-031/F-039.
4. **Scan presensi guru:** F-024 (manual) lalu F-023 (kamera) jika memungkinkan.
5. **Ekspor/cetak:** F-008/F-021/F-027/F-029/F-034/F-042/F-043.
6. **Regresi:** ulang smoke setelah mutasi.

---
*Handover ini disiapkan untuk skill `website-qa-automation-architect` (Tahap 2). Jangan klaim PASS/FAIL tanpa eksekusi nyata; tandai BLOCKED bila precondition/konfirmasi belum ada.* 
