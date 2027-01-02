import { expect, test } from '@playwright/test';
import { attachZeroErrorGuards, completeTotpChallenge, loadFixture, submitPasswordLogin } from './helpers.ts';

test.describe('Phase 5A Finance & Revenue Analytics E2E', () => {
  test('renders strict-CSP monthly/yearly SVG charts, preserves year-rollover buckets and opens mark-paid dialog', async ({
    page,
  }) => {
    const guard = await attachZeroErrorGuards(page);
    const fixture = loadFixture();
    const account = fixture.adminAccounts.finance;

    await submitPasswordLogin(page, account.email, account.password);
    await completeTotpChallenge(page, account.totpSecret);

    // 1. Navigate to /finance via sidebar link
    await page.locator('aside#app-sidebar a[href="/finance"]').click();
    await expect(page).toHaveURL(/\/finance/);

    // 2. Assert both strict-CSP SVG charts & companion tables are rendered
    const monthlySvg = page.locator('svg.revenue-chart-svg[data-chart="monthly"]');
    const yearlySvg = page.locator('svg.revenue-chart-svg[data-chart="yearly"]');
    await expect(monthlySvg).toBeVisible();
    await expect(yearlySvg).toBeVisible();
    await expect(monthlySvg.locator('rect.revenue-chart-bar')).toHaveCount(12);
    await expect(page.locator('table[data-finance-table="monthly"] tbody tr')).toHaveCount(12);

    // 3. Switch to 2026 paid view: 2026-12-31 22:30 UTC (E2EFIN26, 10,00 EUR) MUST be in 2026-12 and E2EFIN27 MUST NOT appear!
    await page.selectOption('#finance-filter-year', '2026');
    await page.selectOption('#finance-filter-status', 'paid');
    await page.locator('form[method="get"][action="/finance"] button[type="submit"]').click();
    await expect(page).toHaveURL(/year=2026/);
    await expect(page.locator('tr[data-month-key="2026-12"] td[data-label="Umsatz"]')).toHaveText('10,00 EUR');
    await expect(page.locator('main')).toContainText(fixture.finance.rollover2026Code);
    await expect(page.locator('main')).not.toContainText(fixture.finance.rollover2027Code);

    // 4. Switch to 2027 paid view: 2026-12-31 23:15 UTC (E2EFIN27, 50,00 EUR) MUST be in 2027-01 and E2EFIN26 MUST NOT appear!
    await page.selectOption('#finance-filter-year', '2027');
    await page.selectOption('#finance-filter-status', 'paid');
    await page.locator('form[method="get"][action="/finance"] button[type="submit"]').click();
    await expect(page).toHaveURL(/year=2027/);
    await expect(page.locator('tr[data-month-key="2027-01"] td[data-label="Umsatz"]')).not.toHaveText('0,00 EUR');
    await expect(page.locator('main')).toContainText(fixture.finance.rollover2027Code);
    await expect(page.locator('main')).not.toContainText(fixture.finance.rollover2026Code);

    // 5. Switch back to unpaid list and open Mark-Paid <dialog class="app-dialog"> for the seeded overdue unpaid permit
    await page.selectOption('#finance-filter-status', 'unpaid');
    await page.locator('form[method="get"][action="/finance"] button[type="submit"]').click();
    await expect(page).toHaveURL(/status=unpaid/);
    const markPaidTrigger = page.locator(
      `button[data-row-action="/finance/permits/${fixture.finance.overduePermitId}/mark-paid"]`
    );
    await expect(markPaidTrigger).toBeVisible();
    await markPaidTrigger.click();

    const dialog = page.locator('dialog#finance-mark-paid-dialog');
    await expect(dialog).toBeVisible();
    await expect(dialog.locator('[data-dialog-text="code"]')).toHaveText(fixture.finance.overduePermitCode);
    await dialog.locator('button[data-dialog-close]').click();
    await expect(dialog).not.toBeVisible();

    await guard.assertZeroErrors();
  });
});
