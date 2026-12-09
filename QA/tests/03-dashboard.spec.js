const { test, expect } = require('../lib/fixtures');
const { login, expectRedirectToLogin } = require('./helpers');

test.describe('MOD-DASH - Dashboard', () => {
  test('TC-011 Dashboard admin memuat ringkasan/stat utama', async ({ page, tc, evidence }) => {
    tc({ module: 'MOD-DASH', feature: 'F-004', featureName: 'DASHBOARD_ADMIN', requirement: 'QR-005', role: 'ADMIN', type: 'Positive/Smoke', priority: 'High',
      objective: 'Memastikan dashboard admin memuat ringkasan/stat utama',
      preconditions: 'Admin sudah login', testData: '-', steps: '1. Login sebagai admin\n2. Buka /dashboard\n3. Amati widget/stat/tabel ringkasan',
      expected: 'Dashboard tampil; stat (siswa aktif/guru/pertemuan/kehadiran/surat) atau ringkasan setara tampil; tidak ada error halaman' });
    await login(page, 'ADMIN');
    await page.goto('/dashboard');
    await page.waitForLoadState('networkidle').catch(() => {});
    await evidence.snap('Dashboard admin');
    await expect(page.getByRole('heading', { name: /Beranda/i }).first()).toBeVisible();
    await expect(page.getByText(/Siswa Aktif/i).first()).toBeVisible();
    await expect(page.getByText(/Guru & Tendik Aktif/i).first()).toBeVisible();
    await expect(page.getByText(/Surat Menunggu Verifikasi/i).first()).toBeVisible();
  });

  test('TC-012 Dashboard guru memuat konten sesuai role', async ({ page, tc, evidence }) => {
    tc({ module: 'MOD-DASH', feature: 'F-004', featureName: 'DASHBOARD_GURU', requirement: 'QR-005', role: 'GURU', type: 'Positive/Smoke', priority: 'High',
      objective: 'Memastikan dashboard guru memuat konten sesuai role',
      preconditions: 'Guru sudah login', testData: '-', steps: '1. Login sebagai guru\n2. Buka /dashboard',
      expected: 'Dashboard guru tampil (salam/pertemuan hari ini); tanpa menu admin-only' });
    await login(page, 'GURU');
    await page.goto('/dashboard');
    await page.waitForLoadState('networkidle').catch(() => {});
    await evidence.snap('Dashboard guru');
    await expect(page.getByRole('heading', { name: /Beranda/i }).first()).toBeVisible();
    await expect(page.getByText(/Selamat siang, Guru A|Guru A/i).first()).toBeVisible();
    await expect(page.getByText(/Pertemuan Hari Ini/i).first()).toBeVisible();
    await expect(page.getByRole('link', { name: 'Scan Presensi Guru' })).toHaveCount(0);
  });

  test('TC-013 Dashboard murid memuat konten sesuai role', async ({ page, tc, evidence }) => {
    tc({ module: 'MOD-DASH', feature: 'F-004', featureName: 'DASHBOARD_MURID', requirement: 'QR-005', role: 'MURID', type: 'Positive/Smoke', priority: 'High',
      objective: 'Memastikan dashboard murid memuat konten sesuai role',
      preconditions: 'Murid sudah login', testData: '-', steps: '1. Login sebagai murid\n2. Buka /dashboard',
      expected: 'Dashboard murid tampil (jadwal hari ini/nilai terbaru); tanpa menu admin/guru' });
    await login(page, 'MURID');
    await page.goto('/dashboard');
    await page.waitForLoadState('networkidle').catch(() => {});
    await evidence.snap('Dashboard murid');
    await expect(page.getByRole('heading', { name: /Beranda/i }).first()).toBeVisible();
    await expect(page.getByText(/Selamat siang, Budi|Budi/i).first()).toBeVisible();
    await expect(page.getByText(/Jadwal Hari Ini/i).first()).toBeVisible();
    await expect(page.getByRole('link', { name: 'Scan Presensi Guru' })).toHaveCount(0);
  });
});
