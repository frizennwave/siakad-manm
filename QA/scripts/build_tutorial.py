#!/usr/bin/env python3
"""Build Website_User_Tutorial.docx from discovery evidence/screenshots.
No credentials. Run: python3 scripts/build_tutorial.py
"""
from __future__ import annotations
from pathlib import Path
import datetime as dt

from docx import Document
from docx.shared import Inches, Pt, Cm, RGBColor
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.oxml.ns import qn
from docx.oxml import OxmlElement

ROOT = Path(__file__).resolve().parents[1]
DISC_SHOTS = ROOT/'discovery'/'screenshots'
SHOTS = ROOT/'screenshots'
OUT = ROOT/'reports'/'Website_User_Tutorial.docx'

def set_style(doc):
    sec=doc.sections[0]
    sec.page_width=Cm(21.0); sec.page_height=Cm(29.7)
    sec.left_margin=Cm(2.54); sec.right_margin=Cm(2.54)
    sec.top_margin=Cm(2.54); sec.bottom_margin=Cm(2.54)
    normal=doc.styles['Normal']
    normal.font.name='Arial'; normal.font.size=Pt(11)
    normal.paragraph_format.space_after=Pt(6)
    for name,size in [('Title',16),('Heading 1',14),('Heading 2',12),('Heading 3',11),('Heading 4',10.5)]:
        if name in doc.styles:
            s=doc.styles[name]; s.font.name='Arial'; s.font.size=Pt(size); s.font.bold=True
            s.font.color.rgb=RGBColor(0x1a,0x3a,0x5c)

def para(doc,text,style='Normal',bold=False,italic=False,size=11,align=None,color=None,indent=None,space_before=None):
    p=doc.add_paragraph(style=style)
    if align is not None: p.alignment=align
    if indent: p.paragraph_format.left_indent=Cm(indent)
    if space_before: p.paragraph_format.space_before=Pt(space_before)
    r=p.add_run(text); r.bold=bold; r.italic=italic; r.font.name='Arial'; r.font.size=Pt(size)
    if color: r.font.color.rgb=color
    return p

def heading(doc,text,level=1):
    p=doc.add_paragraph(style=f'Heading {level}'); p.clear()
    r=p.add_run(text); r.bold=True; r.font.name='Arial'; r.font.size=Pt(14 if level==1 else 12 if level==2 else 11 if level==3 else 10.5)
    r.font.color.rgb=RGBColor(0x1a,0x3a,0x5c); return p

def bullet(doc,text,level=0):
    p=doc.add_paragraph(text, style='List Bullet')
    p.paragraph_format.left_indent=Cm(0.74+level*0.6); p.paragraph_format.space_after=Pt(2)
    for r in p.runs: r.font.name='Arial'; r.font.size=Pt(10.5)
    return p

def numbered(doc,text,n):
    p=doc.add_paragraph(); p.paragraph_format.left_indent=Cm(0.74); p.paragraph_format.space_after=Pt(2)
    r=p.add_run(f"{n}. {text}"); r.font.name='Arial'; r.font.size=Pt(10.5)
    return p

def set_cell_shading(cell,color):
    shading=OxmlElement('w:shd'); shading.set(qn('w:fill'), color)
    cell._tc.get_or_add_tcPr().append(shading)

def add_table(doc,headers,rows):
    t=doc.add_table(rows=1,cols=len(headers)); t.style='Light List Accent 1'
    for i,h in enumerate(headers):
        cell=t.rows[0].cells[i]; cell.text=h
        for pr in cell.paragraphs:
            for r in pr.runs: r.font.bold=True; r.font.name='Arial'; r.font.size=Pt(9); r.font.color.rgb=RGBColor(0xff,0xff,0xff)
        set_cell_shading(cell,'1A3A5C')
    for ri,row in enumerate(rows):
        rc=t.add_row().cells
        for i,val in enumerate(row):
            rc[i].text=str(val)
            for pr in rc[i].paragraphs:
                for r in pr.runs: r.font.name='Arial'; r.font.size=Pt(9)
        if ri%2==0:
            for c in rc: set_cell_shading(c,'EEF4FA')
    doc.add_paragraph(); return t

def caption(doc,text):
    p=doc.add_paragraph(); p.alignment=WD_ALIGN_PARAGRAPH.CENTER
    r=p.add_run(text); r.font.name='Arial'; r.font.size=Pt(9); r.italic=True; r.font.color.rgb=RGBColor(0x44,0x44,0x44)

def pic(doc, filename, cap, width=6.0):
    # search in screenshots/ then discovery/screenshots/
    path = SHOTS/filename
    if not path.exists():
        path = DISC_SHOTS/filename
    if path.exists():
        try:
            doc.add_picture(str(path), width=Inches(width))
            doc.paragraphs[-1].alignment=WD_ALIGN_PARAGRAPH.CENTER
        except Exception as e:
            para(doc,f"[Screenshot tidak dapat dimuat: {filename} ({e})]", italic=True,size=9)
    else:
        para(doc,f"[Screenshot tidak ditemukan: {filename}]", italic=True,size=9)
    caption(doc, cap)

def note_unverified(doc,text='Langkah/detail ini belum terverifikasi oleh eksekusi pengujian otomatis (hanya teramati di UI discovery).'):
    para(doc,'Catatan: '+text, italic=True, size=9, color=RGBColor(0x7a,0x3a,0x00))

def toc(doc):
    p=doc.add_paragraph()
    fld=OxmlElement('w:fldSimple'); fld.set(qn('w:instr'), 'TOC \\o "1-3" \\h \\z \\u')
    r=OxmlElement('w:r'); t=OxmlElement('w:t'); t.text='Klik kanan > Update Field untuk memperbarui Daftar Isi.'; r.append(t); fld.append(r)
    p._p.append(fld)

def page_footer(doc):
    for section in doc.sections:
        footer=section.footer; footer.is_linked_to_previous=False
        p=footer.paragraphs[0] if footer.paragraphs else footer.add_paragraph()
        p.alignment=WD_ALIGN_PARAGRAPH.CENTER; p.clear()
        r1=p.add_run('SIAKAD MA Nur Muhammad — Panduan Pengguna | Hal. ')
        r1.font.name='Arial'; r1.font.size=Pt(8); r1.font.color.rgb=RGBColor(0x66,0x66,0x66)
        fld=OxmlElement('w:fldSimple'); fld.set(qn('w:instr'),'PAGE')
        r=OxmlElement('w:r'); t=OxmlElement('w:t'); t.text='1'; r.append(t); fld.append(r); p._p.append(fld)
        r2=p.add_run(' / '); r2.font.name='Arial'; r2.font.size=Pt(8); r2.font.color.rgb=RGBColor(0x66,0x66,0x66)
        fld2=OxmlElement('w:fldSimple'); fld2.set(qn('w:instr'),'NUMPAGES')
        r=OxmlElement('w:r'); t=OxmlElement('w:t'); t.text='1'; r.append(t); fld2.append(r); p._p.append(fld2)

def build():
    doc=Document(); set_style(doc)

    # Cover
    for _ in range(2): para(doc,'')
    para(doc,'PANDUAN PENGGUNA (USER TUTORIAL)',bold=True,size=20,align=WD_ALIGN_PARAGRAPH.CENTER,color=RGBColor(0x1a,0x3a,0x5c))
    para(doc,'SIAKAD MA Nur Muhammad Jombang',bold=True,size=16,align=WD_ALIGN_PARAGRAPH.CENTER,color=RGBColor(0x1a,0x3a,0x5c))
    para(doc,'Sistem Informasi Akademik Madrasah Aliyah Nur Muhammad',size=11,align=WD_ALIGN_PARAGRAPH.CENTER,color=RGBColor(0x44,0x44,0x44))
    para(doc,'')
    add_table(doc,['Atribut','Nilai'],[
        ['Aplikasi','SIAKAD MA Nur Muhammad Jombang'],
        ['Alamat aplikasi','http://localhost (lingkungan lokal)'],
        ['Tanggal dokumen', dt.datetime.now().strftime('%Y-%m-%d')],
        ['Sumber','Observasi UI/discovery + screenshot aktual (discovery/screenshots, screenshots)'],
        ['Status','Panduan berbasis observasi; langkah mutasi yang belum dieksekusi ditandai "Belum terverifikasi".'],
    ])
    para(doc,'Dokumen ini tidak memuat kredensial/password. Gunakan akun yang diberikan admin/sekolah.', italic=True,size=9, color=RGBColor(0x7a,0x00,0x00))

    doc.add_page_break()
    heading(doc,'Daftar Isi',1); toc(doc)
    para(doc,'(Di Microsoft Word/LibreOffice: klik kanan daftar isi > Update Field.)', italic=True,size=9)

    doc.add_page_break()
    heading(doc,'1. Pendahuluan',1)
    para(doc,'SIAKAD MA Nur Muhammad adalah Sistem Informasi Akademik untuk Madrasah Aliyah Nur Muhammad (Mojoagung, Jombang). Aplikasi ini menyediakan layanan informasi akademik dan presensi digital.')
    heading(doc,'1.1 Pengguna Sasaran',2)
    add_table(doc,['Pengguna (role ditemukan)','Kegunaan utama'],[
        ['Admin/Administrator','Mengelola data akademik, pertemuan, presensi (termasuk scan presensi guru), surat izin/sakit, dan rekap.'],
        ['Guru','Melihat jadwal/kalender/pertemuan, mengelola presensi siswa per pertemuan, melihat nilai/presensi siswa, dan mengakses kartu QR guru.'],
        ['Murid/Siswa','Melihat jadwal/nilai/presensi sendiri, mengajukan surat izin/sakit, dan melihat kartu QR.'],
    ])
    para(doc,'Catatan: tutorial ini hanya untuk role yang benar-benar ditemukan pada discovery (Admin, Guru, Murid). Pengunjung publik (landing/login) dijelaskan singkat sebagai akses awal; bukan role pengguna aplikasi internal. Nama menu mengikuti UI aktual.', italic=True,size=9)
    heading(doc,'1.2 Prasyarat',2)
    for s in ['Browser modern (Chrome/Edge/Firefox).','Koneksi ke alamat aplikasi.','Akun dan kata sandi dari admin/sekolah (jangan bagikan kredensial).','Untuk scan QR: kamera/perangkat pemindai yang didukung (belum diverifikasi otomatis).']:
        bullet(doc,s)

    heading(doc,'2. Navigasi Umum',1)
    add_table(doc,['Area','Nama menu/elemen aktual (teramati)'],[
        ['Publik','Beranda, Tentang, Program, SIAKAD, Kontak, tombol "Masuk SIAKAD"'],
        ['Login','Email address, Password, Remember me, tombol "Sign in"'],
        ['Admin (sidebar)','Beranda, Nilai, Kalender Akademik, Jadwal Pelajaran, Pertemuan, Scan Presensi Guru, Presensi Siswa, Presensi Guru & Tendik, Surat Izin & Sakit, Sign out'],
        ['Dosen/Guru (sidebar)','Beranda, Nilai, Kalender Akademik, Jadwal Pelajaran, Pertemuan, Presensi Siswa, Kartu QR Saya, Sign out'],
        ['Murid (sidebar)','Beranda, Jadwal Saya, Nilai Saya, Presensi Saya, Surat Izin Saya, Kartu QR Saya, Sign out'],
    ])

    # SECTION PUBLIC
    doc.add_page_break()
    heading(doc,'3. Akses Awal (Public/Landing & Login)',1)
    para(doc,'Bagian ini menjelaskan akses awal sebelum login (bukan role pengguna internal). Role pengguna yang ditemukan: Admin, Guru, Murid.')

    heading(doc,'3.1 Melihat Landing Page',2)
    para(doc,'Fungsi: melihat informasi profil madrasah dan mengakses SIAKAD.')
    numbered(doc,'Buka alamat aplikasi (contoh: http://localhost/).',1)
    numbered(doc,'Lihat informasi pada halaman: profil MA Nur Muhammad, Tentang Kami, Program, SIAKAD, dan Kontak.',2)
    numbered(doc,'Klik tombol/link "Masuk SIAKAD" untuk menuju halaman login/dashboard.',3)
    pic(doc,'P001_PUBLIC_home.png','Gambar 1. Landing page MA Nur Muhammad (publik)')

    heading(doc,'3.2 Masuk ke Halaman Login',2)
    numbered(doc,'Dari landing page, klik "Masuk SIAKAD".',1)
    numbered(doc,'Anda akan diarahkan ke halaman login SIAKAD.',2)
    para(doc,'Hasil yang diharapkan: halaman "Sign in / Sistem Informasi Akademik" tampil dengan kolom Email address, Password, dan Remember me.', italic=True,size=10)
    pic(doc,'P002_PUBLIC_dashboard-login.png','Gambar 2. Halaman login SIAKAD')

    # SECTION ADMIN
    doc.add_page_break()
    heading(doc,'4. Panduan Admin',1)
    para(doc,'Bagian ini untuk Administrator. Menu aktual yang teramati: Beranda, Nilai, Kalender Akademik, Jadwal Pelajaran, Pertemuan, Scan Presensi Guru, Presensi Siswa, Presensi Guru & Tendik, Surat Izin & Sakit.')

    heading(doc,'4.1 Login Admin',2)
    numbered(doc,'Buka halaman login SIAKAD.',1)
    numbered(doc,'Isi "Email address" dan "Password" akun admin Anda.',2)
    numbered(doc,'(Opsional) Centang "Remember me".',3)
    numbered(doc,'Klik tombol "Sign in".',4)
    para(doc,'Hasil yang diharapkan: masuk ke dashboard/beranda admin. (Terverifikasi oleh pengujian login.)', italic=True,size=10)
    note_unverified(doc,'Persistensi "Remember me" antar sesi browser belum diverifikasi.')

    heading(doc,'4.2 Dashboard / Beranda',2)
    para(doc,'Menu: Beranda. Menampilkan ringkasan: Selamat datang, statistik (Siswa Aktif, Guru & Tendik Aktif, Pertemuan Hari Ini, Kehadiran Siswa Hari Ini, Surat Menunggu Verifikasi), grafik presensi 7 hari, dan tabel surat izin/sakit menunggu verifikasi.')
    pic(doc,'P001_ADMIN_dashboard.png','Gambar 3. Dashboard Admin')

    heading(doc,'4.3 Mengelola Nilai',2)
    para(doc,'Menu: Nilai. Fungsi: melihat, menambah, mengedit, menghapus, dan mengekspor nilai.')
    numbered(doc,'Klik menu "Nilai".',1)
    numbered(doc,'Untuk menambah nilai, klik "Tambah Nilai". [Belum terverifikasi end-to-end]',2)
    numbered(doc,'Isi form nilai lalu simpan. [Belum terverifikasi: nama field/aturan validasi wajib mengikuti form aktual]',3)
    numbered(doc,'Untuk mengubah/menghapus, gunakan aksi Edit/Delete pada baris data. [Belum terverifikasi]',4)
    numbered(doc,'Untuk ekspor, klik "Ekspor CSV". [Belum terverifikasi isi/format file]',5)
    pic(doc,'P002_ADMIN_dashboard-grades.png','Gambar 4. Halaman Nilai (Admin)')
    note_unverified(doc,'Form tambah/edit nilai, validasi, dan hasil simpan/hapus/ekspor belum diverifikasi eksekusi otomatis.')

    heading(doc,'4.4 Mengelola Kalender Akademik',2)
    para(doc,'Menu: Kalender Akademik. Fungsi: melihat dan mengelola hari libur/agenda akademik.')
    numbered(doc,'Klik menu "Kalender Akademik".',1)
    numbered(doc,'Klik "Tambah Hari Libur" untuk menambah data. [Belum terverifikasi]',2)
    numbered(doc,'Isi data lalu simpan. Gunakan Edit/Delete untuk perubahan. [Belum terverifikasi]',3)
    pic(doc,'P003_ADMIN_dashboard-school-calendars.png','Gambar 5. Kalender Akademik (Admin)')

    heading(doc,'4.5 Mengelola Jadwal Pelajaran',2)
    para(doc,'Menu: Jadwal Pelajaran. Fungsi: melihat dan mengelola jadwal (hari, jam, mata pelajaran, kelas, guru, semester).')
    numbered(doc,'Klik menu "Jadwal Pelajaran".',1)
    numbered(doc,'Klik "Tambah Jadwal" untuk menambah jadwal. [Belum terverifikasi]',2)
    numbered(doc,'Isi form jadwal lalu simpan. Gunakan Edit/Delete sesuai kebutuhan. [Belum terverifikasi]',3)
    pic(doc,'P004_ADMIN_dashboard-schedules.png','Gambar 6. Jadwal Pelajaran (Admin)')
    note_unverified(doc,'Aturan bentrok jadwal/duplikat belum dikonfirmasi.')

    heading(doc,'4.6 Mengelola Pertemuan & Presensi Siswa',2)
    para(doc,'Menu: Pertemuan. Fungsi: melihat/generate pertemuan, membuka detail pertemuan, memantau presensi siswa.')
    numbered(doc,'Klik menu "Pertemuan".',1)
    numbered(doc,'(Opsional) Gunakan filter "Hari ini" / Remove filter. (Terverifikasi perilaku filter dasar.)',2)
    numbered(doc,'Klik "Generate Pertemuan" untuk membuat pertemuan dari jadwal. [Belum terverifikasi: parameter/idempotensi]',3)
    numbered(doc,'Klik salah satu pertemuan untuk membuka detail.',4)
    numbered(doc,'Pada detail pertemuan, gunakan tab "Presensi Siswa" / "Nilai", tombol "Buat Daftar Hadir", atau "Ekspor CSV" sesuai kebutuhan. [Belum terverifikasi hasil mutasi/ekspor]',5)
    pic(doc,'P005_ADMIN_dashboard-lesson-sessions.png','Gambar 7. Daftar Pertemuan (Admin)')
    pic(doc,'P011_ADMIN_dashboard-lesson-sessions-3.png','Gambar 8. Detail Pertemuan (contoh)')

    heading(doc,'4.7 Scan Presensi Guru & Tendik',2)
    para(doc,'Menu: Scan Presensi Guru. Fungsi: mencatat presensi guru/tendik via kamera atau input manual/USB scanner.')
    numbered(doc,'Klik menu "Scan Presensi Guru".',1)
    numbered(doc,'Untuk scan kamera: klik "Mulai Kamera" lalu arahkan QR. [Belum terverifikasi: butuh kamera/QR valid]',2)
    numbered(doc,'Untuk input manual: isi kode pada field "Input manual / alat scan USB, lalu Enter" lalu klik "Kirim". [Belum terverifikasi hasil pencatatan]',3)
    pic(doc,'P006_ADMIN_dashboard-scan-teacher-attendance.png','Gambar 9. Scan Presensi Guru & Tendik (Admin)')
    note_unverified(doc,'Hasil scan/kirim kode ke rekap presensi belum diverifikasi end-to-end.')

    heading(doc,'4.8 Melihat Rekap Presensi Siswa',2)
    para(doc,'Menu: Presensi Siswa. Fungsi: melihat rekap presensi siswa; ekspor CSV.')
    numbered(doc,'Klik menu "Presensi Siswa".',1)
    numbered(doc,'Gunakan "Ekspor CSV" bila perlu. [Belum terverifikasi isi file]',2)
    numbered(doc,'Aksi Edit/Delete (jika tampil) digunakan untuk koreksi data. [Belum terverifikasi]',3)
    pic(doc,'P007_ADMIN_dashboard-attendances.png','Gambar 10. Presensi Siswa (Admin)')

    heading(doc,'4.9 Melihat Rekap Presensi Guru & Tendik',2)
    para(doc,'Menu: Presensi Guru & Tendik. Fungsi: memantau rekap presensi guru/tendik.')
    numbered(doc,'Klik menu "Presensi Guru & Tendik".',1)
    numbered(doc,'Gunakan "Ekspor CSV" bila perlu. [Belum terverifikasi isi file]',2)
    pic(doc,'P008_ADMIN_dashboard-teacher-attendances.png','Gambar 11. Presensi Guru & Tendik (Admin)')

    heading(doc,'4.10 Mengelola Surat Izin & Sakit',2)
    para(doc,'Menu: Surat Izin & Sakit. Fungsi: melihat pengajuan surat, menambah, menghapus, dan mencetak.')
    numbered(doc,'Klik menu "Surat Izin & Sakit".',1)
    numbered(doc,'Klik "Tambah Surat" untuk menambah surat manual. [Belum terverifikasi]',2)
    numbered(doc,'Untuk verifikasi/setujui/tolak: gunakan aksi status pada baris surat jika tersedia. [Belum terverifikasi: aksi verifikasi tidak terlihat eksplisit pada discovery]',3)
    numbered(doc,'Untuk cetak, buka aksi cetak/tautan cetak surat. [Terverifikasi halaman cetak terbuka]',4)
    pic(doc,'P009_ADMIN_dashboard-absence-letters.png','Gambar 12. Surat Izin & Sakit (Admin)')
    pic(doc,'P014_ADMIN_dashboard-print-letters-1.png','Gambar 13. Cetak Surat (contoh)')

    heading(doc,'4.11 Logout Admin',2)
    numbered(doc,'Klik "Sign out" pada menu akun/sidebar.',1)
    numbered(doc,'Pastikan Anda kembali ke halaman login dan tidak bisa membuka /dashboard tanpa login.',2)
    para(doc,'Hasil yang diharapkan: sesi berakhir (terverifikasi secara fungsional pada pengujian terpisah; satu run batch tercatat teknis gagal).', italic=True,size=10)

    # SECTION GURU
    doc.add_page_break()
    heading(doc,'5. Panduan Guru',1)
    para(doc,'Bagian ini untuk peran Guru (role aktual teramati). Menu aktual: Beranda, Nilai, Kalender Akademik, Jadwal Pelajaran, Pertemuan, Presensi Siswa, Kartu QR Saya.')

    heading(doc,'5.1 Login Guru',2)
    numbered(doc,'Buka halaman login SIAKAD.',1)
    numbered(doc,'Isi Email address dan Password akun guru.',2)
    numbered(doc,'Klik "Sign in".',3)
    para(doc,'Hasil yang diharapkan: masuk ke dashboard guru. (Terverifikasi oleh pengujian login.)', italic=True,size=10)

    heading(doc,'5.2 Dashboard Guru',2)
    para(doc,'Menu: Beranda. Menampilkan sapaan dan "Pertemuan Hari Ini".')
    pic(doc,'P001_GURU_dashboard.png','Gambar 14. Dashboard Guru')

    heading(doc,'5.3 Melihat/Mengelola Nilai',2)
    para(doc,'Menu: Nilai. Guru dapat melihat daftar nilai; tombol "Tambah Nilai" dan "Ekspor CSV" teramati.')
    numbered(doc,'Klik menu "Nilai".',1)
    numbered(doc,'Untuk tambah nilai, klik "Tambah Nilai" lalu isi form. [Belum terverifikasi]',2)
    numbered(doc,'Untuk ekspor, klik "Ekspor CSV". [Belum terverifikasi]',3)
    pic(doc,'P002_GURU_dashboard-grades.png','Gambar 15. Nilai (Guru)')
    note_unverified(doc,'Hak simpan/edit/hapus nilai oleh guru di backend belum diverifikasi.')

    heading(doc,'5.4 Melihat Kalender Akademik',2)
    para(doc,'Menu: Kalender Akademik. Menampilkan daftar hari libur/agenda akademik.')
    numbered(doc,'Klik menu "Kalender Akademik".',1)
    pic(doc,'P003_GURU_dashboard-school-calendars.png','Gambar 16. Kalender Akademik (Guru)')

    heading(doc,'5.5 Melihat Jadwal Pelajaran',2)
    para(doc,'Menu: Jadwal Pelajaran. Menampilkan jadwal mengajar.')
    numbered(doc,'Klik menu "Jadwal Pelajaran".',1)
    pic(doc,'P004_GURU_dashboard-schedules.png','Gambar 17. Jadwal Pelajaran (Guru)')

    heading(doc,'5.6 Mengelola Pertemuan & Presensi Siswa',2)
    para(doc,'Menu: Pertemuan. Guru dapat membuka daftar pertemuan dan detail pertemuan.')
    numbered(doc,'Klik menu "Pertemuan".',1)
    numbered(doc,'Buka salah satu pertemuan untuk melihat detail.',2)
    numbered(doc,'Pada detail, gunakan tab "Presensi Siswa" / "Nilai" dan tombol "Buat Daftar Hadir" / "Ekspor CSV" sesuai kebutuhan. [Belum terverifikasi hasil mutasi/ekspor]',3)
    pic(doc,'P005_GURU_dashboard-lesson-sessions.png','Gambar 18. Daftar Pertemuan (Guru)')
    pic(doc,'P010_GURU_dashboard-lesson-sessions-1.png','Gambar 19. Detail Pertemuan (Guru)')

    heading(doc,'5.7 Melihat Presensi Siswa (Rekap)',2)
    para(doc,'Menu: Presensi Siswa. Menampilkan rekap presensi siswa.')
    numbered(doc,'Klik menu "Presensi Siswa".',1)
    numbered(doc,'Gunakan "Ekspor CSV" bila perlu. [Belum terverifikasi]',2)
    pic(doc,'P006_GURU_dashboard-attendances.png','Gambar 20. Presensi Siswa (Guru)')

    heading(doc,'5.8 Kartu QR Guru & Cetak',2)
    para(doc,'Menu: Kartu QR Saya. Menampilkan kartu QR guru untuk keperluan presensi.')
    numbered(doc,'Klik menu "Kartu QR Saya".',1)
    numbered(doc,'Untuk cetak kartu, buka halaman cetak kartu guru (tombol/tautan cetak). [Halaman cetak teramati]',2)
    pic(doc,'P007_GURU_dashboard-teacher-qr-card.png','Gambar 21. Kartu QR Guru')
    pic(doc,'P011_GURU_dashboard-print-cards-teachers.png','Gambar 22. Cetak Kartu Guru & Tendik')

    heading(doc,'5.9 Logout Guru',2)
    numbered(doc,'Klik "Sign out".',1)
    numbered(doc,'Pastikan sesi berakhir dan halaman dashboard tidak bisa diakses tanpa login.',2)
    note_unverified(doc,'Logout guru belum direkam PASS pada rerun bersih di evidence final; fungsionalitas serupa admin terverifikasi sebagian.')

    # SECTION MURID
    doc.add_page_break()
    heading(doc,'6. Panduan Murid/Siswa',1)
    para(doc,'Bagian ini untuk peran Murid (role aktual teramati). Menu aktual: Beranda, Jadwal Saya, Nilai Saya, Presensi Saya, Surat Izin Saya, Kartu QR Saya.')

    heading(doc,'6.1 Login Murid',2)
    numbered(doc,'Buka halaman login SIAKAD.',1)
    numbered(doc,'Isi Email address dan Password akun murid.',2)
    numbered(doc,'Klik "Sign in".',3)
    para(doc,'Hasil yang diharapkan: masuk ke dashboard murid. (Terverifikasi oleh pengujian login.)', italic=True,size=10)

    heading(doc,'6.2 Dashboard Murid',2)
    para(doc,'Menu: Beranda. Menampilkan sapaan, "Jadwal Hari Ini", dan "Nilai Terbaru".')
    pic(doc,'P001_MURID_dashboard.png','Gambar 23. Dashboard Murid')

    heading(doc,'6.3 Melihat Jadwal Saya',2)
    para(doc,'Menu: Jadwal Saya. Menampilkan jadwal pelajaran murid.')
    numbered(doc,'Klik menu "Jadwal Saya".',1)
    pic(doc,'P002_MURID_dashboard-my-schedule.png','Gambar 24. Jadwal Saya (Murid)')

    heading(doc,'6.4 Melihat Nilai Saya',2)
    para(doc,'Menu: Nilai Saya. Menampilkan nilai murid.')
    numbered(doc,'Klik menu "Nilai Saya".',1)
    pic(doc,'P003_MURID_dashboard-my-grades.png','Gambar 25. Nilai Saya (Murid)')

    heading(doc,'6.5 Melihat Presensi Saya',2)
    para(doc,'Menu: Presensi Saya. Menampilkan rekap presensi murid.')
    numbered(doc,'Klik menu "Presensi Saya".',1)
    pic(doc,'P004_MURID_dashboard-my-attendance.png','Gambar 26. Presensi Saya (Murid)')

    heading(doc,'6.6 Mengajukan Surat Izin & Sakit',2)
    para(doc,'Menu: Surat Izin Saya. Fungsi: melihat status dan mengajukan surat izin/sakit.')
    numbered(doc,'Klik menu "Surat Izin Saya".',1)
    numbered(doc,'Klik "Ajukan Surat".',2)
    numbered(doc,'Isi form pengajuan lalu kirim/simpan. [Belum terverifikasi: field wajib/lampiran/status setelah submit]',3)
    pic(doc,'P005_MURID_dashboard-my-letters.png','Gambar 27. Surat Izin Saya (Murid)')
    note_unverified(doc,'Alur submit pengajuan sampai verifikasi admin belum diverifikasi end-to-end.')

    heading(doc,'6.7 Kartu QR Murid & Cetak',2)
    para(doc,'Menu: Kartu QR Saya. Menampilkan kartu QR murid.')
    numbered(doc,'Klik menu "Kartu QR Saya".',1)
    numbered(doc,'Untuk cetak, buka halaman cetak kartu pelajar. [Halaman cetak teramati]',2)
    pic(doc,'P006_MURID_dashboard-my-qr-card.png','Gambar 28. Kartu QR Murid')
    pic(doc,'P007_MURID_dashboard-print-cards-students.png','Gambar 29. Cetak Kartu Pelajar')

    heading(doc,'6.8 Logout Murid',2)
    numbered(doc,'Klik "Sign out".',1)
    numbered(doc,'Pastikan sesi berakhir.',2)
    note_unverified(doc,'Logout murid belum direkam sebagai test case PASS terpisah pada evidence final; perilaku logout serupa teramati.')

    # Troubleshooting
    doc.add_page_break()
    heading(doc,'7. Troubleshooting (Kendala Umum)',1)
    add_table(doc,['Gejala','Kemungkinan Penyebab','Solusi yang Disarankan'],[
        ['Tidak bisa login','Email/password salah atau akun tidak aktif','Periksa kembali kredensial; hubungi admin. (Validasi error login terverifikasi tampil.)'],
        ['Tetap di halaman login saat submit kosong','Field wajib belum diisi','Isi Email address dan Password lalu klik Sign in. (Terverifikasi.)'],
        ['Setelah logout masih bisa akses?','Sesi belum berakhir / cache browser','Klik Sign out, tutup browser, lalu coba akses /dashboard lagi. (Perlu verifikasi sesuai lingkungan.)'],
        ['Menu tidak muncul','Hak akses role berbeda','Pastikan login dengan role yang benar; hubungi admin untuk hak akses.'],
        ['Scan kamera tidak jalan','Izin kamera browser/perangkat tidak diberikan','Izinkan kamera di browser atau gunakan input manual/USB. [Belum terverifikasi end-to-end]'],
        ['Data tidak berubah setelah simpan','Validasi gagal / koneksi / hak akses','Periksa pesan error di form; refresh halaman; hubungi admin. [Belum terverifikasi untuk semua form]'],
    ])

    heading(doc,'8. Catatan Keterbatasan Panduan',1)
    for s in [
        'Panduan disusun dari observasi UI discovery dan screenshot aktual; bukan dari spesifikasi resmi.',
        'Langkah yang bertanda [Belum terverifikasi] belum dibuktikan oleh eksekusi otomatis end-to-end (form submit mutasi, hasil ekspor, scan QR nyata, verifikasi surat).',
        'Nama menu mengikuti UI aktual (mis. "Presensi Guru & Tendik", "Kartu QR Saya", "Sign in/out").',
        'Tidak ada kredensial/password dalam dokumen ini.',
        'REST API berada di luar scope panduan ini (tidak ada dokumentasi/endpoint API yang diverifikasi pada discovery).',
    ]: bullet(doc,s)

    page_footer(doc)
    doc.save(OUT)
    print('OK', OUT)

if __name__=='__main__':
    build()
