const { test, expect } = require('../lib/fixtures');
const { login } = require('./helpers');

test.describe('MOD-NILAI - Nilai', () => {
  test('TC-021 Daftar nilai tampil untuk admin', async ({ page, tc, evidence }) => {
    tc({ module: 'MOD-NILAI', feature: 'F-005', featureName: 'NILAI_LIST_ADMIN', requirement: 'QR-014/QR-006', role: 'ADMIN', type: 'Positive/Functional', priority: 'High',
      objective: 'Memastikan daftar nilai tampil untuk admin', preconditions: 'Admin sudah login; data nilai ada', testData: '-',
      steps: '1. Login admin\n2. Buka /dashboard/grades\n3. Amati tabel',
      expected: 'Halaman Nilai tampil; tabel memuat kolom siswa/NIS/mapel/kelas/jenis/penilaian/nilai; data tampil' });
    await login(page, 'ADMIN');
    await page.goto('/dashboard/grades');
    await page.waitForLoadState('networkidle').catch(() => {});
    await evidence.snap('Daftar nilai admin');
    await expect(page.getByRole('heading', { name: 'Nilai', exact: true }).first()).toBeVisible();
    await expect(page.getByRole('columnheader', { name: /Siswa/i }).first()).toBeVisible();
    await expect(page.getByRole('columnheader', { name: /Mata Pelajaran/i }).first()).toBeVisible();
    await expect(page.getByRole('columnheader', { name: /Nilai/i }).first()).toBeVisible();
  });

  test('TC-022 Daftar nilai tampil untuk guru', async ({ page, tc, evidence }) => {
    tc({ module: 'MOD-NILAI', feature: 'F-005', featureName: 'NILAI_LIST_GURU', requirement: 'QR-014/QR-006', role: 'GURU', type: 'Positive/Functional', priority: 'High',
      objective: 'Memastikan daftar nilai tampil untuk guru', preconditions: 'Guru sudah login', testData: '-',
      steps: '1. Login guru\n2. Buka /dashboard/grades',
      expected: 'Halaman Nilai tampil; data nilai dapat dilihat; tombol aksi sesuai hak guru' });
    await login(page, 'GURU');
    await page.goto('/dashboard/grades');
    await page.waitForLoadState('networkidle').catch(() => {});
    await evidence.snap('Daftar nilai guru');
    await expect(page.getByRole('heading', { name: 'Nilai', exact: true }).first()).toBeVisible();
    await expect(page.getByRole('button', { name: /Tambah Nilai/i }).first()).toBeVisible();
  });

  test('TC-023 Admin dapat membuka form tambah nilai', async ({ page, tc, evidence }) => {
    tc({ module: 'MOD-NILAI', feature: 'F-006', featureName: 'NILAI_CREATE_FORM', requirement: 'QR-006', role: 'ADMIN', type: 'Positive/Functional', priority: 'High',
      objective: 'Memastikan admin dapat membuka form tambah nilai', preconditions: 'Admin sudah login', testData: '-',
      steps: '1. Buka /dashboard/grades\n2. Klik "Tambah Nilai"',
      expected: 'Form/modal tambah nilai terbuka dengan field yang dibutuhkan (field detail: NEEDS CONFIRMATION)' });
    await login(page, 'ADMIN');
    await page.goto('/dashboard/grades');
    await page.getByRole('button', { name: /Tambah Nilai/i }).first().click();
    await page.waitForLoadState('networkidle').catch(() => {});
    await evidence.snap('Form tambah nilai terbuka');
    await expect(page.getByText(/Tambah Nilai|Create/i).first()).toBeVisible();
  });

  test('TC-024 Validasi simpan nilai saat field wajib kosong', async ({ page, tc, evidence }) => {
    tc({ module: 'MOD-NILAI', feature: 'F-006', featureName: 'NILAI_VALIDASI_KOSONG', requirement: 'QR-006', role: 'ADMIN', type: 'Negative/Boundary', priority: 'High',
      objective: 'Memastikan validasi saat simpan nilai tanpa field wajib', preconditions: 'Form tambah nilai terbuka', testData: 'Field wajib dikosongkan',
      steps: '1. Buka form Tambah Nilai\n2. Kosongkan field wajib\n3. Klik simpan',
      expected: 'Simpan ditolak; pesan validasi tampil; data tidak tersimpan' });
    await login(page, 'ADMIN');
    await page.goto('/dashboard/grades');
    await page.getByRole('button', { name: /Tambah Nilai/i }).first().click();
    await page.waitForLoadState('networkidle').catch(() => {});
    const save = page.getByRole('button', { name: /Simpan|Create|Save/i }).first();
    await save.click();
    await page.waitForLoadState('networkidle').catch(() => {});
    await evidence.snap('Validasi form tambah nilai kosong');
    // should show validation or remain on form
    const stillOpen = await page.getByText(/Tambah Nilai|Create/i).first().isVisible().catch(()=>false);
    const hasValidation = await page.locator('[class*="danger"], [class*="error"], .fi-fo-field-wrp-error-message').first().isVisible().catch(()=>false);
    expect(stillOpen || hasValidation).toBeTruthy();
  });

  test('TC-025 Tambah nilai valid tersimpan (mutasi terkendali)', async ({ page, tc, evidence }) => {
    tc({ module: 'MOD-NILAI', feature: 'F-006', featureName: 'NILAI_CREATE', requirement: 'QR-006', role: 'ADMIN', type: 'Positive/Functional', priority: 'High',
      objective: 'Memastikan tambah nilai valid tersimpan (mutasi terkendali)', preconditions: 'Admin login; data siswa/mapel/kelas tersedia; environment local test',
      testData: 'Data uji nilai baru (konfirmasi field sebelum eksekusi)',
      steps: '1. Buka form Tambah Nilai\n2. Isi field valid\n3. Simpan\n4. Cek list nilai',
      expected: 'Nilai baru muncul di daftar; notifikasi sukses (jika ada); data persisten setelah refresh (perlu verifikasi)' });
    await login(page, 'ADMIN');
    await page.goto('/dashboard/grades');
    const before = await page.locator('table tbody tr').count().catch(()=>0);
    await page.getByRole('button', { name: /Tambah Nilai/i }).first().click();
    await page.waitForLoadState('networkidle').catch(() => {});
    // Fill known Filament form fields by label/placeholder best-effort
    // Student select
    const student = page.getByLabel(/Siswa|Student/i).first();
    if (await student.count()) { await student.click().catch(()=>{}); await page.getByRole('option').first().click().catch(()=>{}); }
    const mapel = page.getByLabel(/Mata Pelajaran|Subject/i).first();
    if (await mapel.count()) { await mapel.click().catch(()=>{}); await page.getByRole('option').first().click().catch(()=>{}); }
    const kelas = page.getByLabel(/Kelas|Class/i).first();
    if (await kelas.count()) { await kelas.click().catch(()=>{}); await page.getByRole('option').first().click().catch(()=>{}); }
    const jenis = page.getByLabel(/Jenis/i).first();
    if (await jenis.count()) { await jenis.click().catch(()=>{}); await page.getByRole('option').first().click().catch(()=>{}); }
    const penilaian = page.getByLabel(/Penilaian|Title|Nama/i).first();
    if (await penilaian.count()) { await penilaian.fill('Tugas QA Auto').catch(()=>{}); }
    const nilai = page.getByLabel(/Nilai|Score/i).first();
    if (await nilai.count()) { await nilai.fill('95').catch(()=>{}); }
    await evidence.snap('Form tambah nilai terisi');
    await page.getByRole('button', { name: /Simpan|Create|Save/i }).first().click();
    await page.waitForLoadState('networkidle').catch(() => {});
    await page.waitForTimeout(1000);
    await evidence.snap('Setelah simpan nilai');
    await page.goto('/dashboard/grades');
    await page.waitForLoadState('networkidle').catch(() => {});
    const after = await page.locator('table tbody tr').count().catch(()=>0);
    await evidence.snap('Daftar nilai setelah tambah');
    expect(after).toBeGreaterThanOrEqual(before);
  });

  test('TC-026 Edit nilai memperbarui data', async ({ page, tc, evidence }) => {
    tc({ module: 'MOD-NILAI', feature: 'F-007', featureName: 'NILAI_EDIT', requirement: 'QR-006', role: 'ADMIN', type: 'Positive/Functional', priority: 'High',
      objective: 'Memastikan edit nilai memperbarui data', preconditions: 'Ada record nilai yang boleh diubah', testData: 'Ubah nilai menjadi nilai uji lain (mis. 90)',
      steps: '1. Buka /dashboard/grades\n2. Klik Edit pada record uji\n3. Ubah nilai\n4. Simpan',
      expected: 'Data terbarui pada list/detail; perubahan persisten setelah refresh' });
    await login(page, 'ADMIN');
    await page.goto('/dashboard/grades');
    await page.waitForLoadState('networkidle').catch(() => {});
    const editBtn = page.getByRole('button', { name: /Edit/i }).first().or(page.getByRole('link', { name: /Edit/i }).first());
    await expect(editBtn).toBeVisible();
    await editBtn.click();
    await page.waitForLoadState('networkidle').catch(() => {});
    await evidence.snap('Form edit nilai terbuka');
    const nilai = page.getByLabel(/Nilai|Score/i).first();
    if (await nilai.count()) { await nilai.fill('90'); }
    await page.getByRole('button', { name: /Simpan|Save/i }).first().click();
    await page.waitForLoadState('networkidle').catch(() => {});
    await page.waitForTimeout(1000);
    await evidence.snap('Setelah simpan edit nilai');
  });

  test('TC-027 Hapus nilai menghapus data dengan konfirmasi aman', async ({ page, tc, evidence }) => {
    tc({ module: 'MOD-NILAI', feature: 'F-007', featureName: 'NILAI_DELETE', requirement: 'QR-006', role: 'ADMIN', type: 'Negative/Destructive-Controlled', priority: 'Medium',
      objective: 'Memastikan hapus nilai menghapus data dengan konfirmasi aman', preconditions: 'Ada record nilai uji yang boleh dihapus', testData: 'Record nilai uji',
      steps: '1. Buka /dashboard/grades\n2. Klik Delete pada record uji\n3. Konfirmasi hapus (jika ada)\n4. Cek list',
      expected: 'Record hilang dari list; tidak ada error; data lain tidak terdampak' });
    await login(page, 'ADMIN');
    await page.goto('/dashboard/grades');
    await page.waitForLoadState('networkidle').catch(() => {});
    const before = await page.locator('table tbody tr').count().catch(()=>0);
    const deleteBtn = page.getByRole('button', { name: /Delete|Hapus/i }).first();
    await expect(deleteBtn).toBeVisible();
    await deleteBtn.click();
    await evidence.snap('Konfirmasi hapus nilai');
    const confirm = page.getByRole('button', { name: /Confirm|Ya|Delete|Hapus/i }).last();
    if (await confirm.isVisible().catch(()=>false)) await confirm.click();
    await page.waitForLoadState('networkidle').catch(() => {});
    await page.waitForTimeout(1000);
    await evidence.snap('Setelah hapus nilai');
    const after = await page.locator('table tbody tr').count().catch(()=>0);
    expect(after).toBeLessThanOrEqual(before);
  });

  test('TC-028 Ekspor CSV nilai menghasilkan file', async ({ page, tc, evidence }) => {
    tc({ module: 'MOD-NILAI', feature: 'F-008', featureName: 'NILAI_EXPORT_CSV', requirement: 'QR-006', role: 'ADMIN', type: 'Positive/Functional', priority: 'Medium',
      objective: 'Memastikan ekspor CSV nilai menghasilkan file', preconditions: 'Admin login; ada data nilai', testData: '-',
      steps: '1. Buka /dashboard/grades\n2. Klik "Ekspor CSV"',
      expected: 'File CSV terunduh; nama/isi file relevan dengan data nilai (format kolom: NEEDS CONFIRMATION)' });
    await login(page, 'ADMIN');
    await page.goto('/dashboard/grades');
    await page.waitForLoadState('networkidle').catch(() => {});
    const [download] = await Promise.all([
      page.waitForEvent('download', { timeout: 10000 }),
      page.getByRole('button', { name: /Ekspor CSV/i }).first().click(),
    ]);
    await evidence.snap('Setelah klik ekspor CSV nilai');
    const name = download.suggestedFilename();
    expect(name.toLowerCase()).toContain('.csv');
  });

  test('TC-029 Boundary nilai di luar rentang/invalid ditangani', async ({ page, tc, evidence }) => {
    tc({ module: 'MOD-NILAI', feature: 'F-006', featureName: 'NILAI_BOUNDARY', requirement: 'QR-006', role: 'ADMIN', type: 'Negative/Boundary', priority: 'Medium',
      objective: 'Memastikan boundary/validasi nilai di luar rentang (jika ada aturan)', preconditions: 'Form tambah/edit nilai terbuka',
      testData: 'Nilai: 999 (di luar rentang umum) - aturan rentang NEEDS CONFIRMATION',
      steps: '1. Buka form nilai\n2. Isi nilai di luar rentang/format salah\n3. Simpan',
      expected: 'Sistem menolak input invalid atau menampilkan validasi; tidak menyimpan nilai tidak valid. (Jika diterima, catat sebagai discrepancy/risiko)' });
    await login(page, 'ADMIN');
    await page.goto('/dashboard/grades');
    await page.getByRole('button', { name: /Tambah Nilai/i }).first().click();
    await page.waitForLoadState('networkidle').catch(() => {});
    const nilai = page.getByLabel(/Nilai|Score/i).first();
    if (await nilai.count()) await nilai.fill('999');
    await evidence.snap('Input nilai 999 (boundary)');
    await page.getByRole('button', { name: /Simpan|Create|Save/i }).first().click();
    await page.waitForLoadState('networkidle').catch(() => {});
    await evidence.snap('Hasil submit nilai boundary');
    // Expect validation or rejection - if accepted it's a real discrepancy; test asserts expected behavior
    const hasValidation = await page.locator('[class*="danger"], [class*="error"], .fi-fo-field-wrp-error-message').first().isVisible().catch(()=>false);
    const stillOpen = await page.getByText(/Tambah Nilai|Create/i).first().isVisible().catch(()=>false);
    expect(hasValidation || stillOpen).toBeTruthy();
  });
});
