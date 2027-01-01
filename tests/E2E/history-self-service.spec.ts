import { expect, test } from '@playwright/test';
import { attachZeroErrorGuards, loadFixture } from './helpers.ts';

test.describe('Self-service /history magic-link portal', () => {
  test('consumes magic link via token-free 303 PRG to /history/overview and revokes access on logout', async ({
    page,
  }) => {
    const guard = await attachZeroErrorGuards(page);
    const fixture = loadFixture();

    await page.goto('/history');
    await expect(page.locator('html')).toHaveAttribute('data-app-ready', 'true');
    await expect(page.locator('#history-request-heading')).toContainText('Meine Einfahrgenehmigungen');
    await expect(page.locator('form[data-history-request-form]')).toBeVisible();

    // Open single-use magic link -> MUST immediately PRG-redirect to clean token-free /history/overview.
    await page.goto(`/history/access?token=${fixture.history.selfServiceToken}`);
    await expect(page).toHaveURL(/\/history\/overview$/);
    expect(page.url()).not.toContain('token=');
    expect(page.url()).not.toContain(fixture.history.selfServiceToken);

    const permitCard = page.locator(`[data-history-permit-card="${fixture.history.permitCode}"]`);
    await expect(permitCard).toBeVisible();
    await expect(permitCard).toContainText(fixture.history.permitCode);
    await expect(page.locator(`[data-history-pdf-link="${fixture.history.permitCode}"]`)).toBeVisible();

    // Internal staff comments MUST NEVER appear in the public self-service overview.
    await expect(page.locator('body')).not.toContainText('E2E Test-Genehmigung PKW');

    // Submit POST /history/logout -> redirects back to /history and revokes session grant.
    await Promise.all([
      page.waitForURL(/\/history$/),
      page.locator('form[data-history-logout-form] button[type="submit"]').click(),
    ]);
    await expect(page.locator('#history-request-heading')).toBeVisible();

    // After logout, /history/overview redirects cleanly back to /history.
    await page.goto('/history/overview');
    await expect(page).toHaveURL(/\/history$/);

    await guard.assertZeroErrors();
  });
});
