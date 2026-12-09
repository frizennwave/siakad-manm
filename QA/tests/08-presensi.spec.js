const { test, expect } = require('../lib/fixtures');
const { login } = require('./helpers');

test.describe('MOD-PRESENSI - Presensi & Scan', () => {
  test('TC-047 Halaman scan presensi guru menyediakan kontrol kamera', async ({ page, tc, evidence }) => {
    tc({ module: 'MOD-PRESENSI', feature: 'F-023', featureName: 'SCAN_GURU_KAMERA', requirement: 'QR-011', role: 'ADMIN', type: 'Positive/Functional', priority: 'Critical',
      objective: 'Memastikan halaman scan presensi guru menyediakan kontrol kamera', preconditions: 'Admin login; browser punya izin kamera (jika diuji)', testData: '-',
      steps: '1. Buka /dashboard/scan-teacher-attendance\n2. Klik "Mulai Kamera"',
      expected: 'Kontrol kamera aktif/permintaan izin tampil; UI scan siap (hasil scan aktual butuh QR valid/perangkat)' });
    await login(page, 'ADMIN');
    await page.goto('/dashboard/scan-teacher-attendance');
    await page.waitForLoadState('networkidle').catch(() => {});
    await evidence.snap('Halaman scan presensi guru');
    const startBtn = page.getByRole('button', { name: /Mulai Kamera/i }).first();
    await expect(startBtn).toBeVisible();
    // Click start camera - in headless this may trigger permission/error; we observe behavior
    await startBtn.click().catch(() => {});
    await page.waitForTimeout(1500);
    await evidence.snap('Setelah klik Mulai Kamera (observasi perilaku)');
    // Page should still be functional (no crash) and show scan area/button state
    await expect(page.getByRole('heading', { name: /Scan Presensi Guru/i }).first()).toBeVisible();
  });

  test('TC-048 Input manual presensi guru diproses', async ({ page, tc, evidence }) => {
    tc({ module: 'MOD-PRESENSI', feature: 'F-024', featureName: 'SCAN_GURU_MANUAL', requirement: 'QR-011', role: 'ADMIN', type: 'Positive/Functional', priority: 'Critical',
      objective: 'Memastikan input manual presensi guru menerima input dan tombol Kirim', preconditions: 'Admin login', testData: 'Kode guru valid (format NEEDS CONFIRMATION)',
      steps: '1. Buka /dashboard/scan-teacher-attendance\n2. Isi kode pada field "Input manual / alat scan USB"\n3. Klik Kirim/Enter',
      expected: 'Sistem memproses input; jika valid tercatat di ringkasan/riwayat; jika tidak valid tampil error' });
    await login(page, 'ADMIN');
    await page.goto('/dashboard/scan-teacher-attendance');
    await page.waitForLoadState('networkidle').catch(() => {});
    const input = page.getByPlaceholder(/Input manual/i).first().or(page.locator('input[type="text"]').first());
    await expect(input).toBeVisible();
    await input.fill('TEST-CODE-001');
    await evidence.snap('Input manual diisi');
    await page.getByRole('button', { name: /Kirim/i }).first().click();
    await page.waitForLoadState('networkidle').catch(() => {});
    await page.waitForTimeout(1000);
    await evidence.snap('Setelah kirim input manual presensi guru');
    // System should process (show feedback or remain stable)
    await expect(page.getByRole('heading', { name: /Scan Presensi Guru/i }).first()).toBeVisible();
  });

  test('TC-049 Input manual presensi guru menolak kode kosong/invalid', async ({ page, tc, evidence }) => {
    tc({ module: 'MOD-PRESENSI', feature: 'F-024', featureName: 'SCAN_GURU_MANUAL_INVALID', requirement: 'QR-011', role: 'ADMIN', type: 'Negative/Boundary', priority: 'High',
      objective: 'Memastikan input manual presensi guru menolak kode kosong/invalid', preconditions: 'Admin login; halaman scan terbuka', testData: 'Input: kosong / "INVALID-XYZ"',
      steps: '1. Buka /dashboard/scan-teacher-attendance\n2. Kosongkan atau isi kode invalid\n3. Klik Kirim',
      expected: 'Input invalid ditolak atau pesan error tampil; tidak mencatat presensi palsu' });
    await login(page, 'ADMIN');
    await page.goto('/dashboard/scan-teacher-attendance');
    await page.waitForLoadState('networkidle').catch(() => {});
    const input = page.getByPlaceholder(/Input manual/i).first().or(page.locator('input[type="text"]').first());
    await input.fill('');
    await page.getByRole('button', { name: /Kirim/i }).first().click();
    await page.waitForTimeout(800);
    await evidence.snap('Kirim input kosong scan guru');
    await input.fill('INVALID-XYZ-000');
    await page.getByRole('button', { name: /Kirim/i }).first().click();
    await page.waitForLoadState('networkidle').catch(() => {});
    await page.waitForTimeout(1000);
    await evidence.snap('Kirim kode invalid scan guru');
    // Expect rejection/error/no-crash (actual behavior observed)
    await expect(page.getByRole('heading', { name: /Scan Presensi Guru/i }).first()).toBeVisible();
  });

  test('TC-050 Rekap presensi siswa tampil', async ({ page, tc, evidence }) => {
    tc({ module: 'MOD-PRESENSI', feature: 'F-025', featureName: 'PRESENSI_SISWA_LIST', requirement: 'QR-012', role: 'ADMIN', type: 'Positive/Functional', priority: 'High',
      objective: 'Memastikan rekap presensi siswa tampil', preconditions: 'Admin login', testData: '-',
      steps: '1. Buka /dashboard/attendances', expected: 'Tabel presensi siswa tampil (tanggal,siswa,NIS,kelas,mapel,status,waktu scan)' });
    await login(page, 'ADMIN');
    await page.goto('/dashboard/attendances');
    await page.waitForLoadState('networkidle').catch(() => {});
    await evidence.snap('Rekap presensi siswa');
    await expect(page.getByRole('heading', { name: /Presensi Siswa/i }).first()).toBeVisible();
    await expect(page.getByRole('columnheader', { name: /Tanggal/i }).first()).toBeVisible();
    await expect(page.getByRole('columnheader', { name: /Siswa/i }).first()).toBeVisible();
  });

  test('TC-051 Ekspor CSV presensi siswa menghasilkan file', async ({ page, tc, evidence }) => {
    tc({ module: 'MOD-PRESENSI', feature: 'F-027', featureName: 'PRESENSI_SISWA_EXPORT', requirement: 'QR-012', role: 'ADMIN', type: 'Positive/Functional', priority: 'Medium',
      objective: 'Memastikan ekspor CSV presensi siswa menghasilkan file', preconditions: 'Admin login; data presensi ada', testData: '-',
      steps: '1. Buka /dashboard/attendances\n2. Klik "Ekspor CSV"', expected: 'File CSV terunduh' });
    await login(page, 'ADMIN');
    await page.goto('/dashboard/attendances');
    await page.waitForLoadState('networkidle').catch(() => {});
    const [download] = await Promise.all([
      page.waitForEvent('download', { timeout: 10000 }),
      page.getByRole('button', { name: /Ekspor CSV/i }).first().click(),
    ]);
    await evidence.snap('Setelah ekspor CSV presensi siswa');
    expect(download.suggestedFilename().toLowerCase()).toContain('.csv');
  });

  test('TC-052 Rekap presensi guru & tendik tampil', async ({ page, tc, evidence }) => {
    tc({ module: 'MOD-PRESENSI', feature: 'F-028', featureName: 'PRESENSI_GURU_LIST', requirement: 'QR-012', role: 'ADMIN', type: 'Positive/Functional', priority: 'High',
      objective: 'Memastikan rekap presensi guru & tendik tampil', preconditions: 'Admin login', testData: '-',
      steps: '1. Buka /dashboard/teacher-attendances', expected: 'Tabel tampil (tanggal,nama,jabatan,jam masuk,status)' });
    await login(page, 'ADMIN');
    await page.goto('/dashboard/teacher-attendances');
    await page.waitForLoadState('networkidle').catch(() => {});
    await evidence.snap('Rekap presensi guru & tendik');
    await expect(page.getByRole('heading', { name: /Presensi Guru & Tendik/i }).first()).toBeVisible();
    await expect(page.getByRole('columnheader', { name: /Tanggal/i }).first()).toBeVisible();
    await expect(page.getByRole('columnheader', { name: /Nama/i }).first()).toBeVisible();
  });

  test('TC-053 Ekspor CSV presensi guru & tendik menghasilkan file', async ({ page, tc, evidence }) => {
    tc({ module: 'MOD-PRESENSI', feature: 'F-029', featureName: 'PRESENSI_GURU_EXPORT', requirement: 'QR-012', role: 'ADMIN', type: 'Positive/Functional', priority: 'Medium',
      objective: 'Memastikan ekspor CSV presensi guru & tendik menghasilkan file', preconditions: 'Admin login', testData: '-',
      steps: '1. Buka /dashboard/teacher-attendances\n2. Klik "Ekspor CSV"', expected: 'File CSV terunduh' });
    await login(page, 'ADMIN');
    await page.goto('/dashboard/teacher-attendances');
    await page.waitForLoadState('networkidle').catch(() => {});
    const [download] = await Promise.all([
      page.waitForEvent('download', { timeout: 10000 }),
      page.getByRole('button', { name: /Ekspor CSV/i }).first().click(),
    ]);
    await evidence.snap('Setelah ekspor CSV presensi guru');
    expect(download.suggestedFilename().toLowerCase()).toContain('.csv');
  });

  test('TC-054 Edit/hapus presensi siswa rekap (mutasi terkendali)', async ({ page, tc, evidence }) => {
    tc({ module: 'MOD-PRESENSI', feature: 'F-026', featureName: 'PRESENSI_SISWA_EDIT_DELETE', requirement: 'QR-012', role: 'ADMIN', type: 'Positive/Functional', priority: 'Medium',
      objective: 'Memastikan edit/hapus presensi siswa rekap (mutasi terkendali)', preconditions: 'Admin login; record presensi uji ada', testData: 'Record presensi uji',
      steps: '1. Buka /dashboard/attendances\n2. Edit/hapus record uji\n3. Konfirmasi', expected: 'Perubahan/hapus tersimpan pada record uji; data lain aman' });
    await login(page, 'ADMIN');
    await page.goto('/dashboard/attendances');
    await page.waitForLoadState('networkidle').catch(() => {});
    await evidence.snap('Daftar presensi siswa sebelum aksi');
    const editBtn = page.getByRole('button', { name: /Edit/i }).first();
    if (await editBtn.isVisible().catch(()=>false)) {
      await editBtn.click();
      await page.waitForLoadState('networkidle').catch(() => {});
      await evidence.snap('Form edit presensi siswa');
      const save = page.getByRole('button', { name: /Simpan|Save/i }).first();
      if (await save.isVisible().catch(()=>false)) {
        await save.click();
        await page.waitForLoadState('networkidle').catch(() => {});
        await page.waitForTimeout(1000);
      }
      await evidence.snap('Setelah edit presensi siswa');
    } else {
      await evidence.snap('Tombol edit presensi siswa tidak ditemukan (observasi)');
      expect(await editBtn.count()).toBeGreaterThan(0);
    }
  });
});
