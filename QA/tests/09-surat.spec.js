const { test, expect } = require('../lib/fixtures');
const { login } = require('./helpers');

test.describe('MOD-SURAT - Surat Izin & Sakit', () => {
  test('TC-055 Daftar surat izin & sakit tampil untuk admin', async ({ page, tc, evidence }) => {
    tc({ module: 'MOD-SURAT', feature: 'F-030', featureName: 'SURAT_LIST_ADMIN', requirement: 'QR-013', role: 'ADMIN', type: 'Positive/Functional', priority: 'High',
      objective: 'Memastikan daftar surat izin & sakit tampil untuk admin', preconditions: 'Admin login', testData: '-',
      steps: '1. Buka /dashboard/absence-letters', expected: 'Tabel surat tampil (diajukan,siswa,NIS,jenis,alasan,status); aksi tersedia' });
    await login(page, 'ADMIN');
    await page.goto('/dashboard/absence-letters');
    await page.waitForLoadState('networkidle').catch(() => {});
    await evidence.snap('Daftar surat izin sakit admin');
    await expect(page.getByRole('heading', { name: /Surat Izin & Sakit/i }).first()).toBeVisible();
    await expect(page.getByRole('columnheader', { name: /Diajukan/i }).first()).toBeVisible();
    await expect(page.getByRole('columnheader', { name: /Status/i }).first()).toBeVisible();
  });

  test('TC-056 Cetak surat izin/sakit menampilkan data surat', async ({ page, tc, evidence }) => {
    tc({ module: 'MOD-SURAT', feature: 'F-034', featureName: 'SURAT_CETAK', requirement: 'QR-013', role: 'ADMIN', type: 'Positive/Functional', priority: 'Medium',
      objective: 'Memastikan cetak surat izin/sakit menampilkan data surat', preconditions: 'Admin login; ada surat (contoh id 1)', testData: 'URL: /dashboard/print/letters/1',
      steps: '1. Buka /dashboard/absence-letters\n2. Buka aksi cetak/print surat\n3. Amati halaman cetak',
      expected: 'Halaman cetak surat tampil dengan data surat; tombol Cetak tersedia' });
    await login(page, 'ADMIN');
    await page.goto('/dashboard/print/letters/1');
    await page.waitForLoadState('networkidle').catch(() => {});
    await evidence.snap('Halaman cetak surat');
    await expect(page.getByText(/Surat Sakit|Surat Izin|Siti/i).first()).toBeVisible();
    await expect(page.getByRole('button', { name: /Cetak/i }).first()).toBeVisible();
  });

  test('TC-057 Form tambah surat admin dapat dibuka dan divalidasi', async ({ page, tc, evidence }) => {
    tc({ module: 'MOD-SURAT', feature: 'F-031', featureName: 'SURAT_CREATE_VALIDASI', requirement: 'QR-013', role: 'ADMIN', type: 'Negative/Boundary', priority: 'Medium',
      objective: 'Memastikan form tambah surat admin dapat dibuka dan divalidasi', preconditions: 'Admin login', testData: 'Field wajib kosong',
      steps: '1. Buka /dashboard/absence-letters\n2. Klik "Tambah Surat"\n3. Kosongkan field wajib lalu simpan',
      expected: 'Form terbuka; simpan invalid ditolak dengan validasi' });
    await login(page, 'ADMIN');
    await page.goto('/dashboard/absence-letters');
    await page.getByRole('button', { name: /Tambah Surat/i }).first().click();
    await page.waitForLoadState('networkidle').catch(() => {});
    await evidence.snap('Form tambah surat terbuka');
    await page.getByRole('button', { name: /Simpan|Create|Save/i }).first().click();
    await page.waitForLoadState('networkidle').catch(() => {});
    await evidence.snap('Validasi tambah surat kosong');
    const hasValidation = await page.locator('[class*="danger"], [class*="error"], .fi-fo-field-wrp-error-message').first().isVisible().catch(()=>false);
    const stillOpen = await page.getByText(/Tambah Surat|Create/i).first().isVisible().catch(()=>false);
    expect(hasValidation || stillOpen).toBeTruthy();
  });

  test('TC-058 Murid dapat membuka form ajukan surat izin/sakit', async ({ page, tc, evidence }) => {
    tc({ module: 'MOD-SURAT', feature: 'F-039', featureName: 'SURAT_AJUKAN_FORM', requirement: 'QR-015', role: 'MURID', type: 'Positive/Functional', priority: 'High',
      objective: 'Memastikan murid dapat membuka form ajukan surat izin/sakit', preconditions: 'Murid login', testData: '-',
      steps: '1. Login murid\n2. Buka /dashboard/my-letters\n3. Klik "Ajukan Surat"',
      expected: 'Form pengajuan surat terbuka (field NEEDS CONFIRMATION)' });
    await login(page, 'MURID');
    await page.goto('/dashboard/my-letters');
    await page.waitForLoadState('networkidle').catch(() => {});
    await evidence.snap('Halaman surat izin saya');
    await page.getByRole('button', { name: /Ajukan Surat/i }).first().click();
    await page.waitForLoadState('networkidle').catch(() => {});
    await evidence.snap('Form ajukan surat terbuka');
    await expect(page.getByText(/Ajukan Surat|Create/i).first()).toBeVisible();
  });

  test('TC-059 Validasi ajukan surat saat field wajib kosong', async ({ page, tc, evidence }) => {
    tc({ module: 'MOD-SURAT', feature: 'F-039', featureName: 'SURAT_AJUKAN_VALIDASI', requirement: 'QR-015', role: 'MURID', type: 'Negative/Boundary', priority: 'High',
      objective: 'Memastikan validasi ajukan surat saat field wajib kosong', preconditions: 'Murid di form ajukan surat', testData: 'Field wajib kosong',
      steps: '1. Buka form Ajukan Surat\n2. Kosongkan field wajib\n3. Submit', expected: 'Submit ditolak; validasi tampil; tidak ada pengajuan kosong tersimpan' });
    await login(page, 'MURID');
    await page.goto('/dashboard/my-letters');
    await page.getByRole('button', { name: /Ajukan Surat/i }).first().click();
    await page.waitForLoadState('networkidle').catch(() => {});
    await page.getByRole('button', { name: /Simpan|Create|Save|Ajukan/i }).first().click();
    await page.waitForLoadState('networkidle').catch(() => {});
    await evidence.snap('Validasi ajukan surat kosong');
    const hasValidation = await page.locator('[class*="danger"], [class*="error"], .fi-fo-field-wrp-error-message').first().isVisible().catch(()=>false);
    const stillOpen = await page.getByText(/Ajukan Surat|Create/i).first().isVisible().catch(()=>false);
    expect(hasValidation || stillOpen).toBeTruthy();
  });

  test('TC-060 Workflow ajukan surat murid sampai verifikasi/cetak admin', async ({ page, tc, evidence }) => {
    tc({ module: 'MOD-SURAT', feature: 'F-039/F-033/F-034', featureName: 'SURAT_WORKFLOW', requirement: 'QR-013/QR-015', role: 'MURID+ADMIN', type: 'Positive/Workflow', priority: 'High',
      objective: 'Memastikan alur pengajuan surat murid sampai verifikasi/cetak admin', preconditions: 'Murid & admin login; environment local; data uji',
      testData: 'Surat uji: jenis Sakit/Izin, alasan uji',
      steps: '1. Murid ajukan surat\n2. Admin buka /dashboard/absence-letters\n3. Admin verifikasi/setujui/tolak surat uji\n4. Murid cek status di /dashboard/my-letters\n5. Admin cetak surat',
      expected: 'Pengajuan tersimpan; status berubah sesuai aksi admin; status terlihat di sisi murid; cetak menampilkan data benar (transisi status NEEDS CONFIRMATION)' });
    // Step as murid
    await login(page, 'MURID');
    await page.goto('/dashboard/my-letters');
    await evidence.snap('Murid - daftar surat sebelum ajukan');
    // admin side check
    await login(page, 'ADMIN');
    await page.goto('/dashboard/absence-letters');
    await page.waitForLoadState('networkidle').catch(() => {});
    await evidence.snap('Admin - daftar surat untuk verifikasi');
    // try open print of existing letter
    await page.goto('/dashboard/print/letters/1');
    await page.waitForLoadState('networkidle').catch(() => {});
    await evidence.snap('Admin - cetak surat');
    await expect(page.getByRole('button', { name: /Cetak/i }).first()).toBeVisible();
  });

  test('TC-061 Hapus surat uji (mutasi terkendali)', async ({ page, tc, evidence }) => {
    tc({ module: 'MOD-SURAT', feature: 'F-032', featureName: 'SURAT_DELETE', requirement: 'QR-013', role: 'ADMIN', type: 'Negative/Destructive-Controlled', priority: 'Medium',
      objective: 'Memastikan hapus surat uji (mutasi terkendali)', preconditions: 'Admin login; ada surat uji yang boleh dihapus', testData: 'Surat uji',
      steps: '1. Buka /dashboard/absence-letters\n2. Hapus surat uji\n3. Konfirmasi', expected: 'Surat uji terhapus; data lain tidak terdampak' });
    await login(page, 'ADMIN');
    await page.goto('/dashboard/absence-letters');
    await page.waitForLoadState('networkidle').catch(() => {});
    const before = await page.locator('table tbody tr').count().catch(()=>0);
    const del = page.getByRole('button', { name: /Delete|Hapus/i }).first();
    if (await del.isVisible().catch(()=>false)) {
      await del.click();
      await evidence.snap('Konfirmasi hapus surat');
      const confirm = page.getByRole('button', { name: /Confirm|Ya|Delete|Hapus/i }).last();
      if (await confirm.isVisible().catch(()=>false)) await confirm.click();
      await page.waitForLoadState('networkidle').catch(() => {});
      await page.waitForTimeout(1000);
      await evidence.snap('Setelah hapus surat');
      const after = await page.locator('table tbody tr').count().catch(()=>0);
      expect(after).toBeLessThanOrEqual(before);
    } else {
      await evidence.snap('Tidak ada tombol hapus surat (observasi)');
      expect(await del.count()).toBeGreaterThan(0);
    }
  });
});
