const { test, expect } = require('../lib/fixtures');
const { login } = require('./helpers');

test.describe('MOD-MURID - Self Service Murid', () => {
  test('TC-062 Murid dapat melihat jadwal sendiri', async ({ page, tc, evidence }) => {
    tc({ module: 'MOD-MURID', feature: 'F-035', featureName: 'MURID_JADWAL', requirement: 'QR-014', role: 'MURID', type: 'Positive/Functional', priority: 'High',
      objective: 'Memastikan murid dapat melihat jadwal sendiri', preconditions: 'Murid login', testData: '-',
      steps: '1. Login murid\n2. Buka /dashboard/my-schedule', expected: 'Tabel jadwal tampil (hari/jam/mapel/guru/semester) sesuai kelas murid' });
    await login(page, 'MURID');
    await page.goto('/dashboard/my-schedule');
    await page.waitForLoadState('networkidle').catch(() => {});
    await evidence.snap('Jadwal saya (murid)');
    await expect(page.getByRole('heading', { name: /Jadwal Saya/i }).first()).toBeVisible();
    await expect(page.getByRole('columnheader', { name: /Hari/i }).first()).toBeVisible();
  });

  test('TC-063 Murid dapat melihat nilai sendiri', async ({ page, tc, evidence }) => {
    tc({ module: 'MOD-MURID', feature: 'F-036', featureName: 'MURID_NILAI', requirement: 'QR-014', role: 'MURID', type: 'Positive/Functional', priority: 'High',
      objective: 'Memastikan murid dapat melihat nilai sendiri', preconditions: 'Murid login', testData: '-',
      steps: '1. Login murid\n2. Buka /dashboard/my-grades', expected: 'Tabel nilai tampil (mapel/jenis/penilaian/nilai/summary); hanya data milik murid' });
    await login(page, 'MURID');
    await page.goto('/dashboard/my-grades');
    await page.waitForLoadState('networkidle').catch(() => {});
    await evidence.snap('Nilai saya (murid)');
    await expect(page.getByRole('heading', { name: /Nilai Saya/i }).first()).toBeVisible();
    await expect(page.getByRole('columnheader', { name: /Mata Pelajaran/i }).first()).toBeVisible();
  });

  test('TC-064 Murid dapat melihat presensi sendiri', async ({ page, tc, evidence }) => {
    tc({ module: 'MOD-MURID', feature: 'F-037', featureName: 'MURID_PRESENSI', requirement: 'QR-014', role: 'MURID', type: 'Positive/Functional', priority: 'High',
      objective: 'Memastikan murid dapat melihat presensi sendiri', preconditions: 'Murid login', testData: '-',
      steps: '1. Login murid\n2. Buka /dashboard/my-attendance', expected: 'Tabel presensi tampil (tanggal/mapel/jam/status/waktu scan)' });
    await login(page, 'MURID');
    await page.goto('/dashboard/my-attendance');
    await page.waitForLoadState('networkidle').catch(() => {});
    await evidence.snap('Presensi saya (murid)');
    await expect(page.getByRole('heading', { name: /Presensi Saya/i }).first()).toBeVisible();
    await expect(page.getByRole('columnheader', { name: /Status/i }).first()).toBeVisible();
  });

  test('TC-065 Murid dapat melihat daftar surat izin sendiri', async ({ page, tc, evidence }) => {
    tc({ module: 'MOD-MURID', feature: 'F-038', featureName: 'MURID_SURAT_LIST', requirement: 'QR-015', role: 'MURID', type: 'Positive/Functional', priority: 'High',
      objective: 'Memastikan murid dapat melihat daftar surat izin sendiri', preconditions: 'Murid login', testData: '-',
      steps: '1. Login murid\n2. Buka /dashboard/my-letters', expected: 'Halaman surat tampil; daftar/empty state muncul dengan benar; tombol Ajukan Surat ada' });
    await login(page, 'MURID');
    await page.goto('/dashboard/my-letters');
    await page.waitForLoadState('networkidle').catch(() => {});
    await evidence.snap('Surat izin saya (murid)');
    await expect(page.getByRole('heading', { name: /Surat Izin/i }).first()).toBeVisible();
    await expect(page.getByRole('button', { name: /Ajukan Surat/i }).first()).toBeVisible();
  });

  test('TC-066 Kartu QR murid tampil', async ({ page, tc, evidence }) => {
    tc({ module: 'MOD-MURID', feature: 'F-040', featureName: 'MURID_QR', requirement: 'QR-016', role: 'MURID', type: 'Positive/Functional', priority: 'Medium',
      objective: 'Memastikan kartu QR murid tampil', preconditions: 'Murid login', testData: '-',
      steps: '1. Login murid\n2. Buka /dashboard/my-qr-card', expected: 'Halaman kartu QR murid tampil; identitas/QR terlihat' });
    await login(page, 'MURID');
    await page.goto('/dashboard/my-qr-card');
    await page.waitForLoadState('networkidle').catch(() => {});
    await evidence.snap('Kartu QR murid');
    await expect(page.getByRole('heading', { name: /Kartu QR/i }).first()).toBeVisible();
  });

  test('TC-067 Cetak kartu pelajar dapat dibuka', async ({ page, tc, evidence }) => {
    tc({ module: 'MOD-MURID', feature: 'F-042', featureName: 'MURID_CETAK_KARTU', requirement: 'QR-016', role: 'MURID', type: 'Positive/Functional', priority: 'Low',
      objective: 'Memastikan cetak kartu pelajar dapat dibuka', preconditions: 'Murid login', testData: '-',
      steps: '1. Login murid\n2. Buka /dashboard/print/cards/students?ids=1 (atau via UI)\n3. Amati halaman', expected: 'Halaman cetak kartu pelajar tampil; tombol Cetak tersedia' });
    await login(page, 'MURID');
    await page.goto('/dashboard/print/cards/students?ids=1');
    await page.waitForLoadState('networkidle').catch(() => {});
    await evidence.snap('Cetak kartu pelajar');
    await expect(page.getByRole('button', { name: /Cetak/i }).first()).toBeVisible();
  });
});

test.describe('MOD-GURU - Self Service Guru', () => {
  test('TC-068 Kartu QR guru tampil', async ({ page, tc, evidence }) => {
    tc({ module: 'MOD-GURU', feature: 'F-041', featureName: 'GURU_QR', requirement: 'QR-016', role: 'GURU', type: 'Positive/Functional', priority: 'Medium',
      objective: 'Memastikan kartu QR guru tampil', preconditions: 'Guru login', testData: '-',
      steps: '1. Login guru\n2. Buka /dashboard/teacher-qr-card', expected: 'Halaman kartu QR guru tampil; identitas/QR terlihat' });
    await login(page, 'GURU');
    await page.goto('/dashboard/teacher-qr-card');
    await page.waitForLoadState('networkidle').catch(() => {});
    await evidence.snap('Kartu QR guru');
    await expect(page.getByRole('heading', { name: /Kartu QR/i }).first()).toBeVisible();
  });

  test('TC-069 Cetak kartu guru & tendik dapat dibuka', async ({ page, tc, evidence }) => {
    tc({ module: 'MOD-GURU', feature: 'F-043', featureName: 'GURU_CETAK_KARTU', requirement: 'QR-016', role: 'GURU', type: 'Positive/Functional', priority: 'Low',
      objective: 'Memastikan cetak kartu guru & tendik dapat dibuka', preconditions: 'Guru login', testData: '-',
      steps: '1. Login guru\n2. Buka /dashboard/print/cards/teachers?ids=1 (atau via UI)', expected: 'Halaman cetak kartu guru & tendik tampil; tombol Cetak tersedia' });
    await login(page, 'GURU');
    await page.goto('/dashboard/print/cards/teachers?ids=1');
    await page.waitForLoadState('networkidle').catch(() => {});
    await evidence.snap('Cetak kartu guru tendik');
    await expect(page.getByRole('button', { name: /Cetak/i }).first()).toBeVisible();
  });
});
