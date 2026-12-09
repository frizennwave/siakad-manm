const { test, expect } = require('../lib/fixtures');
const { login, expectRedirectToLogin } = require('./helpers');

test.describe('MOD-AKSES - Kontrol Akses & Role', () => {
  test('TC-014 Menu admin menampilkan modul administrasi', async ({ page, tc, evidence }) => {
    tc({ module: 'MOD-AKSES', feature: 'F-044', featureName: 'AKSES_MENU_ADMIN', requirement: 'QR-003', role: 'ADMIN', type: 'Positive/Access Control', priority: 'Critical',
      objective: 'Memastikan menu admin menampilkan modul administrasi', preconditions: 'Admin sudah login', testData: '-',
      steps: '1. Login admin\n2. Amati sidebar/menu',
      expected: 'Menu tampil: Beranda, Nilai, Kalender Akademik, Jadwal Pelajaran, Pertemuan, Scan Presensi Guru, Presensi Siswa, Presensi Guru & Tendik, Surat Izin & Sakit' });
    await login(page, 'ADMIN');
    await evidence.snap('Sidebar menu admin');
    for (const name of ['Beranda','Nilai','Kalender Akademik','Jadwal Pelajaran','Pertemuan','Scan Presensi Guru','Presensi Siswa','Presensi Guru & Tendik','Surat Izin & Sakit']) {
      await expect(page.getByRole('link', { name, exact: true }).first()).toBeVisible();
    }
  });

  test('TC-015 Menu guru tidak menampilkan fitur admin-only', async ({ page, tc, evidence }) => {
    tc({ module: 'MOD-AKSES', feature: 'F-044', featureName: 'AKSES_MENU_GURU', requirement: 'QR-003', role: 'GURU', type: 'Positive/Access Control', priority: 'Critical',
      objective: 'Memastikan menu guru tidak menampilkan fitur admin-only', preconditions: 'Guru sudah login', testData: '-',
      steps: '1. Login guru\n2. Amati sidebar/menu',
      expected: 'Menu guru tampil (Nilai, Kalender, Jadwal, Pertemuan, Presensi Siswa, Kartu QR Saya); tidak ada Scan Presensi Guru/Presensi Guru & Tendik/Surat Izin & Sakit admin' });
    await login(page, 'GURU');
    await evidence.snap('Sidebar menu guru');
    for (const name of ['Nilai','Kalender Akademik','Jadwal Pelajaran','Pertemuan','Presensi Siswa','Kartu QR Saya']) {
      await expect(page.getByRole('link', { name, exact: true }).first()).toBeVisible();
    }
    await expect(page.getByRole('link', { name: 'Scan Presensi Guru' })).toHaveCount(0);
    await expect(page.getByRole('link', { name: 'Presensi Guru & Tendik' })).toHaveCount(0);
    await expect(page.getByRole('link', { name: 'Surat Izin & Sakit' })).toHaveCount(0);
  });

  test('TC-016 Menu murid hanya menampilkan layanan self-service', async ({ page, tc, evidence }) => {
    tc({ module: 'MOD-AKSES', feature: 'F-044', featureName: 'AKSES_MENU_MURID', requirement: 'QR-003', role: 'MURID', type: 'Positive/Access Control', priority: 'Critical',
      objective: 'Memastikan menu murid hanya menampilkan layanan self-service', preconditions: 'Murid sudah login', testData: '-',
      steps: '1. Login murid\n2. Amati sidebar/menu',
      expected: 'Menu murid tampil (Jadwal Saya, Nilai Saya, Presensi Saya, Surat Izin Saya, Kartu QR Saya); tidak ada menu manajemen admin/guru' });
    await login(page, 'MURID');
    await evidence.snap('Sidebar menu murid');
    for (const name of ['Jadwal Saya','Nilai Saya','Presensi Saya','Surat Izin Saya','Kartu QR Saya']) {
      await expect(page.getByRole('link', { name, exact: true }).first()).toBeVisible();
    }
    await expect(page.getByRole('link', { name: 'Scan Presensi Guru' })).toHaveCount(0);
    await expect(page.getByRole('link', { name: 'Nilai', exact: true })).toHaveCount(0);
  });

  test('TC-017 Murid tidak bisa akses halaman scan presensi guru via URL langsung', async ({ page, tc, evidence }) => {
    tc({ module: 'MOD-AKSES', feature: 'F-044', featureName: 'AKSES_URL_MURID_SCAN', requirement: 'QR-003', role: 'MURID', type: 'Negative/Access Control', priority: 'Critical',
      objective: 'Memastikan murid tidak bisa akses halaman admin via URL langsung (Scan Presensi Guru)', preconditions: 'Murid sudah login', testData: 'URL: /dashboard/scan-teacher-attendance',
      steps: '1. Login sebagai murid\n2. Buka URL /dashboard/scan-teacher-attendance langsung',
      expected: 'Akses ditolak (403/redirect ke dashboard/login/not found sesuai kebijakan). Tidak menampilkan form scan admin. (Expected pasti: NEEDS CONFIRMATION)' });
    await login(page, 'MURID');
    await page.goto('/dashboard/scan-teacher-attendance');
    await page.waitForLoadState('networkidle').catch(() => {});
    await evidence.snap('Murid akses URL scan presensi guru');
    // expected: denied. Accept 403/404 page or redirect away from scan page
    const url = page.url();
    const denied = /\/dashboard\/login/.test(url) || /\/dashboard$/.test(url) || await page.getByText(/403|Forbidden|Not Found|404/i).first().isVisible().catch(() => false);
    const scanVisible = await page.getByRole('heading', { name: /Scan Presensi Guru/i }).first().isVisible().catch(() => false);
    expect(denied || !scanVisible).toBeTruthy();
  });

  test('TC-018 Murid tidak bisa akses rekap presensi guru & tendik via URL langsung', async ({ page, tc, evidence }) => {
    tc({ module: 'MOD-AKSES', feature: 'F-044', featureName: 'AKSES_URL_MURID_TEACHER_ATT', requirement: 'QR-003', role: 'MURID', type: 'Negative/Access Control', priority: 'Critical',
      objective: 'Memastikan murid tidak bisa akses rekap presensi guru & tendik via URL langsung', preconditions: 'Murid sudah login', testData: 'URL: /dashboard/teacher-attendances',
      steps: '1. Login sebagai murid\n2. Buka URL /dashboard/teacher-attendances',
      expected: 'Akses ditolak/redirect; data presensi guru tidak terbuka untuk murid' });
    await login(page, 'MURID');
    await page.goto('/dashboard/teacher-attendances');
    await page.waitForLoadState('networkidle').catch(() => {});
    await evidence.snap('Murid akses URL presensi guru & tendik');
    const url = page.url();
    const denied = /\/dashboard\/login/.test(url) || /\/dashboard$/.test(url) || await page.getByText(/403|Forbidden|Not Found|404/i).first().isVisible().catch(() => false);
    const pageVisible = await page.getByRole('heading', { name: /Presensi Guru & Tendik/i }).first().isVisible().catch(() => false);
    expect(denied || !pageVisible).toBeTruthy();
  });

  test('TC-019 Guru tidak bisa akses halaman scan presensi guru admin via URL langsung', async ({ page, tc, evidence }) => {
    tc({ module: 'MOD-AKSES', feature: 'F-044', featureName: 'AKSES_URL_GURU_SCAN', requirement: 'QR-003', role: 'GURU', type: 'Negative/Access Control', priority: 'High',
      objective: 'Memastikan guru tidak bisa akses halaman scan presensi guru admin via URL langsung', preconditions: 'Guru sudah login', testData: 'URL: /dashboard/scan-teacher-attendance',
      steps: '1. Login sebagai guru\n2. Buka URL /dashboard/scan-teacher-attendance',
      expected: 'Akses ditolak/redirect; halaman scan admin tidak dapat digunakan guru' });
    await login(page, 'GURU');
    await page.goto('/dashboard/scan-teacher-attendance');
    await page.waitForLoadState('networkidle').catch(() => {});
    await evidence.snap('Guru akses URL scan presensi guru');
    const url = page.url();
    const denied = /\/dashboard\/login/.test(url) || /\/dashboard$/.test(url) || await page.getByText(/403|Forbidden|Not Found|404/i).first().isVisible().catch(() => false);
    const scanVisible = await page.getByRole('heading', { name: /Scan Presensi Guru/i }).first().isVisible().catch(() => false);
    expect(denied || !scanVisible).toBeTruthy();
  });

  test('TC-020 Guru tidak bisa akses manajemen surat admin via URL langsung', async ({ page, tc, evidence }) => {
    tc({ module: 'MOD-AKSES', feature: 'F-044', featureName: 'AKSES_URL_GURU_SURAT', requirement: 'QR-003', role: 'GURU', type: 'Negative/Access Control', priority: 'High',
      objective: 'Memastikan guru tidak bisa akses manajemen surat admin via URL langsung', preconditions: 'Guru sudah login', testData: 'URL: /dashboard/absence-letters',
      steps: '1. Login sebagai guru\n2. Buka URL /dashboard/absence-letters',
      expected: 'Akses ditolak/redirect; guru tidak dapat mengelola surat admin' });
    await login(page, 'GURU');
    await page.goto('/dashboard/absence-letters');
    await page.waitForLoadState('networkidle').catch(() => {});
    await evidence.snap('Guru akses URL manajemen surat admin');
    const url = page.url();
    const denied = /\/dashboard\/login/.test(url) || /\/dashboard$/.test(url) || await page.getByText(/403|Forbidden|Not Found|404/i).first().isVisible().catch(() => false);
    const pageVisible = await page.getByRole('heading', { name: /Surat Izin & Sakit/i }).first().isVisible().catch(() => false);
    expect(denied || !pageVisible).toBeTruthy();
  });
});
