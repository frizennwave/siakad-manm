#!/usr/bin/env python3
"""Generate discovery documents (DOCX/XLSX/Mermaid) from QA/discovery/data/*.json.
Re-runnable: python3 scripts/generate-discovery-docs.py
"""
from __future__ import annotations
import json, os, datetime as dt
from pathlib import Path

from docx import Document
from docx.shared import Inches, Pt, Cm, RGBColor
from docx.enum.style import WD_STYLE_TYPE
from docx.enum.text import WD_ALIGN_PARAGRAPH
from openpyxl import Workbook
from openpyxl.styles import Font, PatternFill, Alignment, Border, Side
from openpyxl.utils import get_column_letter
from openpyxl.formatting.rule import CellIsRule

ROOT = Path(__file__).resolve().parents[1]
DATA = ROOT / 'discovery' / 'data'
DOCS = ROOT / 'discovery' / 'documents'
DIAG = ROOT / 'discovery' / 'diagrams'
SHOTS = ROOT / 'discovery' / 'screenshots'
TODAY = dt.date(2026, 12, 9).isoformat()  # workspace date
GENERATED = dt.datetime.now().isoformat(timespec='seconds')

STATUS_NOTE = (
    "Label bukti: Verified = dibuktikan oleh eksekusi/observasi langsung yang berhasil; "
    "Observed = terlihat di UI/screenshot/crawl; Inferred = kesimpulan dari bukti tidak langsung; "
    "Unknown = belum dapat diverifikasi. Tidak ada label Documented (spesifikasi tidak tersedia)."
)

PAGES = [
    ["PG-001","/","Landing/Profil Madrasah","public","H1 MA Nur Muhammad; section Tentang/Program/SIAKAD/Kontak; CTA Masuk SIAKAD","","-","Observed","P001_public_home.png"],
    ["PG-002","/dashboard/login","Login SIAKAD","public (redirect dari /dashboard)","Form Email*(email), Password*(password), Remember me; tombol Sign in","1 (email,password,checkbox)","-","Verified (login sukses 3 role); field/form Observed","P002_public_dashboard-login.png"],
    ["PG-003","/dashboard","Beranda/Dashboard (kontekstual per role)","admin,guru,murid","Widget/stat & tabel ringkasan berbeda per role (admin: stat+chart+surat menunggu; guru: pertemuan hari ini; murid: jadwal hari ini+nilai terbaru)","1 (filter internal)","Tabel ringkasan per role","Observed","P001_admin_dashboard.png; P001_guru_dashboard.png; P001_murid_dashboard.png"],
    ["PG-004","/dashboard/grades","Nilai (manajemen)","admin,guru","Tabel nilai (4 row); tombol Tambah Nilai, Ekspor CSV, Edit/Delete","1","SISWA,NIS,MAPEL,KELAS,JENIS,PENILAIAN,NILAI (4)","Observed","P002_admin_grades.png; P002_guru_grades.png"],
    ["PG-005","/dashboard/school-calendars","Kalender Akademik","admin,guru","Tabel (2 row); admin ada Tambah Hari Libur, Edit/Delete; guru tanpa tombol tambah teramati","1","TANGGAL,NAMA,JENIS,TAHUN AJARAN (2)","Observed","P003_admin_school-calendars.png; P003_guru_school-calendars.png"],
    ["PG-006","/dashboard/schedules","Jadwal Pelajaran","admin,guru","Tabel (5 row); admin ada Tambah Jadwal, Edit/Delete","1","HARI,JAM,MAPEL,KELAS,GURU,SEMESTER (5)","Observed","P004_admin_schedules.png; P004_guru_schedules.png"],
    ["PG-007","/dashboard/lesson-sessions","Pertemuan (daftar)","admin,guru","Tabel (3/2 row); admin ada Generate Pertemuan","1","TANGGAL,JAM,MAPEL,KELAS,GURU,STATUS,PRESENSI (3)","Observed","P005_admin_lesson-sessions.png; P005_guru_lesson-sessions.png"],
    ["PG-008","/dashboard/lesson-sessions?filters[today][isActive]=true","Pertemuan (filter hari ini)","admin,guru","Filter aktif, 0 row, Remove filter","1","kolom sama, 0 row","Observed","P010_admin_...isActive-true.png; P008_guru_...isActive-true.png"],
    ["PG-009","/dashboard/lesson-sessions/{id}","Detail Pertemuan","admin (id 1-3), guru (1-2)","Header Mapel–Kelas–Tanggal; tab Presensi Siswa/Nilai; Buat Daftar Hadir, Ekspor CSV; tabel SISWA,NIS,STATUS,WAKTU SCAN,SURAT","1","SISWA,NIS,STATUS,WAKTU SCAN,SURAT (1-2)","Observed","P011-P013_admin; P009-P010_guru"],
    ["PG-010","/dashboard/scan-teacher-attendance","Scan Presensi Guru & Tendik","admin","Tombol Mulai Kamera; input manual/USB + Kirim; ringkasan/riwayat scan","2 (kamera+input manual)","-","Observed","P006_admin_scan-teacher-attendance.png"],
    ["PG-011","/dashboard/attendances","Presensi Siswa (rekap)","admin,guru","Tabel (4/3 row); Ekspor CSV; admin tampak Edit/Delete","1","TANGGAL,SISWA,NIS,KELAS,MAPEL,STATUS,WAKTU SCAN (4)","Observed","P007_admin_attendances.png; P006_guru_attendances.png"],
    ["PG-012","/dashboard/teacher-attendances","Presensi Guru & Tendik (rekap)","admin","Tabel (3 row); Ekspor CSV","1","TANGGAL,NAMA,JABATAN,JAM MASUK,STATUS (3)","Observed","P008_admin_teacher-attendances.png"],
    ["PG-013","/dashboard/absence-letters","Surat Izin & Sakit (manajemen)","admin","Tabel (1 row); Tambah Surat, Delete; link ke cetak surat","1","DIAJUKAN,SISWA,NIS,JENIS,ALASAN,STATUS (1)","Observed","P009_admin_absence-letters.png"],
    ["PG-014","/dashboard/my-schedule","Jadwal Saya","murid","Tabel (3 row) read-only","1","HARI,JAM,MAPEL,GURU,SEMESTER (3)","Observed","P002_murid_my-schedule.png"],
    ["PG-015","/dashboard/my-grades","Nilai Saya","murid","Tabel (5 row, ada Summary) read-only","1","MAPEL,JENIS,PENILAIAN,NILAI,Summary (5)","Observed","P003_murid_my-grades.png"],
    ["PG-016","/dashboard/my-attendance","Presensi Saya","murid","Tabel (2 row) read-only","1","TANGGAL,MAPEL,JAM,STATUS,WAKTU SCAN (2)","Observed","P004_murid_my-attendance.png"],
    ["PG-017","/dashboard/my-letters","Surat Izin & Sakit Saya","murid","Empty state + tombol Ajukan Surat","1","DIAJUKAN,JENIS,ALASAN,STATUS (0)","Observed","P005_murid_my-letters.png"],
    ["PG-018","/dashboard/my-qr-card","Kartu QR Saya (murid)","murid","Halaman kartu QR","1","-","Observed","P006_murid_my-qr-card.png"],
    ["PG-019","/dashboard/teacher-qr-card","Kartu QR Saya (guru)","guru","Halaman kartu QR","1","-","Observed","P007_guru_teacher-qr-card.png"],
    ["PG-020","/dashboard/print/cards/students?ids=1","Cetak Kartu Pelajar","murid","Tombol Cetak; tampilan kartu","0","-","Observed","P007_murid_print-cards-students.png"],
    ["PG-021","/dashboard/print/cards/teachers?ids=1","Cetak Kartu Guru & Tendik","guru","Tombol Cetak; tampilan kartu","0","-","Observed","P011_guru_print-cards-teachers.png"],
    ["PG-022","/dashboard/print/letters/1","Cetak Surat (Sakit)","admin","Tombol Cetak; detail surat sakit siswa","0","info surat","Observed","P014_admin_print-letters-1.png"],
]

FEATURES = [
    ["F-001","Lihat landing/profil madrasah & navigasi CTA","PG-001","Public","Buka /","Halaman tampil, CTA ke dashboard/login","Observed","Low"],
    ["F-002","Login (email+password, remember me)","PG-002","Admin/Guru/Murid","Isi email+password lalu Sign in","Masuk ke /dashboard sesuai role","Verified","Critical"],
    ["F-003","Logout/Sign out","Layout dashboard","Admin/Guru/Murid","Klik Sign out","Sesi berakhir & kembali ke login","Observed (tombol ada); efek Unknown","High"],
    ["F-004","Lihat dashboard ringkasan per role","PG-003","Admin/Guru/Murid","Login lalu buka dashboard","Widget/ringkasan tampil sesuai role","Observed","High"],
    ["F-005","Lihat daftar nilai","PG-004","Admin/Guru","Buka menu Nilai","Tabel nilai tampil","Observed","High"],
    ["F-006","Tambah nilai","PG-004","Admin/Guru","Klik Tambah Nilai lalu simpan","Data nilai baru tersimpan","Observed (tombol); submit/validasi Unknown","High"],
    ["F-007","Edit/hapus nilai","PG-004","Admin/Guru","Klik Edit/Delete","Data berubah/terhapus","Observed (tombol); efek Unknown","High"],
    ["F-008","Ekspor CSV nilai","PG-004","Admin/Guru","Klik Ekspor CSV","File CSV terunduh","Observed (tombol); hasil Unknown","Medium"],
    ["F-009","Lihat kalender akademik","PG-005","Admin/Guru","Buka Kalender Akademik","Daftar hari libur tampil","Observed","Medium"],
    ["F-010","Tambah hari libur","PG-005","Admin","Klik Tambah Hari Libur lalu simpan","Hari libur tersimpan","Observed (tombol); submit Unknown","Medium"],
    ["F-011","Edit/hapus hari libur","PG-005","Admin","Klik Edit/Delete","Data berubah/terhapus","Observed; efek Unknown","Medium"],
    ["F-012","Lihat jadwal pelajaran","PG-006","Admin/Guru","Buka Jadwal Pelajaran","Tabel jadwal tampil","Observed","High"],
    ["F-013","Tambah jadwal","PG-006","Admin","Klik Tambah Jadwal lalu simpan","Jadwal tersimpan","Observed (tombol); submit Unknown","High"],
    ["F-014","Edit/hapus jadwal","PG-006","Admin","Klik Edit/Delete","Jadwal berubah/terhapus","Observed; efek Unknown","High"],
    ["F-015","Lihat daftar pertemuan","PG-007","Admin/Guru","Buka Pertemuan","Daftar pertemuan tampil","Observed","High"],
    ["F-016","Filter pertemuan (hari ini)","PG-008","Admin/Guru","Aktifkan filter hari ini","Daftar terfilter","Observed","Medium"],
    ["F-017","Generate pertemuan","PG-007/008","Admin","Klik Generate Pertemuan","Pertemuan ter-generate","Observed (tombol); efek Unknown","High"],
    ["F-018","Lihat detail pertemuan (info+presensi)","PG-009","Admin/Guru","Buka item pertemuan","Detail & tabel presensi tampil","Observed","High"],
    ["F-019","Kelola presensi siswa per pertemuan","PG-009","Admin/Guru","Ubah status presensi siswa","Status presensi tersimpan","Observed (UI ada); aksi ubah Unknown","High"],
    ["F-020","Buat daftar hadir (pertemuan)","PG-009","Admin/Guru","Klik Buat Daftar Hadir","Daftar hadir dibuat/terunduh","Observed (tombol); output Unknown","Medium"],
    ["F-021","Ekspor CSV presensi pertemuan","PG-009","Admin/Guru","Klik Ekspor CSV","CSV terunduh","Observed (tombol); hasil Unknown","Medium"],
    ["F-022","Tab Nilai di detail pertemuan","PG-009","Admin/Guru","Buka tab Nilai","Konten nilai tampil/dapat dikelola","Observed (tab ada); isi/aksi Unknown","Medium"],
    ["F-023","Scan presensi guru via kamera","PG-010","Admin","Klik Mulai Kamera dan scan QR","Presensi guru tercatat","Observed (tombol); fungsi scan Unknown","Critical"],
    ["F-024","Input presensi guru manual/USB scan","PG-010","Admin","Input kode lalu Kirim","Presensi guru tercatat","Observed (input+Kirim); submit Unknown","Critical"],
    ["F-025","Lihat rekap presensi siswa","PG-011","Admin/Guru","Buka Presensi Siswa","Rekap tampil","Observed","High"],
    ["F-026","Edit/hapus presensi siswa (rekap)","PG-011","Admin","Klik Edit/Delete","Data berubah/terhapus","Observed; efek Unknown","Medium"],
    ["F-027","Ekspor CSV presensi siswa","PG-011","Admin/Guru","Klik Ekspor CSV","CSV terunduh","Observed; hasil Unknown","Medium"],
    ["F-028","Lihat rekap presensi guru & tendik","PG-012","Admin","Buka Presensi Guru & Tendik","Rekap tampil","Observed","High"],
    ["F-029","Ekspor CSV presensi guru & tendik","PG-012","Admin","Klik Ekspor CSV","CSV terunduh","Observed; hasil Unknown","Medium"],
    ["F-030","Lihat daftar surat izin/sakit","PG-013","Admin","Buka Surat Izin & Sakit","Daftar surat tampil","Observed","High"],
    ["F-031","Tambah surat izin/sakit (admin)","PG-013","Admin","Klik Tambah Surat lalu simpan","Surat tersimpan","Observed (tombol); form/submit Unknown","Medium"],
    ["F-032","Hapus surat izin/sakit","PG-013","Admin","Klik Delete","Surat terhapus","Observed; efek Unknown","Medium"],
    ["F-033","Verifikasi/setujui/tolak surat","PG-013","Admin","Aksi verifikasi pada surat","Status surat berubah","Unknown (aksi verifikasi tidak terlihat eksplisit)","High"],
    ["F-034","Cetak surat izin/sakit","PG-022","Admin","Buka/cetak surat","Halaman cetak surat tampil","Observed","Medium"],
    ["F-035","Lihat jadwal sendiri","PG-014","Murid","Buka Jadwal Saya","Jadwal tampil","Observed","High"],
    ["F-036","Lihat nilai sendiri","PG-015","Murid","Buka Nilai Saya","Nilai tampil","Observed","High"],
    ["F-037","Lihat presensi sendiri","PG-016","Murid","Buka Presensi Saya","Presensi tampil","Observed","High"],
    ["F-038","Lihat daftar surat izin/sakit sendiri","PG-017","Murid","Buka Surat Izin Saya","Daftar/status tampil","Observed","High"],
    ["F-039","Ajukan surat izin/sakit","PG-017","Murid","Klik Ajukan Surat lalu kirim","Pengajuan tersimpan/menunggu verifikasi","Observed (tombol); form/submit Unknown","High"],
    ["F-040","Lihat kartu QR sendiri (murid)","PG-018","Murid","Buka Kartu QR Saya","Kartu QR tampil","Observed","Medium"],
    ["F-041","Lihat kartu QR sendiri (guru)","PG-019","Guru","Buka Kartu QR Saya","Kartu QR tampil","Observed","Medium"],
    ["F-042","Cetak kartu pelajar","PG-020","Murid","Buka cetak kartu","Halaman cetak kartu tampil","Observed","Low"],
    ["F-043","Cetak kartu guru & tendik","PG-021","Guru","Buka cetak kartu","Halaman cetak kartu tampil","Observed","Low"],
    ["F-044","Kontrol akses menu berbasis role","PG-003..PG-019","Admin/Guru/Murid","Login tiap role","Menu sesuai role","Verified (menu berbeda teramati); enforcement URL/backend Unknown","Critical"],
]

ROLES = [
    ["R-001","Public (pengunjung)","Akses landing & login","Landing, Login","Semua halaman dashboard (redirect ke login)","Tidak perlu login","Observed"],
    ["R-002","Administrator","Kelola operasional akademik & presensi","Dashboard, Nilai, Kalender, Jadwal, Pertemuan(+Generate), Scan Presensi Guru, Presensi Siswa, Presensi Guru & Tendik, Surat Izin & Sakit, cetak surat","Menu murid (self-service) tidak teramati","Login email+password","Verified (login & navigasi)"],
    ["R-003","Guru","Kelola pembelajaran/presensi/nilai kelasnya","Dashboard, Nilai, Kalender(lihat), Jadwal(lihat), Pertemuan, Presensi Siswa, Kartu QR Saya, cetak kartu guru","Scan Presensi Guru, Presensi Guru & Tendik, Surat admin, menu murid tidak teramati","Login email+password","Verified (login & navigasi)"],
    ["R-004","Murid/Siswa","Akses layanan akademik pribadi","Dashboard, Jadwal Saya, Nilai Saya, Presensi Saya, Surat Izin Saya, Kartu QR Saya, cetak kartu pelajar","Menu admin/guru tidak teramati","Login email+password","Verified (login & navigasi)"],
]

# Access matrix: feature group x role
ACCESS = [
    ["Dashboard ringkasan","F-004","Allowed (admin view)","Allowed (guru view)","Allowed (murid view)","Verified (teramati)"],
    ["Manajemen Nilai (list/tambah/edit/hapus/ekspor)","F-005..F-008","Allowed (tombol teramati)","Allowed (tombol teramati)","Denied (menu tidak ada) / Unknown enforcement","Observed"],
    ["Kalender Akademik (lihat)","F-009","Allowed","Allowed","Denied/Unknown","Observed"],
    ["Tambah/edit/hapus hari libur","F-010..F-011","Allowed (tombol)","Denied (tombol tidak teramati)","Denied/Unknown","Observed"],
    ["Jadwal Pelajaran (lihat)","F-012","Allowed","Allowed","Denied (pakai Jadwal Saya)","Observed"],
    ["Tambah/edit/hapus jadwal","F-013..F-014","Allowed (tombol)","Denied (tombol tidak teramati)","Denied/Unknown","Observed"],
    ["Pertemuan list/filter/generate","F-015..F-017","Allowed (Generate teramati)","Allowed (tanpa Generate teramati)","Denied/Unknown","Observed"],
    ["Detail pertemuan & presensi/nilai pertemuan","F-018..F-022","Allowed","Allowed (pertemuan miliknya teramati)","Denied/Unknown","Observed"],
    ["Scan presensi guru & tendik","F-023..F-024","Allowed","Denied (menu tidak ada)","Denied (menu tidak ada)","Observed"],
    ["Rekap presensi siswa","F-025..F-027","Allowed","Allowed","Denied (pakai Presensi Saya)","Observed"],
    ["Rekap presensi guru & tendik","F-028..F-029","Allowed","Denied","Denied","Observed"],
    ["Manajemen surat izin/sakit (admin)","F-030..F-034","Allowed","Denied","Denied","Observed"],
    ["Layanan mandiri murid (jadwal/nilai/presensi/surat/QR)","F-035..F-040,F-042","Denied (menu tidak ada)","Denied","Allowed","Observed"],
    ["Kartu QR & cetak kartu guru","F-041,F-043","Unknown","Allowed","Denied","Observed"],
    ["Logout","F-003","Allowed (tombol)","Allowed","Allowed","Observed"],
]

JOURNEYS = [
    ["J-001","Akses publik & masuk sistem","Public → Admin/Guru/Murid","Buka / → klik Masuk SIAKAD → /dashboard redirect ke /dashboard/login → isi kredensial → submit → /dashboard","Kredensial valid","Dashboard tampil sesuai role","Verified (login sukses 3 role)","F-001,F-002,F-004"],
    ["J-002","Pemantauan & administrasi akademik harian","Administrator","Dashboard (stat/surat menunggu) → kelola Kalender/Jadwal → Generate/Lihat Pertemuan → buka Detail Pertemuan","Login admin; data master ada","Data tampil/tersimpan sesuai aksi","Observed (navigasi); efek generate/kelola Unknown","F-004,F-009..F-018"],
    ["J-003","Scan/pencatatan presensi guru & tendik","Administrator","Menu Presensi → Scan Presensi Guru (kamera/input manual) → Kirim/scan → rekap Presensi Guru & Tendik","Login admin; QR/kode guru valid","Presensi guru tercatat di rekap","Observed (halaman/input ada); hasil scan/rekam Unknown","F-023,F-024,F-028"],
    ["J-004","Pengelolaan presensi siswa per pertemuan","Admin/Guru","Pertemuan → Detail Pertemuan → tab Presensi Siswa (lihat/tandai) → Buat Daftar Hadir/Ekspor","Login; pertemuan ada","Presensi siswa tercatat/terekspor","Observed; aksi mutasi/export Unknown","F-015,F-018..F-021,F-025"],
    ["J-005","Pengajuan & verifikasi surat izin/sakit","Murid, Admin","Murid: Surat Izin Saya → Ajukan Surat → isi/kirim. Admin: Surat Izin & Sakit → lihat/verifikasi → cetak","Login; murid terdaftar","Pengajuan tersimpan; status diverifikasi; surat dapat dicetak","Observed (halaman/CTA/cetak); alur end-to-end Unknown","F-030..F-034,F-038,F-039"],
    ["J-006","Pengelolaan & lihat nilai","Guru/Admin, Murid","Guru/Admin: Nilai (tambah/edit/ekspor) atau tab Nilai di pertemuan. Murid: Nilai Saya","Login; data nilai ada","Nilai tersimpan/tampil sesuai role","Observed; simpan/kalkulasi Unknown","F-005..F-008,F-022,F-036"],
    ["J-007","Lihat jadwal & kartu QR (self-service)","Guru/Murid","Guru: Jadwal/Pertemuan/Kartu QR Saya → cetak kartu. Murid: Jadwal/Nilai/Presensi/Kartu QR Saya → cetak kartu","Login","Informasi pribadi & kartu QR tampil/cetak","Observed (lihat/cetak terbuka); konten QR valid untuk scan Unknown","F-035..F-043"],
]

QA_REQS = [
    ["QR-001","F-002","Login valid (admin/guru/murid)","Masuk ke /dashboard sesuai role","Critical","Verified"],
    ["QR-002","F-002","Login invalid (password salah/email kosong)","Pesan error tampil, tetap di login","High","Unknown (belum diuji)"],
    ["QR-003","F-044","Akses halaman lintas role tanpa izin","Ditolak/redirect sesuai kebijakan","Critical","Unknown"],
    ["QR-004","F-003","Logout mengakhiri sesi","Kembali ke login; /dashboard tidak bisa diakses","High","Unknown"],
    ["QR-005","F-004","Dashboard memuat widget sesuai role","Komponen ringkasan tampil tanpa error","High","Observed"],
    ["QR-006","F-005..F-008","CRUD + ekspor nilai","Tambah/edit/hapus tersimpan; ekspor menghasilkan CSV","High","Unknown (mutasi/export belum diuji)"],
    ["QR-007","F-009..F-011","CRUD kalender akademik","Hari libur tersimpan/terubah/terhapus","Medium","Unknown"],
    ["QR-008","F-012..F-014","CRUD jadwal pelajaran","Jadwal tersimpan/terubah/terhapus","High","Unknown"],
    ["QR-009","F-015..F-017","Generate & filter pertemuan","Pertemuan ter-generate; filter hari ini bekerja","High","Observed (filter); generate Unknown"],
    ["QR-010","F-018..F-022","Detail pertemuan: presensi & nilai","Status presensi/nilai tersimpan; daftar hadir/CSV berfungsi","High","Unknown"],
    ["QR-011","F-023..F-024","Scan presensi guru (kamera/manual)","Input valid tercatat; input invalid ditolak","Critical","Unknown"],
    ["QR-012","F-025..F-029","Rekap presensi siswa/guru + ekspor","Data tampil konsisten; ekspor CSV benar","High","Unknown"],
    ["QR-013","F-030..F-034","Manajemen surat izin/sakit admin (verifikasi/cetak)","Status berubah; cetak menampilkan data benar","High","Unknown"],
    ["QR-014","F-035..F-037","Self-service murid (jadwal/nilai/presensi)","Data milik murid tampil benar","High","Observed (tampil)"],
    ["QR-015","F-038..F-039","Pengajuan surat izin/sakit murid","Form valid tersimpan; validasi field wajib berjalan","High","Unknown"],
    ["QR-016","F-040..F-043","Kartu QR & cetak kartu","QR/kartu tampil dan dapat dicetak","Medium","Observed (tampil/cetak terbuka)"],
    ["QR-017","F-001","Landing & CTA ke login/dashboard","Navigasi publik berfungsi","Low","Observed"],
    ["QR-018","Non-fungsional dasar","Tidak ada error console kritis/HTTP 4xx saat navigasi utama","Halaman utama bebas error","Medium","Observed (0 console error pada crawl)"],
]

def load_jsons():
    out = []
    for p in sorted(DATA.glob('discovery-*.json')):
        out.append(json.loads(p.read_text()))
    return out

def set_doc_style(doc: Document):
    sec = doc.sections[0]
    sec.page_width = Cm(21.0); sec.page_height = Cm(29.7)
    sec.left_margin = Cm(2.54); sec.right_margin = Cm(2.54)
    sec.top_margin = Cm(2.54); sec.bottom_margin = Cm(2.54)
    normal = doc.styles['Normal']
    normal.font.name = 'Arial'
    normal.font.size = Pt(11)
    pf = normal.paragraph_format
    pf.space_after = Pt(6)
    # heading fonts
    for i, size in [(0,16),(1,14),(2,12),(3,11)]:
        name = 'Title' if i==0 else f'Heading {i}'
        if name in doc.styles:
            doc.styles[name].font.name = 'Arial'
            doc.styles[name].font.size = Pt(size)
            doc.styles[name].font.bold = True
            doc.styles[name].font.color.rgb = RGBColor(0x1a,0x3a,0x5c)

def add_para(doc, text, style='Normal', bold=False, italic=False, size=None, space_before=None, align=None, indent=None, color=None):
    p = doc.add_paragraph(style=style)
    if align is not None: p.alignment = align
    if space_before is not None: p.paragraph_format.space_before = Pt(space_before)
    if indent is not None: p.paragraph_format.left_indent = Cm(indent)
    run = p.add_run(text)
    run.bold = bold; run.italic = italic
    run.font.name = 'Arial'
    if size: run.font.size = Pt(size)
    if color: run.font.color.rgb = color
    return p

def add_bullet(doc, text, level=0):
    p = doc.add_paragraph(text, style='List Bullet')
    p.paragraph_format.left_indent = Cm(0.74 + level*0.6)
    p.paragraph_format.space_after = Pt(2)
    for r in p.runs: r.font.name='Arial'; r.font.size=Pt(11)
    return p

def add_numbered(doc, text, num, level=0):
    p = doc.add_paragraph()
    p.paragraph_format.left_indent = Cm(0.74 + level*0.6)
    p.paragraph_format.space_after = Pt(2)
    run = p.add_run(f"{num}. {text}")
    run.font.name='Arial'; run.font.size=Pt(11)
    return p

def set_cell_shading(cell, color_hex):
    from docx.oxml.ns import nsdecls
    from docx.oxml import parse_xml
    shading = parse_xml(f'<w:shd {nsdecls("w")} w:fill="{color_hex}"/>')
    cell._tc.get_or_add_tcPr().append(shading)

def add_table(doc, headers, rows, col_widths=None):
    t = doc.add_table(rows=1, cols=len(headers))
    t.style = 'Light List Accent 1'
    hdr = t.rows[0].cells
    for i,h in enumerate(headers):
        hdr[i].text = h
        for para in hdr[i].paragraphs:
            para.runs and setattr(para.runs[0].font, 'bold', True)
            for r in para.runs: r.font.name='Arial'; r.font.size=Pt(9); r.font.color.rgb=RGBColor(0xff,0xff,0xff)
        set_cell_shading(hdr[i], '1A3A5C')
    for ri,row in enumerate(rows):
        rc = t.add_row().cells
        for i,val in enumerate(row):
            rc[i].text = str(val)
            for para in rc[i].paragraphs:
                for r in para.runs: r.font.name='Arial'; r.font.size=Pt(9)
        if ri % 2 == 0:
            for c in rc: set_cell_shading(c,'EEF4FA')
    doc.add_paragraph() # spacing
    return t

def add_page_break(doc):
    doc.add_page_break()

def add_heading(doc, text, level=1):
    p = doc.add_paragraph(style=f'Heading {level}')
    p.clear()
    run = p.add_run(text)
    run.font.name='Arial'; run.bold=True
    run.font.size = Pt(14) if level==1 else Pt(12) if level==2 else Pt(11)
    run.font.color.rgb = RGBColor(0x1a,0x3a,0x5c)
    return p

def add_caption(doc, text):
    p = doc.add_paragraph()
    p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    run = p.add_run(text)
    run.font.name='Arial'; run.font.size=Pt(9); run.italic=True; run.font.color.rgb=RGBColor(0x44,0x44,0x44)
    return p

def add_screenshot(doc, filename, caption, width=6.2):
    path = SHOTS / filename
    if path.exists():
        try:
            doc.add_picture(str(path), width=Inches(width))
            doc.paragraphs[-1].alignment = WD_ALIGN_PARAGRAPH.CENTER
        except Exception as e:
            add_para(doc, f"[Screenshot tidak dapat dimuat: {filename} ({e})]", italic=True, size=9)
    else:
        add_para(doc, f"[Screenshot tidak ditemukan: {filename}]", italic=True, size=9)
    add_caption(doc, caption)

def build_docx():
    doc = Document()
    set_doc_style(doc)

    # Cover
    for _ in range(2): add_para(doc, '')
    add_para(doc, 'LAPORAN APPLICATION DISCOVERY & QA HANDOVER', bold=True, size=20, align=WD_ALIGN_PARAGRAPH.CENTER, color=RGBColor(0x1a,0x3a,0x5c))
    add_para(doc, 'SIAKAD MA Nur Muhammad Jombang', bold=True, size=16, align=WD_ALIGN_PARAGRAPH.CENTER, color=RGBColor(0x1a,0x3a,0x5c))
    add_para(doc, 'Sistem Informasi Akademik Madrasah Aliyah Nur Muhammad', size=12, align=WD_ALIGN_PARAGRAPH.CENTER, color=RGBColor(0x44,0x44,0x44))
    add_para(doc, '')
    add_table(doc, ['Atribut','Nilai'], [
        ['Nama Proyek','SIAKAD MA Nur Muhammad Jombang'],
        ['Tipe Aplikasi','Web SIAKAD (Sistem Informasi Akademik) — hybrid profil publik + aplikasi internal'],
        ['BASE_URL', 'http://localhost'],
        ['Environment', 'local (TEST_ENV=local)'],
        ['Tanggal Discovery', TODAY],
        ['Metode', 'Observasi browser read-only (Playwright crawler, tanpa submit/klik mutasi) + login 3 role'],
        ['Sumber Bukti', 'discovery/data/discovery-{public,admin,guru,murid}.json|md + 36 screenshot'],
        ['Spesifikasi', 'TIDAK TERSEDIA (SPESIFIKASI_DEMO.md tidak ditemukan)'],
        ['Status Dokumen', 'Draft hasil discovery — untuk GATE 3/4 review'],
    ])
    add_para(doc, STATUS_NOTE, italic=True, size=9)
    add_para(doc, 'Disusun otomatis oleh skrip: scripts/generate-discovery-docs.py', italic=True, size=9, align=WD_ALIGN_PARAGRAPH.CENTER)

    # TOC (manual note)
    add_page_break(doc)
    add_heading(doc, 'Daftar Isi (Ringkas)', 1)
    toc = [
        '1. Ringkasan Eksekutif',
        '2. Ruang Lingkup, Metode, dan Batasan',
        '3. Pemahaman Proyek & Klasifikasi',
        '4. Inventaris Halaman & Modul (Ringkas)',
        '5. Model Role & Akses',
        '6. Temuan Fitur & Spesifikasi Fungsional (Ringkas)',
        '7. Business Rules & Ketergantungan (Terindikasi)',
        '8. User Journey & Alur Proses',
        '9. Kebutuhan QA, Prioritas, dan Risiko',
        '10. Keterbatasan, Gap, dan Rekomendasi',
        '11. Handover ke QA Automation',
        'Lampiran A — Indeks Evidence/Screenshot',
    ]
    for t in toc: add_bullet(doc, t)

    # 1. Executive summary
    add_page_break(doc)
    add_heading(doc, '1. Ringkasan Eksekutif', 1)
    add_para(doc, "Aplikasi SIAKAD MA Nur Muhammad Jombang adalah sistem informasi akademik web untuk Madrasah Aliyah Nur Muhammad (Mojoagung, Jombang). Berdasarkan observasi read-only, aplikasi memiliki halaman publik (profil madrasah) dan area internal berbasis login (/dashboard) dengan pemisahan menu per role (Administrator, Guru, Murid). Modul yang teramati mencakup dashboard ringkasan, nilai, kalender akademik, jadwal pelajaran, pertemuan, presensi siswa, presensi guru & tendik (termasuk scan QR/input manual), surat izin/sakit, serta layanan mandiri murid (jadwal/nilai/presensi/surat/kartu QR).")
    add_para(doc, "Discovery mencatat 22 route unik (36 record halaman lintas role) dengan HTTP 200 dan 0 error console pada semua halaman yang dikunjungi. Login 3 role berhasil diverifikasi. Namun, karena crawler bersifat read-only (tanpa submit/klik mutasi), seluruh aksi CRUD/generate/scan/verifikasi/ekspor belum diverifikasi efeknya dan diberi status Unknown.")
    add_heading(doc, 'Temuan Kunci', 2)
    for s in [
        'Autentikasi email+password berfungsi untuk 3 role (Verified).',
        'Pemisahan menu per role teramati nyata (Verified untuk visibilitas menu; enforcement backend Unknown).',
        '22 halaman/route unik terpetakan; 44 fitur terindikasi (sebagian besar Observed, efek mutasi Unknown).',
        'Tidak ada error console/HTTP 4xx saat crawl halaman utama (Observed).',
        'Tanpa spesifikasi resmi; perlu konfirmasi business rule, hak akses aksi, dan alur end-to-end.',
    ]: add_bullet(doc, s)

    # 2. Scope/method
    add_heading(doc, '2. Ruang Lingkup, Metode, dan Batasan', 1)
    add_heading(doc, '2.1 Ruang Lingkup', 2)
    for s in [
        'Halaman publik: landing profil dan login.',
        'Area dashboard internal: modul yang dapat diakses oleh 3 role uji (admin/guru/murid).',
        'Artefak: JSON/MD discovery, screenshot, dokumen DOCX/XLSX, diagram Mermaid.'
    ]: add_bullet(doc, s)
    add_heading(doc, '2.2 Metode', 2)
    for s in [
        'Playwright crawler read-only (traversal link <a href>, tanpa submit form, tanpa klik tombol aksi).',
        'Login otomatis menggunakan kredensial uji dari .env (nilai kredensial tidak dicatat dalam dokumen).',
        'Perekaman screenshot per halaman (masking field password).',
        'Analisis data JSON hasil crawl untuk inventaris halaman/fitur/role/journey.'
    ]: add_bullet(doc, s)
    add_heading(doc, '2.3 Batasan', 2)
    for s in [
        'Tidak ada dokumen spesifikasi (SPESIFIKASI_DEMO.md tidak ditemukan).',
        'Tidak membaca kode sumber aplikasi (larangan eksplisit).',
        'Tidak melakukan aksi mutasi data (create/update/delete/generate/scan/submit) sehingga efek bisnis Unknown.',
        'Tidak menguji akses URL lintas role secara negatif, validasi field mendalam, performa, keamanan eksploitasi, atau integrasi QR end-to-end.',
        'Data contoh aplikasi kecil; beberapa halaman filter menghasilkan URL duplikat (normalisasi query).',
        'Label Documented tidak digunakan karena tidak ada spesifikasi.'
    ]: add_bullet(doc, s)

    # 3. Project understanding
    add_heading(doc, '3. Pemahaman Proyek & Klasifikasi', 1)
    add_table(doc, ['Aspek','Temuan','Status'], [
        ['Nama proyek','SIAKAD MA Nur Muhammad Jombang','Observed'],
        ['Tipe','Web SIAKAD (Education/School Information System), hybrid publik+internal','Observed'],
        ['Tujuan utama','Layanan akademik & presensi digital (jadwal, pertemuan, presensi, nilai, surat izin/sakit)','Observed'],
        ['Target pengguna','Administrator/TU, Guru/Tendik, Murid/Siswa','Observed'],
        ['Model penggunaan','Multi-role, internal authenticated + landing publik','Observed'],
        ['Auth','Email+password + Remember me; /dashboard redirect ke login','Verified'],
        ['Tech stack','Terindikasi Laravel + Filament (pola /dashboard, komponen fi-*)','Inferred'],
        ['Deployment','Local (http://localhost, TEST_ENV=local)','Verified/Observed'],
        ['Data master terindikasi','Siswa, guru/tendik, kelas, mapel, tahun ajaran/semester, jadwal, pertemuan','Inferred'],
        ['Bukti visual','36 screenshot di discovery/screenshots/','Observed'],
    ])
    add_heading(doc, '3.1 Modul Teramati', 2)
    modules = [
        ['Publik/Auth','Landing profil, login'],
        ['Beranda','Dashboard ringkasan per role'],
        ['Penilaian','Nilai (list/tambah/edit/hapus/ekspor)'],
        ['Akademik','Kalender Akademik, Jadwal Pelajaran'],
        ['Presensi/Pertemuan','Pertemuan (list/filter/generate/detail), Presensi Siswa, Scan Presensi Guru, Presensi Guru & Tendik'],
        ['Surat Izin/Sakit','Manajemen admin + pengajuan murid + cetak surat'],
        ['Self-service Murid','Jadwal Saya, Nilai Saya, Presensi Saya, Surat Izin Saya, Kartu QR Saya'],
        ['Kartu/Cetak','Kartu QR guru/murid, cetak kartu, cetak surat'],
    ]
    add_table(doc, ['Modul','Cakupan teramati'], modules)

    # 4. Pages
    add_heading(doc, '4. Inventaris Halaman & Modul (Ringkas)', 1)
    add_para(doc, 'Daftar lengkap ada di XLSX sheet "Pages". Ringkasan route unik:')
    add_table(doc, ['Page ID','Route','Nama','Role','Status'], [[p[0],p[1],p[2],p[3],p[7]] for p in PAGES])

    # 5. Roles
    add_heading(doc, '5. Model Role & Akses', 1)
    add_table(doc, ['Role ID','Role','Tujuan','Akses teramati','Batasan teramati','Auth','Status Bukti'], ROLES)
    add_heading(doc, '5.1 Matriks Akses (ringkas)', 2)
    add_table(doc, ['Area/Fitur','Feature Ref','R-002 Admin','R-003 Guru','R-004 Murid','Status'], ACCESS)
    add_para(doc, 'Catatan: "Denied" pada matriks berarti menu/tombol tidak teramati untuk role tersebut; enforcement akses langsung via URL/API belum diverifikasi (Unknown).', italic=True, size=9)

    # 6. Features / functional spec
    add_heading(doc, '6. Temuan Fitur & Spesifikasi Fungsional (Ringkas)', 1)
    add_para(doc, 'Total 44 fitur terindikasi (F-001..F-044). Detail ada di XLSX sheet "Features". Ringkasan per kelompok:')
    groups = [
        ('Publik & Autentikasi', ['F-001','F-002','F-003','F-044']),
        ('Nilai/Penilaian', ['F-005','F-006','F-007','F-008','F-022','F-036']),
        ('Akademik (Kalender/Jadwal)', ['F-009','F-010','F-011','F-012','F-013','F-014','F-035']),
        ('Pertemuan & Presensi Siswa', ['F-015','F-016','F-017','F-018','F-019','F-020','F-021','F-025','F-026','F-027','F-037']),
        ('Presensi Guru & Tendik (QR/Scan)', ['F-023','F-024','F-028','F-029','F-041','F-043']),
        ('Surat Izin/Sakit', ['F-030','F-031','F-032','F-033','F-034','F-038','F-039']),
        ('Self-service & Kartu Murid', ['F-035','F-036','F-037','F-038','F-039','F-040','F-042']),
        ('Dashboard', ['F-004']),
    ]
    fmap = {f[0]:f for f in FEATURES}
    for gname, fids in groups:
        add_heading(doc, f'6.x {gname}', 2)
        rows = []
        for fid in fids:
            f=fmap.get(fid)
            if f: rows.append([f[0],f[1],f[3],f[6],f[7]])
        add_table(doc, ['Feature','Nama','Role','Status bukti','Prioritas'], rows)

    # 7. Business rules
    add_heading(doc, '7. Business Rules & Ketergantungan (Terindikasi)', 1)
    add_para(doc, 'Tanpa spesifikasi; poin berikut Inferred/Unknown dan perlu konfirmasi pemilik proyek.', italic=True)
    rules = [
        ['BR-001','Akses dashboard memerlukan login (redirect ke /dashboard/login).','Verified'],
        ['BR-002','Menu/fitur dibatasi per role (admin/guru/murid).','Verified (menu); enforcement backend Unknown'],
        ['BR-003','Jadwal pelajaran menjadi dasar pembuatan/generate pertemuan.','Inferred'],
        ['BR-004','Pertemuan memiliki status dan presensi siswa (hadir/sakit/izin dll) serta waktu scan.','Observed/Inferred'],
        ['BR-005','Scan QR guru (oleh admin) digunakan untuk mencatat presensi guru & tendik.','Inferred'],
        ['BR-006','Murid dapat mengajukan surat izin/sakit; admin memproses/verifikasi dan dapat mencetak surat.','Inferred'],
        ['BR-007','Nilai terkait siswa/mapel/kelas/jenis penilaian (Tugas/UTS/UAS teramati).','Observed'],
        ['BR-008','Kalender akademik menyimpan hari libur nasional/sekolah per tahun ajaran.','Observed'],
        ['BR-009','Kartu QR digunakan untuk identitas/presensi (murid & guru).','Inferred'],
        ['BR-010','Aksi ekspor CSV tersedia pada nilai/presensi/pertemuan.','Observed (tombol); format/isi Unknown'],
        ['BR-011','Field login wajib: Email address dan Password.','Observed'],
        ['BR-012','Aturan perhitungan nilai akhir/bobot/kelulusan.','Unknown (NEEDS BUSINESS CONFIRMATION)'],
        ['BR-013','Aturan validasi form tambah/edit (rentang nilai, tanggal, duplikat jadwal, dll).','Unknown (NEEDS BUSINESS CONFIRMATION)'],
        ['BR-014','Hak akses aksi (create/edit/delete/export/generate/verify) per role di level backend.','Unknown (NEEDS BUSINESS CONFIRMATION)'],
    ]
    add_table(doc, ['Rule ID','Pernyataan','Status'], rules)

    # 8. Journeys
    add_heading(doc, '8. User Journey & Alur Proses', 1)
    add_table(doc, ['Journey','Nama','Aktor','Status bukti','Feature ref'], [[j[0],j[1],j[2],j[6],j[7]] for j in JOURNEYS])
    add_para(doc, 'Diagram Mermaid: discovery/diagrams/navigation-role-map.mmd, flow-auth.mmd, flow-pertemuan-presensi-nilai.mmd, flow-scan-presensi-guru.mmd, flow-surat-izin.mmd', italic=True, size=9)

    # 9. QA
    add_heading(doc, '9. Kebutuhan QA, Prioritas, dan Risiko', 1)
    add_heading(doc, '9.1 Kebutuhan QA (ringkas)', 2)
    add_table(doc, ['Req ID','Feature','Kebutuhan Uji','Expected','Prioritas','Status'], QA_REQS)
    add_heading(doc, '9.2 Risiko', 2)
    risks = [
        ['RSK-001','Akses lintas role belum diuji enforcement-nya','Kebocoran data/aksi tidak sah','High'],
        ['RSK-002','Efek CRUD/generate/scan/ekspor belum diverifikasi','Fungsi inti bisa gagal saat dipakai nyata','High'],
        ['RSK-003','Tanpa spesifikasi resmi','Salah tafsir expected behavior','High'],
        ['RSK-004','Alur QR scan end-to-end belum diuji','Presensi bisa tidak tercatat','Critical'],
        ['RSK-005','Validasi input/form belum diuji','Data tidak valid masuk sistem','Medium'],
        ['RSK-006','Perhitungan/rekap nilai & presensi belum dikonfirmasi','Laporan salah','High'],
    ]
    add_table(doc, ['Risk ID','Risiko','Dampak','Prioritas'], risks)

    # 10. Gaps
    add_heading(doc, '10. Keterbatasan, Gap, dan Rekomendasi', 1)
    for s in [
        'Sediakan spesifikasi/aturan bisnis resmi (bobot nilai, status presensi, alur verifikasi surat, hak akses per role).',
        'Lakukan uji mutasi terkendali di environment non-production untuk semua tombol CRUD/generate/scan/export.',
        'Uji akses URL langsung lintas role (admin-only vs guru vs murid) termasuk aksi API/backend.',
        'Uji validasi form (field wajib, format, batas nilai, tanggal, duplikat).',
        'Uji end-to-end scan QR guru & QR murid (kamera + input manual/USB) dengan perangkat nyata.',
        'Uji alur surat izin: pengajuan murid → verifikasi admin → status tampil di murid → cetak.',
        'Konfirmasi peran "Tendik" (apakah akun terpisah) dan data master yang dikelola admin.',
        'Tambahkan test environment reset/seed agar pengujian mutasi dapat diulang aman.'
    ]: add_bullet(doc, s)

    # 11. Handover
    add_heading(doc, '11. Handover ke QA Automation', 1)
    add_para(doc, 'Dokumen ini menjadi input Tahap 2 (skill website-qa-automation-architect). Sebelum menjalankan QA Automation, pastikan discovery/ terisi (sudah).')
    add_table(doc, ['Item Handover','Lokasi/Isi'], [
        ['Data discovery (sumber kebenaran)','discovery/data/discovery-{public,admin,guru,murid}.json|md'],
        ['Screenshot evidence','discovery/screenshots/ (36 PNG)'],
        ['Inventaris halaman/fitur/role/journey/QA','discovery/documents/Discovery_Inventory_SIAKAD.xlsx'],
        ['Diagram alur','discovery/diagrams/*.mmd'],
        ['Fitur siap uji prioritas','F-002, F-044, F-004, F-015..F-021, F-023..F-029, F-005..F-008, F-030..F-039'],
        ['Fitur butuh konfirmasi sebelum assert keras','F-003,F-006..F-008,F-010..F-011,F-013..F-014,F-017,F-019..F-024,F-026..F-027,F-029,F-031..F-033,F-039'],
        ['Batasan','Tanpa spec; mutasi/scan/export belum diverifikasi; jangan anggap bug tanpa cek expected behavior yang disepakati'],
    ])

    # Appendix
    add_heading(doc, 'Lampiran A — Indeks Evidence/Screenshot', 1)
    add_para(doc, 'Screenshot disimpan dengan pola Pxxx_ROLE_nama-route.png. Lihat sheet Evidence_Index di XLSX untuk pemetaan lengkap.')
    shots = sorted([p.name for p in SHOTS.glob('*.png')])
    add_para(doc, f"Total screenshot: {len(shots)} file")
    # show a few key screenshots
    key = [
        ('P001_public_home.png','PG-001 Landing publik (Observed)'),
        ('P002_public_dashboard-login.png','PG-002 Halaman login (Observed)'),
        ('P001_admin_dashboard.png','PG-003 Dashboard admin (Observed)'),
        ('P005_admin_lesson-sessions.png','PG-007 Daftar pertemuan admin (Observed)'),
        ('P011_admin_dashboard-lesson-sessions-3.png','PG-009 Detail pertemuan (Observed)'),
        ('P006_admin_scan-teacher-attendance.png','PG-010 Scan presensi guru (Observed)'),
        ('P001_murid_dashboard.png','PG-003 Dashboard murid (Observed)'),
    ]
    for fn, cap in key:
        if (SHOTS/fn).exists():
            add_screenshot(doc, fn, cap, width=6.0)

    # footer
    for section in doc.sections:
        footer = section.footer
        footer.is_linked_to_previous = False
        p = footer.paragraphs[0] if footer.paragraphs else footer.add_paragraph()
        p.alignment = WD_ALIGN_PARAGRAPH.CENTER
        p.clear()
        run = p.add_run('SIAKAD MA Nur Muhammad — Discovery & QA Handover | ')
        run.font.name='Arial'; run.font.size=Pt(8); run.font.color.rgb=RGBColor(0x66,0x66,0x66)
        # page number field
        from docx.oxml.ns import qn
        from docx.oxml import OxmlElement
        fld = OxmlElement('w:fldSimple'); fld.set(qn('w:instr'), 'PAGE')
        r = OxmlElement('w:r'); t = OxmlElement('w:t'); t.text='1'; r.append(t); fld.append(r)
        p._p.append(fld)
        run2 = p.add_run(' / ')
        run2.font.name='Arial'; run2.font.size=Pt(8); run2.font.color.rgb=RGBColor(0x66,0x66,0x66)
        fld2 = OxmlElement('w:fldSimple'); fld2.set(qn('w:instr'), 'NUMPAGES')
        r2 = OxmlElement('w:r'); t2=OxmlElement('w:t'); t2.text='1'; r2.append(t2); fld2.append(r2)
        p._p.append(fld2)

    out = DOCS / 'Application_Discovery_QA_Handover_SIAKAD.docx'
    doc.save(out)
    print('DOCX:', out)

# ---------------- XLSX ----------------

def style_header(ws, row=1):
    fill = PatternFill('solid', fgColor='1A3A5C')
    font = Font(name='Arial', size=10, bold=True, color='FFFFFF')
    for cell in ws[row]:
        cell.fill = fill; cell.font = font; cell.alignment = Alignment(wrap_text=True, vertical='top')

def autosize(ws, max_width=55):
    for col in ws.columns:
        max_len = 0
        col_letter = get_column_letter(col[0].column)
        for cell in col[:200]:
            val = str(cell.value) if cell.value else ''
            max_len = max(max_len, min(len(val), max_width))
        ws.column_dimensions[col_letter].width = max(10, max_len + 2)

def add_sheet(wb, name, headers, rows):
    ws = wb.create_sheet(name)
    ws.append(headers)
    for r in rows: ws.append(list(r))
    ws.freeze_panes = 'A2'
    ws.auto_filter.ref = ws.dimensions
    style_header(ws)
    for row in ws.iter_rows(min_row=2):
        for cell in row:
            cell.font = Font(name='Arial', size=9)
            cell.alignment = Alignment(wrap_text=True, vertical='top')
    autosize(ws)
    return ws

def build_xlsx():
    wb = Workbook()
    wb.remove(wb.active)

    # Overview
    ws = wb.create_sheet('Overview')
    ws['A1']='Application Discovery - SIAKAD MA Nur Muhammad Jombang'
    ws['A1'].font=Font(name='Arial',size=14,bold=True,color='1A3A5C')
    ws['A3']='Generated'; ws['B3']=GENERATED
    ws['A4']='BASE_URL'; ws['B4']='http://localhost'
    ws['A5']='Method'; ws['B5']='Playwright read-only crawler + manual role login (no form submit/mutation clicks)'
    ws['A6']='Spec'; ws['B6']='NOT AVAILABLE (SPESIFIKASI_DEMO.md not found)'
    ws['A7']='Evidence labels'; ws['B7']=STATUS_NOTE
    ws['A9']='Counts'; ws['B9']='Value'
    for k,v in [('Unique routes',22),('Page records (all roles)',36),('Features',44),('Roles',4),('Journeys',7),('QA requirements',18),('Screenshots',len(list(SHOTS.glob("*.png"))))]:
        ws.append([k,v])
    ws.freeze_panes='A10'
    ws.column_dimensions['A'].width=28; ws.column_dimensions['B'].width=100

    add_sheet(wb,'Pages',['Page ID','Route','Nama Halaman','Role Teramati','Bukti UI Kunci','Form','Tabel (kolom kunci)','Status Bukti','Screenshot Ref'], PAGES)
    add_sheet(wb,'Features',['Feature ID','Nama Fitur','Page Ref','Role','Trigger/Aksi','Expected (teramati/indikasi)','Status Bukti','Prioritas'], FEATURES)
    add_sheet(wb,'Roles_Access',['Area/Fitur','Feature Ref','R-002 Admin','R-003 Guru','R-004 Murid','Status Bukti'], ACCESS)
    add_sheet(wb,'User_Journeys',['Journey ID','Nama','Aktor','Langkah Utama','Precondition','Expected Outcome','Status Bukti','Feature Ref'], JOURNEYS)
    add_sheet(wb,'QA_Requirements_Risks',['Req ID','Feature Ref','Kebutuhan Uji','Expected Behavior','Prioritas','Status Bukti'], QA_REQS)

    # Evidence index
    ev_rows=[]
    for role in ['public','admin','guru','murid']:
        jpath = DATA/f'discovery-{role}.json'
        if not jpath.exists(): continue
        d=json.loads(jpath.read_text())
        for p in d['pages']:
            url=(p.get('final_url') or p.get('requested_url','')).replace('http://localhost','')
            ev_rows.append([role.upper(), p.get('page_id'), url, p.get('title',''), p.get('discovery_status'), p.get('http_status'), len(p.get('forms',[])), len(p.get('tables',[])), len(p.get('console_errors',[])), p.get('screenshot','')])
    add_sheet(wb,'Evidence_Index',['Role Crawl','Page ID (role)','URL','Title','Discovery Status','HTTP','Forms','Tables','Console Errors','Screenshot Path'], ev_rows)

    # Risks sheet
    risks = [
        ['RSK-001','Akses lintas role belum diuji enforcement-nya','Kebocoran data/aksi tidak sah','High','Uji akses URL langsung lintas role','Unknown'],
        ['RSK-002','Efek CRUD/generate/scan/ekspor belum diverifikasi','Fungsi inti gagal saat dipakai nyata','High','Uji mutasi terkendali di non-prod','Unknown'],
        ['RSK-003','Tanpa spesifikasi resmi','Salah tafsir expected behavior','High','Minta konfirmasi owner','Unknown'],
        ['RSK-004','Alur QR scan end-to-end belum diuji','Presensi tidak tercatat','Critical','Uji kamera+USB scanner','Unknown'],
        ['RSK-005','Validasi input/form belum diuji','Data tidak valid masuk sistem','Medium','Uji negatif/boundary','Unknown'],
        ['RSK-006','Perhitungan/rekap nilai & presensi belum dikonfirmasi','Laporan salah','High','Bandingkan dengan aturan bisnis','Unknown'],
    ]
    add_sheet(wb,'Risks',['Risk ID','Risiko','Dampak','Prioritas','Mitigasi/Uji Lanjut','Status'], risks)

    out = DOCS / 'Discovery_Inventory_SIAKAD.xlsx'
    wb.save(out)
    print('XLSX:', out)

# ---------------- Diagrams ----------------
DIAGRAMS = {
'navigation-role-map.mmd': """flowchart LR
  subgraph PUBLIC[Public]
    L[PG-001 Landing /] --> LG[PG-002 Login /dashboard/login]
  end
  LG -->|login sukses| D[PG-003 Dashboard /dashboard]

  subgraph ADMIN[Admin - R-002]
    D --> G[PG-004 Nilai]
    D --> C[PG-005 Kalender Akademik]
    D --> S[PG-006 Jadwal Pelajaran]
    D --> LS[PG-007 Pertemuan]
    LS --> LSF[PG-008 Filter Hari Ini]
    LS --> LSD[PG-009 Detail Pertemuan /lesson-sessions/{id}]
    D --> SC[PG-010 Scan Presensi Guru]
    D --> AS[PG-011 Presensi Siswa]
    D --> AT[PG-012 Presensi Guru & Tendik]
    D --> AL[PG-013 Surat Izin & Sakit]
    AL --> PL[PG-022 Cetak Surat]
  end

  subgraph GURU[Guru - R-003]
    D2[Dashboard Guru] --> G
    D2 --> C
    D2 --> S
    D2 --> LS
    D2 --> AS
    D2 --> TQG[PG-019 Kartu QR Guru]
    TQG --> PCG[PG-021 Cetak Kartu Guru]
  end

  subgraph MURID[Murid - R-004]
    D3[Dashboard Murid] --> MS[PG-014 Jadwal Saya]
    D3 --> MG[PG-015 Nilai Saya]
    D3 --> MA[PG-016 Presensi Saya]
    D3 --> ML[PG-017 Surat Izin Saya]
    D3 --> TQM[PG-018 Kartu QR Murid]
    TQM --> PCM[PG-020 Cetak Kartu Murid]
  end

  classDef pub fill:#eef7ff,stroke:#3b82f6;
  classDef admin fill:#fff7ed,stroke:#f97316;
  classDef guru fill:#f0fdf4,stroke:#22c55e;
  classDef murid fill:#fdf4ff,stroke:#a855f7;
  class L,LG pub;
  class G,C,S,LS,LSF,LSD,SC,AS,AT,AL,PL admin;
""",
'flow-auth.mmd': """flowchart TD
  A[Pengunjung buka / PG-001] --> B[Klik Masuk SIAKAD]
  B --> C[/dashboard redirect]
  C --> D[PG-002 Form Login]
  D --> E{Kredensial valid?}
  E -->|Ya - Verified| F[Masuk /dashboard PG-003 sesuai role]
  E -->|Tidak - Unknown perilaku detail| G[Tetap di login / tampil error]
  F --> H{Role}
  H -->|Admin| I[Menu admin penuh]
  H -->|Guru| J[Menu guru]
  H -->|Murid| K[Menu murid self-service]
  F --> L[Sign out - Observed tombol, efek Unknown]
""",
'flow-pertemuan-presensi-nilai.mmd': """flowchart TD
  A[Admin kelola Jadwal PG-006] --> B[Generate Pertemuan PG-007 - aksi Unknown]
  B --> C[Daftar Pertemuan PG-007/PG-008]
  C --> D[Buka Detail Pertemuan PG-009]
  D --> E[Tab Presensi Siswa]
  D --> F[Tab Nilai - isi/aksi Unknown]
  E --> G[Tandai/lihat status presensi - mutasi Unknown]
  E --> H[Buat Daftar Hadir - output Unknown]
  E --> I[Ekspor CSV - hasil Unknown]
  D --> J[Rekap Presensi Siswa PG-011]
  D --> K[Nilai PG-004]
  K --> L[Tambah/Edit/Hapus/Ekspor - efek Unknown]

  M[Guru] --> C
  M --> D
  N[Murid] --> O[Lihat Presensi Saya PG-016]
  N --> P[Lihat Nilai Saya PG-015]
""",
'flow-scan-presensi-guru.mmd': """flowchart TD
  A[Admin login] --> B[PG-010 Scan Presensi Guru & Tendik]
  B --> C{Metode input}
  C -->|Kamera| D[Mulai Kamera - fungsi scan Unknown]
  C -->|Manual/USB| E[Input kode lalu Kirim - submit Unknown]
  D --> F{QR/kode valid? Unknown}
  E --> F
  F -->|Ya| G[Presensi guru tercatat - Inferred]
  F -->|Tidak| H[Error/ditolak - Unknown]
  G --> I[PG-012 Rekap Presensi Guru & Tendik]
  I --> J[Ekspor CSV - Unknown]

  K[Guru] --> L[PG-019 Kartu QR Guru]
  L --> M[PG-021 Cetak Kartu Guru]
  L -. QR dipakai saat scan .-> D
""",
'flow-surat-izin.mmd': """flowchart TD
  A[Murid login] --> B[PG-017 Surat Izin Saya]
  B --> C[Klik Ajukan Surat - form/submit Unknown]
  C --> D[Pengajuan tersimpan - Inferred]
  D --> E[Admin lihat PG-013 Surat Izin & Sakit]
  E --> F{Verifikasi admin}
  F -->|Setujui/Tolak - aksi Unknown| G[Status surat berubah - Inferred]
  F -->|Hapus| H[Data terhapus - Unknown]
  E --> I[PG-022 Cetak Surat - Observed]
  G --> J[Murid lihat status di PG-017]
""",
}

def build_diagrams():
    DIAG.mkdir(parents=True, exist_ok=True)
    for name, content in DIAGRAMS.items():
        (DIAG/name).write_text(content, encoding='utf-8')
        print('MMD:', DIAG/name)


def main():
    DOCS.mkdir(parents=True, exist_ok=True)
    DIAG.mkdir(parents=True, exist_ok=True)
    build_diagrams()
    build_xlsx()
    build_docx()
    # summary
    shots = len(list(SHOTS.glob('*.png')))
    print(f'Screenshots: {shots}')
    print('DONE')

if __name__ == '__main__':
    main()
