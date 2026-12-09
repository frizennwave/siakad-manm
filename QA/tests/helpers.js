const { expect } = require('../lib/fixtures');
const { credentials } = require('../lib/env');

const ROLE_ROUTE = {
  ADMIN: '/dashboard',
  GURU: '/dashboard',
  MURID: '/dashboard',
};

async function login(page, role) {
  const { user, pass } = credentials(role);
  await page.goto('/dashboard/login');
  await page.getByLabel('Email address*').fill(user);
  await page.getByLabel('Password*').fill(pass);
  await page.getByRole('button', { name: 'Sign in' }).click();
  await page.waitForURL((url) => url.pathname.startsWith('/dashboard') && !url.pathname.includes('/login'), { timeout: 15000 });
  await page.waitForLoadState('networkidle').catch(() => {});
}

async function logout(page) {
  // Filament user menu / sign out button
  const signOut = page.getByRole('button', { name: /sign out/i }).or(page.getByRole('link', { name: /sign out/i }));
  if (await signOut.count()) {
    await signOut.first().click();
  } else {
    // open user menu avatar button then sign out
    const menu = page.locator('[data-fi-dropdown-trigger], button.fi-user-menu-trigger').first();
    if (await menu.count()) {
      await menu.click();
      await page.getByRole('button', { name: /sign out/i }).or(page.getByRole('link', { name: /sign out/i })).first().click();
    } else {
      await page.getByRole('button', { name: /sign out|logout|keluar/i }).first().click();
    }
  }
  await page.waitForLoadState('networkidle').catch(() => {});
}

async function expectRedirectToLogin(page, targetUrl) {
  await page.goto(targetUrl);
  await page.waitForLoadState('networkidle').catch(() => {});
  await expect(page).toHaveURL(/\/dashboard\/login/);
}

module.exports = { login, logout, expectRedirectToLogin, ROLE_ROUTE };
