import { expect, test } from '@playwright/test';
import { attachZeroErrorGuards, loadFixture, loginAs } from './helpers.ts';

test.describe('Admin permits management and zero-PII-in-URL Kennzeichen <-> Parzelle quick search', () => {
  test('executes bidirectional POST lookup from dashboard, opens detail dialog, and filters list without PII in URL', async ({
    page,
  }) => {
    const guard = await attachZeroErrorGuards(page);
    const fixture = loadFixture();
    const account = fixture.adminAccounts.permits;

    await loginAs(page, account.email, account.password, account.totpSecret);
    await expect(page).toHaveURL(/\/dashboard$/);

    // 1. Dashboard POST quick search: plate -> plot 42 (ZERO PII in URL!)
    await page.locator('#dashboard-lookup-query').fill('bab1234');
    await Promise.all([
      page.waitForURL(/\/permits\/lookup$/),
      page.locator('form[data-dashboard-lookup-form] button[type="submit"]').click(),
    ]);

    const plateUrl = new URL(page.url());
    expect(plateUrl.search).toBe('');
    expect(page.url().toLowerCase()).not.toContain('bab1234');
    await expect(page.locator('#lookup-results-heading')).toContainText('B-AB 1234');
    await expect(page.locator('.lookup-chip-list')).toContainText(`Parzelle ${fixture.permits.sharedPlot}`);
    await expect(page.locator('table.data-table')).toContainText(fixture.permits.activePkwCode);

    // 2. Bidirectional POST lookup: plot 0042 -> plate + Wechselndes Fahrzeug (ZERO PII in URL!)
    await page.locator('#lookup-query').fill('0042');
    await Promise.all([
      page.waitForLoadState('networkidle'),
      page.locator('form[data-permit-lookup-form] button[type="submit"]').click(),
    ]);

    const plotUrl = new URL(page.url());
    expect(plotUrl.search).toBe('');
    expect(page.url()).not.toContain('0042');
    await expect(page.locator('.lookup-chip-list')).toContainText(fixture.permits.activePkwPlate);
    await expect(page.locator('.lookup-chip-list')).toContainText('Wechselndes Fahrzeug');
    await expect(page.locator('table.data-table')).toContainText(fixture.permits.sharingCode);

    // 3. Open permit detail page & open/close native <dialog class="app-dialog"> cleanly
    await Promise.all([
      page.waitForURL(new RegExp(`/permits/${fixture.permits.activePkwId}$`)),
      page.locator(`a[href="/permits/${fixture.permits.activePkwId}"]`).first().click(),
    ]);
    await expect(page.locator('h1.page-title')).toContainText(fixture.permits.activePkwCode);

    const suspendBtn = page.locator('[data-row-dialog-target="permit-suspend-dialog"]');
    await suspendBtn.click();
    const suspendDialog = page.locator('#permit-suspend-dialog');
    await expect(suspendDialog).toBeVisible();
    await suspendDialog.locator('[data-dialog-close]').click();
    await expect(suspendDialog).not.toBeVisible();

    // 4. /permits POST session search + reset (ZERO PII in URL!)
    await page.goto('/permits');
    await page.locator('#permits-search-query').fill(fixture.permits.suspendedPlate);
    await Promise.all([
      page.waitForURL(/\/permits$/),
      page.locator('form[data-permit-list-search-form] button[type="submit"]').first().click(),
    ]);

    const searchUrl = new URL(page.url());
    expect(searchUrl.search).toBe('');
    expect(page.url()).not.toContain('BAR');
    await expect(page.locator('table.data-table')).toContainText(fixture.permits.suspendedCode);
    await expect(page.locator('table.data-table')).not.toContainText(fixture.permits.activePkwCode);

    // Reset session search via POST clear button
    await Promise.all([
      page.waitForURL(/\/permits$/),
      page.locator('form[data-permit-list-search-form] button[name="clear"]').click(),
    ]);
    await expect(page.locator('table.data-table')).toContainText(fixture.permits.activePkwCode);
    await expect(page.locator('table.data-table')).toContainText(fixture.permits.suspendedCode);

    await guard.assertZeroErrors();
  });
});
