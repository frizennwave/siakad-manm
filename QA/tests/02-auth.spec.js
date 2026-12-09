const { test, expect } = require('../lib/fixtures');
const { login, logout, expectRedirectToLogin } = require('./helpers');
const { credentials } = require('../lib/env');

test.describe('MOD-AUTH - Autentikasi', () => {
  test('TC-002 Login admin valid berhasil', async ({ page, tc, evidence }) => {
    tc({ module: 'MOD-AUTH', feature: 'F-002', featureName: 'LOGIN', requirement: 'QR-001', role: 'ADMIN', type: 'Positive/Functional', priority: 'Critical',
      objective: 'Memastikan login admin valid berhasil',
      preconditions: 'Akun admin aktif; user belum login',
      testData: 'Email: admin@...; Password: (sesuai .env)',
      steps: '1. Buka /dashboard/login\n2. Isi email & password admin valid\n3. Klik Sign in',
      expected: 'Redirect ke /dashboard; dashboard admin tampil; tidak ada error login' });
    await page.goto('/dashboard/login');
    await evidence.snap('Form login admin sebelum diisi');
    await login(page, 'ADMIN');
    await expect(page).toHaveURL(/\/dashboard/);
    await expect(page.getByRole('heading', { name: /Beranda|Dashboard/i }).first()).toBeVisible();
    await evidence.snap('Dashboard admin setelah login');
  });

  test('TC-003 Login guru valid berhasil', async ({ page, tc, evidence }) => {
    tc({ module: 'MOD-AUTH', feature: 'F-002', featureName: 'LOGIN', requirement: 'QR-001', role: 'GURU', type: 'Positive/Functional', priority: 'Critical',
      objective: 'Memastikan login guru valid berhasil',
      preconditions: 'Akun guru aktif; user belum login',
      testData: 'Email: guru.a@...; Password: (sesuai .env)',
      steps: '1. Buka /dashboard/login\n2. Isi kredensial guru valid\n3. Klik Sign in',
      expected: 'Redirect ke /dashboard; menu guru tampil (Nilai/Jadwal/Pertemuan/Presensi Siswa/Kartu QR Saya)' });
    await login(page, 'GURU');
    await expect(page).toHaveURL(/\/dashboard/);
    await expect(page.getByRole('link', { name: 'Kartu QR Saya' }).first()).toBeVisible();
    await expect(page.getByRole('link', { name: 'Presensi Siswa' }).first()).toBeVisible();
    await evidence.snap('Dashboard/menu guru setelah login');
  });

  test('TC-004 Login murid valid berhasil', async ({ page, tc, evidence }) => {
    tc({ module: 'MOD-AUTH', feature: 'F-002', featureName: 'LOGIN', requirement: 'QR-001', role: 'MURID', type: 'Positive/Functional', priority: 'Critical',
      objective: 'Memastikan login murid valid berhasil',
      preconditions: 'Akun murid aktif; user belum login',
      testData: 'Email: budi@...; Password: (sesuai .env)',
      steps: '1. Buka /dashboard/login\n2. Isi kredensial murid valid\n3. Klik Sign in',
      expected: 'Redirect ke /dashboard; menu murid tampil (Jadwal Saya/Nilai Saya/Presensi Saya/Surat Izin Saya/Kartu QR Saya)' });
    await login(page, 'MURID');
    await expect(page).toHaveURL(/\/dashboard/);
    await expect(page.getByRole('link', { name: 'Jadwal Saya' }).first()).toBeVisible();
    await expect(page.getByRole('link', { name: 'Surat Izin Saya' }).first()).toBeVisible();
    await evidence.snap('Dashboard/menu murid setelah login');
  });

  test('TC-005 Login dengan password salah ditolak', async ({ page, tc, evidence }) => {
    tc({ module: 'MOD-AUTH', feature: 'F-002', featureName: 'LOGIN', requirement: 'QR-002', role: 'PUBLIC', type: 'Negative/Functional', priority: 'High',
      objective: 'Memastikan login ditolak saat password salah',
      preconditions: 'Halaman login terbuka',
      testData: 'Email: admin@manurmuhammad.sch.id; Password: password-salah',
      steps: '1. Buka /dashboard/login\n2. Isi email valid dan password salah\n3. Klik Sign in',
      expected: 'Tetap di halaman login; pesan error/gagal login tampil; tidak masuk dashboard' });
    const { user } = credentials('ADMIN');
    await page.goto('/dashboard/login');
    await page.getByLabel('Email address*').fill(user);
    await page.getByLabel('Password*').fill('password-salah-123');
    await evidence.snap('Form login dengan password salah sebelum submit');
    await page.getByRole('button', { name: 'Sign in' }).click();
    await page.waitForLoadState('networkidle').catch(() => {});
    await expect(page).toHaveURL(/\/dashboard\/login/);
    await expect(page.getByText(/These credentials do not match our records|credentials|salah|invalid/i).first()).toBeVisible();
    await evidence.snap('Pesan error login salah tampil');
  });

  test('TC-006 Validasi field wajib login saat kosong', async ({ page, tc, evidence }) => {
    tc({ module: 'MOD-AUTH', feature: 'F-002', featureName: 'LOGIN', requirement: 'QR-002', role: 'PUBLIC', type: 'Negative/Boundary', priority: 'High',
      objective: 'Memastikan validasi field wajib login (email/password kosong)',
      preconditions: 'Halaman login terbuka',
      testData: 'Email: kosong; Password: kosong',
      steps: '1. Buka /dashboard/login\n2. Kosongkan email dan/atau password\n3. Klik Sign in',
      expected: 'Form tidak submit sukses; validasi wajib tampil (browser/native atau pesan aplikasi); tetap di login' });
    await page.goto('/dashboard/login');
    await evidence.snap('Form login kosong');
    await page.getByRole('button', { name: 'Sign in' }).click();
    await expect(page).toHaveURL(/\/dashboard\/login/);
    // browser native validation or app validation
    const emailValid = await page.locator('input[type="email"]').evaluate((el) => el.checkValidity());
    const passValid = await page.locator('input[type="password"]').evaluate((el) => el.checkValidity());
    expect(emailValid && passValid).toBeFalsy();
    await evidence.snap('Validasi field wajib login');
  });

  test('TC-007 Login ditolak untuk email tidak terdaftar/format invalid', async ({ page, tc, evidence }) => {
    tc({ module: 'MOD-AUTH', feature: 'F-002', featureName: 'LOGIN', requirement: 'QR-002', role: 'PUBLIC', type: 'Negative/Boundary', priority: 'Medium',
      objective: 'Memastikan login ditolak untuk email tidak terdaftar/format invalid',
      preconditions: 'Halaman login terbuka',
      testData: 'Email: tidak-terdaftar@example.com; Password: password',
      steps: '1. Buka /dashboard/login\n2. Isi email tidak valid/tidak terdaftar + password\n3. Klik Sign in',
      expected: 'Sistem menolak login; pesan validasi/error tampil; tidak masuk dashboard' });
    await page.goto('/dashboard/login');
    await page.getByLabel('Email address*').fill('tidak-terdaftar@example.com');
    await page.getByLabel('Password*').fill('password');
    await page.getByRole('button', { name: 'Sign in' }).click();
    await page.waitForLoadState('networkidle').catch(() => {});
    await expect(page).toHaveURL(/\/dashboard\/login/);
    const err = page.getByText(/These credentials do not match our records|credentials|salah|invalid|not found/i).first();
    await expect(err).toBeVisible();
    await evidence.snap('Error email tidak terdaftar');
  });

  test('TC-008 Remember me dapat dipilih saat login', async ({ page, tc, evidence }) => {
    tc({ module: 'MOD-AUTH', feature: 'F-002', featureName: 'LOGIN', requirement: 'QR-001', role: 'ADMIN', type: 'Positive/Functional', priority: 'Low',
      objective: 'Memastikan opsi Remember me dapat dipilih saat login',
      preconditions: 'Halaman login terbuka',
      testData: 'Email/password admin valid; Remember me: dicentang',
      steps: '1. Buka /dashboard/login\n2. Isi kredensial valid\n3. Centang Remember me\n4. Klik Sign in',
      expected: 'Login berhasil; checkbox dapat diinteraksi (persistensi sesi jangka panjang: perlu verifikasi lanjutan)' });
    const { user, pass } = credentials('ADMIN');
    await page.goto('/dashboard/login');
    await page.getByLabel('Email address*').fill(user);
    await page.getByLabel('Password*').fill(pass);
    const remember = page.getByRole('checkbox', { name: /Remember me/i }).or(page.locator('input[type="checkbox"]')).first();
    await remember.check();
    await expect(remember).toBeChecked();
    await evidence.snap('Remember me dicentang');
    await page.getByRole('button', { name: 'Sign in' }).click();
    await page.waitForURL((url) => url.pathname.startsWith('/dashboard') && !url.pathname.includes('/login'), { timeout: 15000 });
    await expect(page).toHaveURL(/\/dashboard/);
    await evidence.snap('Login berhasil dengan remember me');
  });

  test('TC-009 Logout mengakhiri sesi admin', async ({ page, tc, evidence }) => {
    tc({ module: 'MOD-AUTH', feature: 'F-003', featureName: 'LOGOUT', requirement: 'QR-004', role: 'ADMIN', type: 'Positive/Functional', priority: 'High',
      objective: 'Memastikan logout mengakhiri sesi admin',
      preconditions: 'Admin sudah login',
      testData: '-',
      steps: '1. Login sebagai admin\n2. Klik Sign out\n3. Coba akses /dashboard langsung',
      expected: 'Sesi berakhir; user diarahkan ke /dashboard/login; halaman dashboard tidak bisa diakses tanpa login ulang' });
    await login(page, 'ADMIN');
    await evidence.snap('Sebelum logout (admin login)');
    await logout(page);
    await page.waitForURL(/\/dashboard\/login|\/login/, { timeout: 10000 }).catch(() => {});
    await evidence.snap('Setelah klik Sign out');
    await page.goto('/dashboard');
    await page.waitForLoadState('networkidle').catch(() => {});
    await expect(page).toHaveURL(/\/dashboard\/login/);
    await evidence.snap('Akses dashboard setelah logout diarahkan ke login');
  });

  test('TC-010 Akses /dashboard tanpa sesi redirect ke login', async ({ page, tc, evidence }) => {
    tc({ module: 'MOD-AUTH', feature: 'F-002/F-003', featureName: 'AKSES_TANPA_SESI', requirement: 'QR-004', role: 'GURU', type: 'Negative/Access Control', priority: 'Critical',
      objective: 'Memastikan akses /dashboard tanpa sesi redirect ke login',
      preconditions: 'Browser dalam keadaan logout (session bersih)',
      testData: 'URL langsung: /dashboard',
      steps: '1. Pastikan logout/clear session\n2. Buka http://localhost/dashboard',
      expected: 'Redirect ke /dashboard/login (BR-001)' });
    await page.context().clearCookies();
    await expectRedirectToLogin(page, '/dashboard');
    await evidence.snap('Redirect ke login saat akses dashboard tanpa sesi');
  });
});
