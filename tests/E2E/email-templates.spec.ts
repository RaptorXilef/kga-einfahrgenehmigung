import { expect, test } from '@playwright/test';
import { attachZeroErrorGuards, completeTotpChallenge, loadFixture, submitPasswordLogin } from './helpers.ts';

test.describe('Phase 5B Email Templates Admin UI E2E', () => {
  test('previews draft safely, saves customization, and resets to default via app-dialog', async ({ page }) => {
    const guard = await attachZeroErrorGuards(page);
    const fixture = loadFixture();
    const account = fixture.adminAccounts.emailTemplates;

    await submitPasswordLogin(page, account.email, account.password);
    await completeTotpChallenge(page, account.totpSecret);

    // 1. Open /system/email-templates via sidebar link
    await page.locator('aside#app-sidebar a[href="/system/email-templates"]').click();
    await expect(page).toHaveURL(/\/system\/email-templates$/);
    await expect(page.locator('main')).toContainText('Zahlungserinnerung');

    // 2. Open payment_reminder editor
    await page.locator('a[href="/system/email-templates/payment_reminder/edit"]').click();
    await expect(page).toHaveURL(/\/system\/email-templates\/payment_reminder\/edit$/);

    // 3. Edit draft and run safe server-side preview (without saving)
    const customSubject = '[{{vereinsname}}] E2E Erinnerung {{code}}';
    const customBody =
      'Hallo {{name}},\n\nbitte ueberweisen Sie {{betrag}} mit Referenz {{verwendungszweck}}.\n\nVorschau-Check: E2E-Marker';

    await page.locator('#email-template-subject').fill(customSubject);
    await page.locator('#email-template-body').fill(customBody);
    await page.locator('button[name="intent"][value="preview"]').click();

    const previewSection = page.locator('[data-email-template-preview]');
    await expect(previewSection).toContainText('E2E Erinnerung ZM42AB12');
    await expect(previewSection).toContainText('Vorschau-Check: E2E-Marker');
    await expect(page.locator('main')).toContainText('Standard');

    // 4. Save customization -> status switches to Angepasst and reset button appears
    await page.locator('button[name="intent"][value="save"]').click();
    await expect(page).toHaveURL(/\/system\/email-templates\/payment_reminder\/edit$/);
    await expect(page.locator('main')).toContainText('Angepasst');

    // 5. Open reset <dialog class="app-dialog"> and confirm reset back to Standard
    const resetTrigger = page.locator('button[data-row-dialog-target="email-template-reset-dialog"]');
    await expect(resetTrigger).toBeVisible();
    await resetTrigger.click();

    const resetDialog = page.locator('dialog#email-template-reset-dialog');
    await expect(resetDialog).toBeVisible();
    await resetDialog.locator('button[type="submit"]').click();

    await expect(page).toHaveURL(/\/system\/email-templates\/payment_reminder\/edit$/);
    await expect(page.locator('main')).toContainText('Standard');
    await expect(page.locator('#email-template-subject')).toHaveValue(
      '[{{vereinsname}}] Zahlungserinnerung fuer Genehmigung {{code}}'
    );

    await guard.assertZeroErrors();
  });
});
