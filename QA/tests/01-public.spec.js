const { test, expect } = require('../lib/fixtures');

test.describe('MOD-PUB - Publik', () => {
  test('TC-001 Pengunjung membuka landing dan melihat CTA Masuk SIAKAD', async ({ page, tc, evidence }) => {
    tc({
      module: 'MOD-PUB', feature: 'F-001', featureName: 'LANDING',
      requirement: 'QR-017', role: 'PUBLIC', type: 'Positive/Smoke', priority: 'Low',
      objective: 'Memastikan landing page memuat konten profil dan CTA Masuk SIAKAD',
      preconditions: 'Aplikasi berjalan di http://localhost',
      testData: 'URL: /',
      steps: '1. Buka /\n2. Amati hero/section utama\n3. Cek CTA Masuk SIAKAD',
      expected: 'Halaman landing tampil (judul MA Nur Muhammad), section profil/kontak terlihat, CTA "Masuk SIAKAD" mengarah ke /dashboard atau halaman login',
    });

    await page.goto('/');
    await page.waitForLoadState('networkidle').catch(() => {});
    await evidence.snap('Landing page terbuka');

    await expect(page.getByRole('heading', { name: /Madrasah Aliyah Nur Muhammad/i }).first()).toBeVisible();
    await expect(page.getByText(/Mendidik generasi/i).first()).toBeVisible();
    const cta = page.getByRole('link', { name: /Masuk SIAKAD/i }).first();
    await expect(cta).toBeVisible();
    const href = await cta.getAttribute('href');
    expect(href).toMatch(/\/dashboard/);
    await evidence.snap('CTA Masuk SIAKAD terlihat');
  });
});
