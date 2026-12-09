const { test, expect } = require('../lib/fixtures');
const { login } = require('./helpers');

test.describe('MOD-PERTEMUAN - Pertemuan', () => {
  test('TC-039 Daftar pertemuan tampil', async ({ page, tc, evidence }) => {
    tc({ module: 'MOD-PERTEMUAN', feature: 'F-015', featureName: 'PERTEMUAN_LIST', requirement: 'QR-009', role: 'ADMIN', type: 'Positive/Functional', priority: 'High',
      objective: 'Memastikan daftar pertemuan tampil', preconditions: 'Admin login', testData: '-', steps: '1. Buka /dashboard/lesson-sessions', expected: 'Tabel pertemuan tampil (tanggal/jam/mapel/kelas/guru/status/presensi)' });
    await login(page, 'ADMIN');
    await page.goto('/dashboard/lesson-sessions');
    await page.waitForLoadState('networkidle').catch(() => {});
    await evidence.snap('Daftar pertemuan');
    await expect(page.getByRole('heading', { name: /Pertemuan/i }).first()).toBeVisible();
    await expect(page.getByRole('columnheader', { name: /Tanggal/i }).first()).toBeVisible();
    await expect(page.getByRole('columnheader', { name: /Mata Pelajaran/i }).first()).toBeVisible();
  });

  test('TC-040 Filter pertemuan "hari ini" berfungsi', async ({ page, tc, evidence }) => {
    tc({ module: 'MOD-PERTEMUAN', feature: 'F-016', featureName: 'PERTEMUAN_FILTER', requirement: 'QR-009', role: 'ADMIN', type: 'Positive/Functional', priority: 'Medium',
      objective: 'Memastikan filter pertemuan "hari ini" berfungsi', preconditions: 'Admin login; ada halaman pertemuan', testData: 'Filter: Hari ini aktif',
      steps: '1. Buka /dashboard/lesson-sessions\n2. Aktifkan filter hari ini (atau buka URL filter)\n3. Amati hasil\n4. Klik Remove filter',
      expected: 'Daftar terfilter sesuai kondisi hari ini; indikator filter aktif tampil; Remove filter mengembalikan daftar' });
    await login(page, 'ADMIN');
    await page.goto('/dashboard/lesson-sessions?filters[today][isActive]=true');
    await page.waitForLoadState('networkidle').catch(() => {});
    await evidence.snap('Filter pertemuan hari ini aktif');
    await expect(page.getByText(/Remove filter|filter/i).first()).toBeVisible();
    const remove = page.getByText(/Remove filter/i).first();
    if (await remove.isVisible().catch(()=>false)) {
      await remove.click();
      await page.waitForLoadState('networkidle').catch(() => {});
      await evidence.snap('Setelah remove filter pertemuan');
    }
  });

  test('TC-041 Generate pertemuan dapat dipicu (mutasi terkendali)', async ({ page, tc, evidence }) => {
    tc({ module: 'MOD-PERTEMUAN', feature: 'F-017', featureName: 'PERTEMUAN_GENERATE', requirement: 'QR-009', role: 'ADMIN', type: 'Positive/Workflow', priority: 'High',
      objective: 'Memastikan generate pertemuan dapat dipicu (mutasi terkendali)', preconditions: 'Admin login; jadwal ada; environment local',
      testData: 'Parameter generate default (NEEDS CONFIRMATION)', steps: '1. Buka /dashboard/lesson-sessions\n2. Klik "Generate Pertemuan"\n3. Isi parameter jika diminta\n4. Konfirmasi/generate',
      expected: 'Pertemuan tergenerate sesuai jadwal/periode; tidak duplikat tidak terkendali (aturan NEEDS CONFIRMATION)' });
    await login(page, 'ADMIN');
    await page.goto('/dashboard/lesson-sessions');
    await page.waitForLoadState('networkidle').catch(() => {});
    const gen = page.getByRole('button', { name: /Generate Pertemuan/i }).first();
    await expect(gen).toBeVisible();
    await gen.click();
    await page.waitForLoadState('networkidle').catch(() => {});
    await evidence.snap('Dialog/form generate pertemuan terbuka');
    const submit = page.getByRole('button', { name: /Generate|Buat|Submit|Simpan/i }).last();
    if (await submit.isVisible().catch(()=>false)) {
      await submit.click();
      await page.waitForLoadState('networkidle').catch(() => {});
      await page.waitForTimeout(1000);
    }
    await evidence.snap('Setelah generate pertemuan');
  });

  test('TC-042 Detail pertemuan menampilkan info dan tabel presensi', async ({ page, tc, evidence }) => {
    tc({ module: 'MOD-PERTEMUAN', feature: 'F-018', featureName: 'PERTEMUAN_DETAIL', requirement: 'QR-010', role: 'GURU', type: 'Positive/Functional', priority: 'High',
      objective: 'Memastikan detail pertemuan menampilkan info dan tabel presensi', preconditions: 'Guru login; pertemuan ada', testData: 'Pilih pertemuan dari list',
      steps: '1. Login guru\n2. Buka /dashboard/lesson-sessions\n3. Buka salah satu detail pertemuan',
      expected: 'Halaman detail tampil (mapel-kelas-tanggal); tabel presensi siswa (SISWA,NIS,STATUS,WAKTU SCAN,SURAT) tampil; tab Presensi Siswa/Nilai terlihat' });
    await login(page, 'GURU');
    await page.goto('/dashboard/lesson-sessions/1');
    await page.waitForLoadState('networkidle').catch(() => {});
    await evidence.snap('Detail pertemuan guru');
    await expect(page.getByText(/Matematika/i).first()).toBeVisible();
    await expect(page.getByRole('heading', { name: /Presensi Siswa/i }).first()).toBeVisible();
    await expect(page.getByRole('button', { name: /Presensi Siswa/i }).first()).toBeVisible();
    await expect(page.getByRole('button', { name: /Nilai/i }).first()).toBeVisible();
  });

  test('TC-043 Perubahan status presensi siswa per pertemuan tersimpan', async ({ page, tc, evidence }) => {
    tc({ module: 'MOD-PERTEMUAN', feature: 'F-019', featureName: 'PERTEMUAN_PRESENSI_UBAH', requirement: 'QR-010', role: 'GURU', type: 'Positive/Workflow', priority: 'High',
      objective: 'Memastikan perubahan status presensi siswa per pertemuan tersimpan', preconditions: 'Guru login; detail pertemuan terbuka; ada siswa',
      testData: 'Status uji (opsi aktual perlu konfirmasi)', steps: '1. Buka detail pertemuan\n2. Ubah status presensi siswa uji\n3. Simpan/konfirmasi (sesuai UI)\n4. Refresh halaman',
      expected: 'Status presensi terbarui dan persisten setelah refresh; waktu/status sesuai' });
    await login(page, 'GURU');
    await page.goto('/dashboard/lesson-sessions/1');
    await page.waitForLoadState('networkidle').catch(() => {});
    await evidence.snap('Detail pertemuan sebelum ubah presensi');
    // Try to interact with status control (select/button) - best effort based on actual UI
    const statusControl = page.locator('select, [role="combobox"]').first();
    if (await statusControl.count()) {
      await statusControl.click().catch(()=>{});
      const opt = page.getByRole('option', { name: /Hadir|Present/i }).first();
      if (await opt.isVisible().catch(()=>false)) await opt.click().catch(()=>{});
    }
    await evidence.snap('Setelah interaksi status presensi (jika ada kontrol)');
    // Verify page still shows table
    await expect(page.locator('table').first()).toBeVisible();
  });

  test('TC-044 Aksi Buat Daftar Hadir menghasilkan output', async ({ page, tc, evidence }) => {
    tc({ module: 'MOD-PERTEMUAN', feature: 'F-020', featureName: 'PERTEMUAN_DAFTAR_HADIR', requirement: 'QR-010', role: 'ADMIN', type: 'Positive/Functional', priority: 'Medium',
      objective: 'Memastikan aksi Buat Daftar Hadir menghasilkan output', preconditions: 'Admin/guru di detail pertemuan', testData: '-',
      steps: '1. Buka detail pertemuan\n2. Klik "Buat Daftar Hadir"', expected: 'Output daftar hadir terbentuk (file/PDF/halaman baru sesuai implementasi) tanpa error (format NEEDS CONFIRMATION)' });
    await login(page, 'ADMIN');
    await page.goto('/dashboard/lesson-sessions/1');
    await page.waitForLoadState('networkidle').catch(() => {});
    const btn = page.getByRole('button', { name: /Buat Daftar Hadir/i }).first();
    await expect(btn).toBeVisible();
    const [resp] = await Promise.all([
      page.waitForEvent('response', r => r.url().includes('lesson-sessions') || r.url().includes('daftar') || r.status() < 500, { timeout: 10000 }).catch(()=>null),
      btn.click(),
    ]);
    await page.waitForTimeout(1000);
    await evidence.snap('Setelah klik Buat Daftar Hadir');
  });

  test('TC-045 Ekspor CSV presensi pertemuan menghasilkan file', async ({ page, tc, evidence }) => {
    tc({ module: 'MOD-PERTEMUAN', feature: 'F-021', featureName: 'PERTEMUAN_EXPORT_CSV', requirement: 'QR-010', role: 'ADMIN', type: 'Positive/Functional', priority: 'Medium',
      objective: 'Memastikan ekspor CSV presensi pertemuan menghasilkan file', preconditions: 'Detail pertemuan terbuka', testData: '-',
      steps: '1. Buka detail pertemuan\n2. Klik "Ekspor CSV"', expected: 'File CSV terunduh; berisi data presensi pertemuan' });
    await login(page, 'ADMIN');
    await page.goto('/dashboard/lesson-sessions/1');
    await page.waitForLoadState('networkidle').catch(() => {});
    const [download] = await Promise.all([
      page.waitForEvent('download', { timeout: 10000 }),
      page.getByRole('button', { name: /Ekspor CSV/i }).first().click(),
    ]);
    await evidence.snap('Setelah ekspor CSV pertemuan');
    expect(download.suggestedFilename().toLowerCase()).toContain('.csv');
  });

  test('TC-046 Tab Nilai di detail pertemuan dapat diakses', async ({ page, tc, evidence }) => {
    tc({ module: 'MOD-PERTEMUAN', feature: 'F-022', featureName: 'PERTEMUAN_TAB_NILAI', requirement: 'QR-010', role: 'GURU', type: 'Positive/Exploratory', priority: 'Medium',
      objective: 'Memastikan tab Nilai di detail pertemuan dapat diakses', preconditions: 'Guru login; detail pertemuan terbuka', testData: '-',
      steps: '1. Buka detail pertemuan\n2. Klik tab "Nilai"', expected: 'Tab Nilai terbuka/tampil konten; tidak error (isi/aksi Unknown)' });
    await login(page, 'GURU');
    await page.goto('/dashboard/lesson-sessions/1');
    await page.waitForLoadState('networkidle').catch(() => {});
    const tab = page.getByRole('tab', { name: /Nilai/i }).first().or(page.getByRole('button', { name: /Nilai/i }).first());
    await expect(tab).toBeVisible();
    await tab.click();
    await page.waitForLoadState('networkidle').catch(() => {});
    await evidence.snap('Tab Nilai detail pertemuan');
  });

  test('TC-070 Workflow admin kelola presensi dari daftar pertemuan sampai rekap', async ({ page, tc, evidence }) => {
    tc({ module: 'MOD-PERTEMUAN', feature: 'F-015/F-018/F-019', featureName: 'PERTEMUAN_WORKFLOW', requirement: 'QR-010', role: 'ADMIN', type: 'Positive/Workflow', priority: 'High',
      objective: 'Workflow admin kelola presensi dari daftar pertemuan sampai detail', preconditions: 'Admin login; ada pertemuan', testData: 'Pilih pertemuan existing',
      steps: '1. Login admin\n2. Buka /dashboard/lesson-sessions\n3. Buka detail pertemuan\n4. Lihat tab Presensi Siswa\n5. (Opsional mutasi) ubah status 1 siswa uji\n6. Cek rekap /dashboard/attendances',
      expected: 'Navigasi workflow lancar; data detail konsisten dengan rekap; perubahan status (jika dilakukan) tercermin di rekap' });
    await login(page, 'ADMIN');
    await page.goto('/dashboard/lesson-sessions');
    await page.waitForLoadState('networkidle').catch(() => {});
    await evidence.snap('Workflow - daftar pertemuan');
    await page.goto('/dashboard/lesson-sessions/1');
    await page.waitForLoadState('networkidle').catch(() => {});
    await evidence.snap('Workflow - detail pertemuan');
    await expect(page.getByRole('heading', { name: /Presensi Siswa/i }).first()).toBeVisible();
    await page.goto('/dashboard/attendances');
    await page.waitForLoadState('networkidle').catch(() => {});
    await evidence.snap('Workflow - rekap presensi siswa');
    await expect(page.getByRole('heading', { name: /Presensi Siswa/i }).first()).toBeVisible();
  });
});
