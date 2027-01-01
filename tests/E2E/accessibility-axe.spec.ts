import { expect, test } from '@playwright/test';
import {
  attachZeroErrorGuards,
  loadFixture,
  loginAs,
  runAxeAudit,
  setThemeCookie,
  type ThemePreference,
} from './helpers.ts';

const AUDIT_THEMES: readonly ThemePreference[] = ['light', 'dark'];

const PUBLIC_ROUTES: readonly string[] = ['/login'];
const AUTHENTICATED_ROUTES: readonly string[] = ['/dashboard', '/profile', '/users', '/roles'];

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

      if (AUTHENTICATED_ROUTES.length > 0) {
        const fixture = loadFixture();
        await loginAs(page, fixture.adminEmail, fixture.adminPassword);

        for (const route of AUTHENTICATED_ROUTES) {
          await page.goto(route);
          await expect(page.locator('html')).toHaveAttribute('data-theme', theme);
          await runAxeAudit(page, `${route} [${theme}]`);
        }
      }

      await guard.assertZeroErrors();
    });
  }
});
