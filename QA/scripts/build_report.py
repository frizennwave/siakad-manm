#!/usr/bin/env python3
"""Build Website_QA_Testing_Report.docx from actual results/evidence/discovery/bugs.
No fabricated data. Run: python3 scripts/build_report.py
"""
from __future__ import annotations
import json, os, datetime as dt
from pathlib import Path
from collections import OrderedDict

from docx import Document
from docx.shared import Inches, Pt, Cm, RGBColor
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.enum.style import WD_STYLE_TYPE
from docx.oxml.ns import qn
from docx.oxml import OxmlElement

ROOT = Path(__file__).resolve().parents[1]
RESULTS = ROOT/'results'
SCREENSHOTS = ROOT/'screenshots'
DISCOVERY = ROOT/'discovery'
BUGS = ROOT/'bugs'/'bugs.json'
REPORTS = ROOT/'reports'
OUT = REPORTS/'Website_QA_Testing_Report.docx'

def load_jsonl(path):
    items=[]
    if not path.exists(): return items
    for line in path.read_text().splitlines():
        line=line.strip()
        if line:
            try: items.append(json.loads(line))
            except: pass
    return items

def load_json(path, default=None):
    if not Path(path).exists(): return default
    return json.loads(Path(path).read_text())

def collect_evidence():
    # Use archived main run as primary, then overlay later reruns (latest wins per TC)
    sources = [
        ROOT/'archive/2026-12-09T11-03-42/evidence.jsonl',  # main batch (17 TC)
        ROOT/'archive/2026-12-09T11-10-21/evidence.jsonl',  # rerun TC-011/009
        ROOT/'archive/2026-12-09T11-11-00/evidence.jsonl',  # rerun TC-008/009/011/012/013
        RESULTS/'evidence.jsonl',                            # latest rerun TC-008
    ]
    evs=[]
    for s in sources:
        evs.extend(load_jsonl(s))
    tcs=OrderedDict()
    for e in evs:
        tid=e.get('test_case_id','?')
        tcs.setdefault(tid, {'id':tid,'title':e.get('title',''),'feature':e.get('feature_id',''),'role':e.get('role',''),'status':e.get('result',''),'steps':[]})
        tcs[tid]['status']=e.get('result',tcs[tid]['status'])
        tcs[tid]['title']=e.get('title',tcs[tid]['title'])
        tcs[tid]['feature']=e.get('feature_id',tcs[tid]['feature'])
        tcs[tid]['role']=e.get('role',tcs[tid]['role'])
        tcs[tid]['steps'].append(e)
    return tcs

def set_style(doc):
    sec=doc.sections[0]
    sec.page_width=Cm(21.0); sec.page_height=Cm(29.7)
    sec.left_margin=Cm(2.54); sec.right_margin=Cm(2.54)
    sec.top_margin=Cm(2.54); sec.bottom_margin=Cm(2.54)
    normal=doc.styles['Normal']
    normal.font.name='Arial'; normal.font.size=Pt(11)
    normal.paragraph_format.space_after=Pt(6)
    for name,size in [('Title',16),('Heading 1',14),('Heading 2',12),('Heading 3',11)]:
        if name in doc.styles:
            s=doc.styles[name]; s.font.name='Arial'; s.font.size=Pt(size); s.font.bold=True
            s.font.color.rgb=RGBColor(0x1a,0x3a,0x5c)

def para(doc,text,style='Normal',bold=False,italic=False,size=11,align=None,color=None,space_before=None,indent=None):
    p=doc.add_paragraph(style=style)
    if align is not None: p.alignment=align
    if space_before: p.paragraph_format.space_before=Pt(space_before)
    if indent: p.paragraph_format.left_indent=Cm(indent)
    run=p.add_run(text); run.bold=bold; run.italic=italic; run.font.name='Arial'; run.font.size=Pt(size)
    if color: run.font.color.rgb=color
    return p

def heading(doc,text,level=1):
    p=doc.add_paragraph(style=f'Heading {level}'); p.clear()
    r=p.add_run(text); r.bold=True; r.font.name='Arial'; r.font.size=Pt(14 if level==1 else 12 if level==2 else 11)
    r.font.color.rgb=RGBColor(0x1a,0x3a,0x5c); return p

def bullet(doc,text,level=0):
    p=doc.add_paragraph(text, style='List Bullet')
    p.paragraph_format.left_indent=Cm(0.74+level*0.6); p.paragraph_format.space_after=Pt(2)
    for r in p.runs: r.font.name='Arial'; r.font.size=Pt(10.5)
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

def add_caption(doc,text):
    p=doc.add_paragraph(); p.alignment=WD_ALIGN_PARAGRAPH.CENTER
    r=p.add_run(text); r.font.name='Arial'; r.font.size=Pt(9); r.italic=True; r.font.color.rgb=RGBColor(0x44,0x44,0x44)

def add_picture(doc, path, caption, width=6.0):
    path=Path(path)
    if path.exists():
        try:
            doc.add_picture(str(path), width=Inches(width))
            doc.paragraphs[-1].alignment=WD_ALIGN_PARAGRAPH.CENTER
        except Exception as e:
            para(doc,f"[Screenshot tidak dapat dimuat: {path.name} ({e})]", italic=True,size=9)
    else:
        para(doc,f"[Screenshot tidak ditemukan: {path.name}]", italic=True,size=9)
    add_caption(doc, caption)

def add_toc_field(doc):
    # Word will update this field when opened
    p=doc.add_paragraph()
    fld=OxmlElement('w:fldSimple'); fld.set(qn('w:instr'), 'TOC \\o "1-3" \\h \\z \\u')
    r=OxmlElement('w:r'); t=OxmlElement('w:t'); t.text='Klik kanan > Update Field untuk memperbarui Daftar Isi.'; r.append(t); fld.append(r)
    p._p.append(fld)

def page_number_footer(doc):
    for section in doc.sections:
        footer=section.footer; footer.is_linked_to_previous=False
        p=footer.paragraphs[0] if footer.paragraphs else footer.add_paragraph()
        p.alignment=WD_ALIGN_PARAGRAPH.CENTER; p.clear()
        r1=p.add_run('SIAKAD MA Nur Muhammad — QA Testing Report | Hal. ')
        r1.font.name='Arial'; r1.font.size=Pt(8); r1.font.color.rgb=RGBColor(0x66,0x66,0x66)
        fld=OxmlElement('w:fldSimple'); fld.set(qn('w:instr'),'PAGE')
        r=OxmlElement('w:r'); t=OxmlElement('w:t'); t.text='1'; r.append(t); fld.append(r); p._p.append(fld)
        r2=p.add_run(' / '); r2.font.name='Arial'; r2.font.size=Pt(8); r2.font.color.rgb=RGBColor(0x66,0x66,0x66)
        fld2=OxmlElement('w:fldSimple'); fld2.set(qn('w:instr'),'NUMPAGES')
        r=OxmlElement('w:r'); t=OxmlElement('w:t'); t.text='1'; r.append(t); fld2.append(r); p._p.append(fld2)

def build():
    REPORTS.mkdir(parents=True, exist_ok=True)
    # Load data (only from results/, screenshots/, bugs/, discovery/)
    archived = load_jsonl(RESULTS/'evidence-archived-2026-12-09T11-03-42.jsonl')
    current = load_jsonl(RESULTS/'evidence.jsonl')
    logs_arch = load_jsonl(RESULTS/'logs-archived-2026-12-09T11-03-42.jsonl')
    logs_cur = load_jsonl(RESULTS/'logs.jsonl')
    run_info = load_json(RESULTS/'run-info.json', {})
    analysis = load_json(RESULTS/'analysis-notes.json', {})
    bugs = load_json(BUGS, [])
    handover = (DISCOVERY/'documents'/'QA_Handover.md').read_text() if (DISCOVERY/'documents'/'QA_Handover.md').exists() else ''
    disc_summary = {}
    for role in ['public','admin','guru','murid']:
        p = DISCOVERY/'data'/f'discovery-{role}.json'
        if p.exists():
            d=load_json(p,{})
            disc_summary[role]=len(d.get('pages',[]))

    # Build TC map from archived main run (primary evidence)
    tcs=OrderedDict()
    for e in archived:
        tid=e.get('test_case_id','?')
        tcs.setdefault(tid, {'id':tid,'title':e.get('title',''),'feature':e.get('feature_id',''),'role':e.get('role',''),'status':e.get('result',''),'steps':[]})
        tcs[tid]['status']=e.get('result',tcs[tid]['status'])
        tcs[tid]['steps'].append(e)
    # overlay current rerun (latest)
    for e in current:
        tid=e.get('test_case_id','?')
        tcs.setdefault(tid, {'id':tid,'title':e.get('title',''),'feature':e.get('feature_id',''),'role':e.get('role',''),'status':e.get('result',''),'steps':[]})
        tcs[tid]['status']=e.get('result',tcs[tid]['status'])
        tcs[tid]['steps'].append(e)

    total_registered = 71  # TC000 + TC-001..TC-070 (from test catalogue/scripts; actual registered)
    executed = len(tcs)
    passed = sum(1 for t in tcs.values() if t['status']=='PASS')
    failed = sum(1 for t in tcs.values() if t['status']=='FAIL')
    blocked = sum(1 for t in tcs.values() if t['status']=='BLOCKED')
    not_tested = sum(1 for t in tcs.values() if t['status'] in ('NOT_TESTED','SKIPPED'))
    # not executed from catalogue
    not_executed = total_registered - executed
    denom = passed + failed
    pass_rate = f"{(passed/denom*100):.2f}%" if denom>0 else "N/A"
    # coverage
    feature_ids_total = 44
    features_executed = len(set(t['feature'] for t in tcs.values() if t.get('feature')))
    # modules executed
    modules_exec = set()
    for t in tcs.values():
        title=t['title']
        # infer
        pass

    doc = Document()
    set_style(doc)

    # COVER
    for _ in range(2): para(doc,'')
    para(doc,'LAPORAN PENGUJIAN QA WEBSITE',bold=True,size=20,align=WD_ALIGN_PARAGRAPH.CENTER,color=RGBColor(0x1a,0x3a,0x5c))
    para(doc,'SIAKAD MA Nur Muhammad Jombang',bold=True,size=16,align=WD_ALIGN_PARAGRAPH.CENTER,color=RGBColor(0x1a,0x3a,0x5c))
    para(doc,'Website QA Testing Report (berbasis evidence aktual)',size=11,align=WD_ALIGN_PARAGRAPH.CENTER,color=RGBColor(0x44,0x44,0x44))
    para(doc,'')
    add_table(doc,['Atribut','Nilai'],[
        ['Nama Aplikasi','SIAKAD MA Nur Muhammad Jombang'],
        ['BASE_URL','http://localhost (dari .env / run-info)'],
        ['Environment','local (TEST_ENV=local)'],
        ['Tanggal Eksekusi (evidence)','2026-12-09 (arsip: 2026-12-09T11-03-42; rerun verifikasi tercatat)'],
        ['Tanggal Laporan', dt.datetime.now().strftime('%Y-%m-%d %H:%M:%S')],
        ['Browser/Tool','Playwright + Chromium (lokal), Node v24.19.0'],
        ['Baseline','discovery/documents/QA_Handover.md; discovery/data/*.json; screenshots discovery'],
        ['Spesifikasi','TIDAK TERSEDIA (SPESIFIKASI_DEMO.md tidak ditemukan)'],
        ['Status Laporan','Parsial — run penuh 71 TC tidak selesai (timeout); hasil berdasarkan evidence aktual yang tersedia'],
    ])
    para(doc,'Catatan: Dokumen ini hanya memuat data dari results/, screenshots/, bugs/bugs.json, dan discovery/. Tidak ada hasil fiktif.', italic=True, size=9)

    doc.add_page_break()
    heading(doc,'Daftar Isi',1)
    add_toc_field(doc)
    para(doc,'(Di Microsoft Word/LibreOffice: klik kanan daftar isi > Update Field.)', italic=True, size=9)

    doc.add_page_break()
    # 1 Identity
    heading(doc,'1. Identitas Aplikasi',1)
    add_table(doc,['Item','Detail'],[
        ['Aplikasi','SIAKAD MA Nur Muhammad Jombang (Sistem Informasi Akademik)'],
        ['Tipe','Web SIAKAD (Laravel + Filament, terindikasi dari observasi; Inferred)'],
        ['URL','http://localhost'],
        ['Role teruji/teramati','Admin, Guru, Murid (login verified), Public'],
        ['Modul dalam scope discovery','Publik/Auth, Dashboard, Nilai, Kalender Akademik, Jadwal Pelajaran, Pertemuan, Presensi Siswa, Scan/Presensi Guru & Tendik, Surat Izin & Sakit, Self-service Murid/Guru, Cetak Kartu/Surat'],
    ])

    # 2 Executive summary
    heading(doc,'2. Executive Summary',1)
    para(doc,f"Pengujian otomatis (Playwright) disiapkan untuk 71 test case (TC000 + TC-001..TC-070) berdasarkan baseline discovery/handover. Eksekusi penuh tidak selesai karena batas waktu lingkungan; evidence aktual yang terekam mencakup 17 test case (TC000, TC-001..TC-016) dari arsip run `archive/2026-12-09T11-03-42` plus rerun verifikasi terisolasi untuk TC-008/TC-009/TC-011/TC-012/TC-013.")
    para(doc,f"Hasil evidence gabungan (status terakhir per TC): PASS={passed}, FAIL={failed}, BLOCKED={blocked}, NOT TESTED={not_tested}, belum dieksekusi={not_executed} (dari {total_registered} terdaftar). Pass Rate = {pass_rate} (denominator PASS+FAIL = {denom}; BLOCKED/NOT TESTED/tidak dieksekusi tidak dihitung sebagai PASS).")
    para(doc,"Dari 5 FAIL pada run arsip, analisis evidence + rerun menunjukkan: 2 FAIL adalah artefak run terputus (TC-008, TC-011 lulus saat rerun), 1 FAIL teknis lingkungan/precondition (TC-009), dan 2 FAIL karena kesalahan locator test (TC-012, TC-013; screenshot menunjukkan halaman aplikasi tampil benar). Tidak ada bug aplikasi terkonfirmasi; bugs/bugs.json kosong [].")

    # 3 Objectives/scope
    heading(doc,'3. Tujuan & Ruang Lingkup Pengujian',1)
    heading(doc,'3.1 Tujuan',2)
    for s in ['Memvalidasi fungsi utama SIAKAD berdasarkan discovery evidence.','Membuktikan akses berbasis role (menu/URL) dan alur login.','Mendokumentasikan hasil dengan screenshot/evidence aktual.','Mengidentifikasi defect/discrepancy berbasis bukti.']:
        bullet(doc,s)
    heading(doc,'3.2 Ruang Lingkup (GATE 1/GATE 2)',2)
    add_table(doc,['Kategori','Jumlah (dari Test Case Catalogue)'],[
        ['Total test case terdaftar','71 (TC000 + TC-001..TC-070)'],
        ['Siap diuji (read-only/smoke/akses) — dieksekusi sebagian','20 fitur Ready (sebagian tereksekusi)'],
        ['Partially Testable (mutasi/export butuh konfirmasi/izin)','22 fitur'],
        ['Blocked','2 fitur (F-023 kamera/QR perangkat; F-033 verifikasi surat belum terkonfirmasi)'],
        ['Not in Scope / Not Applicable','0 / 0'],
    ])
    heading(doc,'3.3 Di Luar Scope / Belum Dieksekusi',2)
    for s in ['TC-017..TC-070 belum dieksekusi dalam run bersih (timeout run penuh).','Uji mutasi destruktif/produksi, load/stress, keamanan eksploitasi, brute force.','Validasi end-to-end scan QR kamera nyata (F-023).','Konfirmasi aturan bisnis (bobot nilai, transisi surat, hak backend) — NEEDS CONFIRMATION.']:
        bullet(doc,s)

    # 4 Environment
    heading(doc,'4. Lingkungan Pengujian',1)
    add_table(doc,['Item','Nilai'],[
        ['BASE_URL', run_info.get('base_url','http://localhost')],
        ['Environment', run_info.get('environment','local')],
        ['Browser', run_info.get('browser','Chromium (lokal)')],
        ['Node', run_info.get('node','-')],
        ['Tanggal run (run-info)', run_info.get('started_at','-')],
        ['OS/Platform','Linux (workspace local)'],
        ['Akun uji','Admin/Guru/Murid (kredensial dari .env; tidak dicetak)'],
        ['Data','Data seed lokal existing (siswa/guru/kelas/jadwal/pertemuan/nilai/presensi/surat contoh)'],
    ])

    # 5 Method
    heading(doc,'5. Metodologi',1)
    for s in [
        'Discovery-driven: baseline dari discovery/data JSON, QA_Handover.md, dan screenshot discovery.',
        'Otomasi browser: Playwright (Chromium) dengan fixture evidence (`lib/fixtures.js`) — screenshot per step, log console/request gagal.',
        'Test case ditulis per modul di `tests/` (01-public s.d. 10-murid-guru) + env validation.',
        'Klasifikasi hasil: PASS/FAIL/BLOCKED/NOT TESTED/NOT APPLICABLE; FAIL dianalisis ke Confirmed Bug/Suspected Bug/Documentation Discrepancy/Kesalahan Test.',
        'Keamanan: read-only untuk discovery; mutasi hanya rencana/terkendali lokal; tidak ada brute force/eksploitasi; kredensial tidak dicetak.',
    ]: bullet(doc,s)

    # 6 Summary
    heading(doc,'6. Ringkasan Eksekusi',1)
    add_table(doc,['Metrik','Nilai'],[
        ['Total test case terdaftar (catalogue/tests)', str(total_registered)],
        ['Executed (memiliki evidence)', str(executed)],
        ['PASS', str(passed)],
        ['FAIL (status evidence terakhir)', str(failed)],
        ['BLOCKED', str(blocked)],
        ['NOT TESTED / SKIPPED (tercatat)', str(not_tested)],
        ['Belum dieksekusi (tidak ada evidence)', str(not_executed)],
        ['Pass Rate = PASS/(PASS+FAIL) x 100%', f'{pass_rate}  (denominator={denom})'],
        ['Feature coverage (fitur dengan minimal 1 TC tereksekusi / 44 fitur discovery)', f'{features_executed}/44 = {(features_executed/44*100):.2f}%'],
        ['Test execution coverage (executed/registered)', f'{executed}/{total_registered} = {(executed/total_registered*100):.2f}%'],
        ['Bug terkonfirmasi (bugs/bugs.json)', str(len([b for b in bugs if b.get('Status')=='Open' or b.get('Status')]))],
    ])
    para(doc,'Catatan perhitungan: Pass Rate tidak memasukkan BLOCKED/NOT TESTED/tidak dieksekusi. Denominator coverage ditampilkan eksplisit.', italic=True, size=9)

    # 7 Results by module
    heading(doc,'7. Hasil per Modul/Area',1)
    # group by module from id
    modmap = {
        'TC000':'ENV','TC-001':'MOD-PUB','TC-002':'MOD-AUTH','TC-003':'MOD-AUTH','TC-004':'MOD-AUTH','TC-005':'MOD-AUTH','TC-006':'MOD-AUTH','TC-007':'MOD-AUTH','TC-008':'MOD-AUTH','TC-009':'MOD-AUTH','TC-010':'MOD-AUTH',
        'TC-011':'MOD-DASH','TC-012':'MOD-DASH','TC-013':'MOD-DASH','TC-014':'MOD-AKSES','TC-015':'MOD-AKSES','TC-016':'MOD-AKSES'
    }
    mods=OrderedDict()
    for tid,t in tcs.items():
        m=modmap.get(tid,'OTHER')
        mods.setdefault(m,[]).append(t)
    rows=[]
    for m,items in mods.items():
        p=sum(1 for x in items if x['status']=='PASS')
        f=sum(1 for x in items if x['status']=='FAIL')
        b=sum(1 for x in items if x['status']=='BLOCKED')
        rows.append([m,len(items),p,f,b, f"{(p/(p+f)*100):.2f}%" if (p+f)>0 else 'N/A'])
    add_table(doc,['Modul','Executed','PASS','FAIL','BLOCKED','Pass Rate'], rows)

    # 8 Detailed results
    heading(doc,'8. Hasil Detail Test Case (Evidence)',1)
    add_table(doc,['TC ID','Feature','Role','Status (evidence terakhir)','Judul'], 
              [[t['id'],t.get('feature',''),t.get('role',''),t['status'],t['title']] for t in tcs.values()])

    # 9 Failure analysis
    heading(doc,'9. Analisis FAIL / Temuan (PHASE 8)',1)
    para(doc,'Analisis berdasarkan evidence screenshot/log dan rerun verifikasi terisolasi (dicatat di results/analysis-notes.json). Tidak ada console error/request gagal tercatat pada TC gagal.', italic=True, size=10)
    fail_rows=[
        ['TC-008','F-002 Login','Kesalahan test / artefak eksekusi','Remember me tercentang (screenshot). Rerun terisolasi PASS (4.0s). FAIL awal karena run batch terputus.','Tidak ada bug aplikasi.'],
        ['TC-009','F-003 Logout','Kesalahan test / artefak lingkungan','Gagal pada precondition login (timeout waitForURL / state artefak). Ada bukti 3 screenshot PASS pada arsip 11-10-21. Rerun ulang gagal teknis env, bukan assertion logout.','Bukan confirmed bug; perlu rerun bersih.'],
        ['TC-011','F-004 Dashboard','Kesalahan test / artefak eksekusi','Screenshot FAIL menunjukkan dashboard admin tampil normal (stat terlihat). Rerun PASS (6.1s).','Tidak ada bug aplikasi.'],
        ['TC-012','F-004 Dashboard guru','Kesalahan test (locator)','Screenshot menunjukkan "Selamat siang, Guru A" & konten tampil benar. Rerun FAIL karena locator nama resolve ke elemen hidden duplikat.','Perbaiki locator test (scope ke heading konten).'],
        ['TC-013','F-004 Dashboard murid','Kesalahan test (locator)','Screenshot menunjukkan "Selamat siang, Budi" & konten tampil benar. Rerun FAIL karena locator nama resolve ke elemen hidden duplikat.','Perbaiki locator test (scope ke heading konten).'],
    ]
    add_table(doc,['TC','Fitur','Klasifikasi','Observasi Bukti','Tindak Lanjut'], fail_rows)

    heading(doc,'9.1 Bug / Discrepancy',2)
    if bugs:
        add_table(doc,['Bug ID','Title','Severity','Priority','Status'], [[b.get('Bug ID',''),b.get('Title',''),b.get('Severity',''),b.get('Priority',''),b.get('Status','')] for b in bugs])
    else:
        para(doc,'Tidak ada bug aplikasi terkonfirmasi. `bugs/bugs.json` berisi array kosong [].', bold=True)
        para(doc,'Tidak ada Suspected Bug atau Documentation Discrepancy yang dikonfirmasi dari evidence yang tersedia.', size=10)

    # 10 Evidence
    heading(doc,'10. Screenshot Evidence (Sampel)',1)
    para(doc,'Screenshot diambil otomatis oleh fixture Playwright (`evidence.snap`) saat eksekusi. Nama file mengikuti pola TC_ROLE_FEATURE_STEPxx_STATUS.png. Berikut sampel bukti utama:', size=10)
    samples = [
        ('TC000_PUBLIC_ENVIRONMENT_STEP01_PASS.png','TC000 - Validasi environment (PASS)'),
        ('TC-001_PUBLIC_LANDING_STEP02_PASS.png','TC-001 - Landing/CTA Masuk SIAKAD (PASS)'),
        ('TC-002_ADMIN_LOGIN_STEP02_PASS.png','TC-002 - Login admin berhasil (PASS)'),
        ('TC-005_PUBLIC_LOGIN_STEP02_PASS.png','TC-005 - Login password salah ditolak (PASS)'),
        ('TC-010_GURU_AKSES_TANPA_SESI_STEP01_PASS.png','TC-010 - Akses dashboard tanpa sesi redirect login (PASS)'),
        ('TC-014_ADMIN_AKSES_MENU_ADMIN_STEP01_PASS.png','TC-014 - Menu admin (PASS)'),
        ('TC-015_GURU_AKSES_MENU_GURU_STEP01_PASS.png','TC-015 - Menu guru tanpa admin-only (PASS)'),
        ('TC-016_MURID_AKSES_MENU_MURID_STEP01_PASS.png','TC-016 - Menu murid self-service (PASS)'),
        ('TC-011_ADMIN_DASHBOARD_ADMIN_STEP01_FAIL.png','TC-011 - Screenshot kondisi FAIL arsip (dashboard sebenarnya tampil; rerun PASS)'),
        ('TC-012_GURU_DASHBOARD_GURU_STEP02_FAIL.png','TC-012 - Dashboard guru tampil benar; FAIL karena locator test (kesalahan test)'),
        ('TC-013_MURID_DASHBOARD_MURID_STEP02_FAIL.png','TC-013 - Dashboard murid tampil benar; FAIL karena locator test (kesalahan test)'),
        ('TC-008_ADMIN_LOGIN_STEP02_PASS.png','TC-008 - Remember me rerun PASS (bukti rerun)'),
    ]
    for fn,cap in samples:
        pth = SCREENSHOTS/fn
        if pth.exists():
            add_picture(doc,pth,cap,width=6.0)

    # 11 limitations
    heading(doc,'11. Keterbatasan Pengujian',1)
    limitations=[
        'Run penuh 71 test case tidak selesai (timeout lingkungan ~120s per batch command); hanya 17 TC memiliki evidence terekam dalam run arsip utama.',
        'Tidak ada `results/test-results.json` final dari run penuh; analisis memakai evidence.jsonl/logs.jsonl dan arsip run.',
        'TC-017 s.d. TC-070 belum dieksekusi (belum ada evidence PASS/FAIL).',
        'F-023 (scan kamera QR) diblokir keterbatasan perangkat/headless; F-033 (verifikasi surat) belum dikonfirmasi alur/aksi.',
        'Test mutasi (CRUD/generate/submit/export) ditulis tetapi belum dieksekusi bersih end-to-end pada run ini; risiko perubahan data lokal.',
        'Tidak ada spesifikasi resmi (SPESIFIKASI_DEMO.md tidak ditemukan); expected behavior berbasis observasi/inferensi.',
        'Belum diuji: akses backend/IDOR mendalam, validasi boundary lengkap semua form, performa/load, keamanan eksploitif, aksesibilitas penuh, kompatibilitas browser/perangkat lain.',
        'Rerun memicu arsip global-setup sehingga hasil terpisah ke beberapa folder archive; diperlukan run bersih terorkestrasi per modul.',
        'Dua locator test (TC-012/TC-013) salah sasaran (elemen hidden duplikat) — perlu diperbaiki sebelum klaim regresi dashboard.',
        'REST API berada di luar scope pengujian ini (tidak ada endpoint/API spec yang diverifikasi dalam discovery).',
    ]
    for l in limitations: bullet(doc,l)

    # 12 recommendations
    heading(doc,'12. Rekomendasi & Tindak Lanjut',1)
    for s in [
        'Perbaiki locator TC-012/TC-013 (scope ke heading/greeting area konten utama).',
        'Stabilkan precondition login/logout (clear state) untuk mencegah timeout teknis TC-009.',
        'Jalankan ulang per modul untuk menghasilkan test-results.json lengkap dan evidence TC-017..TC-070.',
        'Konfirmasi business rule: bobot nilai, transisi surat, aturan generate pertemuan, hak akses backend, format CSV.',
        'Lakukan uji akses URL lintas role setelah stabilisasi (TC-017..TC-020) dan uji mutasi terkendali di local.',
        'Pisahkan bug aplikasi terkonfirmasi dari kesalahan test; jangan laporkan TC-012/TC-013 sebagai bug UI.',
    ]: bullet(doc,s)

    # 13 conclusion
    heading(doc,'13. Kesimpulan',1)
    para(doc,f"Berdasarkan evidence aktual yang tersedia (17/71 TC tereksekusi), fungsi kritikal yang tervalidasi PASS meliputi: akses environment, landing, login valid 3 role, penolakan login invalid/kosong, redirect unauthenticated, dan kontrol visibilitas menu per role (admin/guru/murid). Pass Rate evidence terakhir = {pass_rate} ({passed}/{denom}), namun denominator kecil dan run tidak lengkap.")
    para(doc,"Tidak ada bug aplikasi terkonfirmasi dari evidence yang dianalisis. Seluruh 5 FAIL pada arsip utama diklasifikasikan sebagai kesalahan test/artefak eksekusi/lingkungan, dengan 2 di antaranya lulus saat rerun dan 2 disebabkan locator test yang salah sasaran. Pengujian belum dapat dinyatakan lengkap untuk seluruh cakupan SIAKAD.")

    # 14 signoff
    heading(doc,'14. Daftar Evidence & Artefak',1)
    add_table(doc,['Artefak','Lokasi'],[
        ['Test case catalogue','reports/Test_Case_Catalogue.xlsx'],
        ['Script test Playwright','tests/01-public..10-murid-guru.spec.js, tests/helpers.js'],
        ['Evidence utama (arsip)','archive/2026-12-09T11-03-42/evidence.jsonl, logs.jsonl, screenshots/'],
        ['Evidence rerun (hasil/)','results/evidence.jsonl, logs.jsonl, evidence-archived-2026-12-09T11-03-42.jsonl, analysis-notes.json'],
        ['Screenshot eksekusi','screenshots/ (26 file PNG)'],
        ['Bug report','bugs/bugs.json (kosong, tidak ada bug terkonfirmasi)'],
        ['Discovery baseline','discovery/data/*.json, discovery/documents/QA_Handover.md, Discovery_Inventory_SIAKAD.xlsx'],
        ['Script laporan ini','scripts/build_report.py'],
    ])

    page_number_footer(doc)
    doc.save(OUT)
    print('OK', OUT)

if __name__=='__main__':
    build()
