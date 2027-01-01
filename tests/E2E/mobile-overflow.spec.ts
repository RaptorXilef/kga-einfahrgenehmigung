import { test } from '@playwright/test';
import { assertNoHorizontalOverflow, attachZeroErrorGuards, loadFixture, loginAs } from './helpers.ts';

const PUBLIC_ROUTES: readonly string[] = ['/login'];
const AUTHENTICATED_ROUTES: readonly string[] = ['/dashboard', '/profile', '/users', '/roles'];

test.describe('Mobile 360px zero horizontal overflow guard', () => {
  test.use({ viewport: { width: 360, height: 800 } });

  test('has zero horizontal overflow across core routes at 360px', async ({ page }) => {
    const guard = await attachZeroErrorGuards(page);

    for (const route of PUBLIC_ROUTES) {
      await page.goto(route);
      await assertNoHorizontalOverflow(page, `${route} (360px)`);
    }

    if (AUTHENTICATED_ROUTES.length > 0) {
      const fixture = loadFixture();
      await loginAs(page, fixture.adminEmail, fixture.adminPassword);

      for (const route of AUTHENTICATED_ROUTES) {
        await page.goto(route);
        await assertNoHorizontalOverflow(page, `${route} (360px)`);
      }
    }

    await guard.assertZeroErrors();
  });
});
