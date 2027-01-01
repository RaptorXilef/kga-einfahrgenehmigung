import { expect, test } from '@playwright/test';
import { attachZeroErrorGuards, loadFixture, loginAs } from './helpers.ts';

test.describe('Phase 1B-1: Real TOTP 2FA, Account Security & Sliding Idle-Timeout', () => {
  test('completes real TOTP 2FA login, inspects /account/security, and extends session via idle warning dialog', async ({
    page,
  }) => {
    const guard = await attachZeroErrorGuards(page);
    const fixture = loadFixture();

    await loginAs(page, fixture.adminEmail, fixture.adminPassword, fixture.adminTotpSecret);
    await expect(page).toHaveURL(/\/dashboard$/);

    // Inspect /account/security and verify active 2FA status.
    await page.goto('/account/security');
    await expect(page.getByRole('heading', { name: 'Sicherheit & Zwei-Faktor-Anmeldung' })).toBeVisible();
    await expect(page.locator('.security-status-list .badge-success').first()).toBeVisible();

    // Install deterministic Playwright clock before loading /dashboard so timers use virtual time.
    await page.clock.install();
    await page.goto('/dashboard');
    await expect(page.locator('html')).toHaveAttribute('data-app-ready', 'true');

    const idleDialog = page.locator('#session-idle-dialog');
    const serverNowMs = Number(await idleDialog.getAttribute('data-idle-server-now-ms'));
    const expiresAtMs = Number(await idleDialog.getAttribute('data-idle-expires-at-ms'));
    const warnSeconds = Number(await idleDialog.getAttribute('data-idle-warn-seconds'));

    expect(Number.isFinite(serverNowMs)).toBe(true);
    expect(Number.isFinite(expiresAtMs)).toBe(true);
    expect(expiresAtMs).toBeGreaterThan(serverNowMs);
    expect(warnSeconds).toBeGreaterThan(0);

    // Compute warning trigger strictly relative to DOM server timestamps (no magic hardcoded seconds).
    const remainingMs = expiresAtMs - serverNowMs;
    const warnDelayMs = Math.max(0, remainingMs - warnSeconds * 1000);
    await page.clock.fastForward(warnDelayMs + 1000);

    await expect(idleDialog).toBeVisible();
    await expect(idleDialog.locator('[data-session-idle-countdown]')).not.toHaveText('');

    // Extend session via real POST /api/session/keepalive and verify dialog closes cleanly.
    const [keepaliveResponse] = await Promise.all([
      page.waitForResponse(
        (response) => response.url().includes('/api/session/keepalive') && response.request().method() === 'POST'
      ),
      idleDialog.locator('[data-session-keepalive-btn]').click(),
    ]);
    expect(keepaliveResponse.status()).toBe(200);
    await expect(idleDialog).not.toBeVisible();

    await guard.assertZeroErrors();
  });

  test('syncs logout across browser tabs via BroadcastChannel', async ({ context, page }) => {
    const guard1 = await attachZeroErrorGuards(page);
    const fixture = loadFixture();

    await loginAs(page, fixture.userEmail, fixture.userPassword);
    await expect(page).toHaveURL(/\/dashboard$/);

    const secondTab = await context.newPage();
    const guard2 = await attachZeroErrorGuards(secondTab);
    await secondTab.goto('/dashboard');
    await expect(secondTab.locator('html')).toHaveAttribute('data-app-ready', 'true');

    // Trigger logout in tab 1 -> tab 2 must redirect to /login automatically via BroadcastChannel.
    await Promise.all([
      page.waitForURL(/\/login$/),
      secondTab.waitForURL(/\/login$/),
      page.locator('.topbar-logout-form button[type="submit"]').click(),
    ]);

    await guard1.assertZeroErrors();
    await guard2.assertZeroErrors();
    await secondTab.close();
  });
});
