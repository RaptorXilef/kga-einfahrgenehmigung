import { expect, test } from '@playwright/test';
import {
  attachZeroErrorGuards,
  completeTotpChallenge,
  loadFixture,
  runAxeAudit,
  setThemeCookie,
  submitPasswordLogin,
  type ThemePreference,
} from './helpers.ts';

const AUDIT_THEMES: readonly ThemePreference[] = ['light', 'dark'];

const PUBLIC_ROUTES: readonly string[] = ['/', '/check', '/history', '/login'];
const AUTHENTICATED_ROUTES: readonly string[] = [
  '/dashboard',
  '/profile',
  '/users',
  '/roles',
  '/account/security',
  '/account/step-up',
  '/system/audit-log',
  '/system/email-templates',
  '/system/email-templates/payment_reminder/edit',
  '/permits',
  '/permits/lookup',
  '/permits/create',
  '/vouchers',
  '/vouchers/create',
  '/finance',
];

test.describe('WCAG 2.1 AA accessibility audit in Light and Dark Mode', () => {
  for (const theme of AUDIT_THEMES) {
    test(`passes WCAG 2.1 AA with zero violations in ${theme} mode across core views`, async ({ page, context }) => {
      test.setTimeout(90_000);

      const guard = await attachZeroErrorGuards(page);
      await setThemeCookie(context, theme);

      for (const route of PUBLIC_ROUTES) {
        await page.goto(route);
        await expect(page.locator('html')).toHaveAttribute('data-theme', theme);
        await runAxeAudit(page, `${route} [${theme}]`);
      }

      const fixture = loadFixture();
      const historyToken = theme === 'dark' ? fixture.history.axeDarkToken : fixture.history.axeLightToken;
      await page.goto(`/history/access?token=${historyToken}`);
      await expect(page).toHaveURL(/\/history\/overview$/);
      await expect(page.locator('html')).toHaveAttribute('data-theme', theme);
      await runAxeAudit(page, `/history/overview [${theme}]`);

      const account = theme === 'dark' ? fixture.adminAccounts.dark : fixture.adminAccounts.light;
      await submitPasswordLogin(page, account.email, account.password);

      // Audit /login/2fa in pending-MFA state before completing TOTP.
      await expect(page).toHaveURL(/\/login\/2fa$/);
      await expect(page.locator('html')).toHaveAttribute('data-theme', theme);
      await runAxeAudit(page, `/login/2fa [${theme}]`);

      await completeTotpChallenge(page, account.totpSecret);

      for (const route of AUTHENTICATED_ROUTES) {
        await page.goto(route);
        await expect(page.locator('html')).toHaveAttribute('data-theme', theme);
        await runAxeAudit(page, `${route} [${theme}]`);
      }

      await guard.assertZeroErrors();
    });
  }
});
