import { expect, test } from '@playwright/test';
import {
  assertNoHorizontalOverflow,
  attachZeroErrorGuards,
  completeTotpChallenge,
  loadFixture,
  submitPasswordLogin,
} from './helpers.ts';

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

test.describe('Mobile 360px zero horizontal overflow guard', () => {
  test.use({ viewport: { width: 360, height: 800 } });

  test('has zero horizontal overflow across core routes at 360px', async ({ page }) => {
    const guard = await attachZeroErrorGuards(page);

    for (const route of PUBLIC_ROUTES) {
      await page.goto(route);
      await assertNoHorizontalOverflow(page, `${route} (360px)`);
    }

    const fixture = loadFixture();
    await page.goto(`/history/access?token=${fixture.history.mobileToken}`);
    await expect(page).toHaveURL(/\/history\/overview$/);
    await assertNoHorizontalOverflow(page, '/history/overview (360px)');

    const account = fixture.adminAccounts.mobile;
    await submitPasswordLogin(page, account.email, account.password);

    await expect(page).toHaveURL(/\/login\/2fa$/);
    await assertNoHorizontalOverflow(page, '/login/2fa (360px)');

    await completeTotpChallenge(page, account.totpSecret);

    for (const route of AUTHENTICATED_ROUTES) {
      await page.goto(route);
      await assertNoHorizontalOverflow(page, `${route} (360px)`);
    }

    await guard.assertZeroErrors();
  });
});
