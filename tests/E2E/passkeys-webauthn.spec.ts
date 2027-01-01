import { expect, test } from '@playwright/test';
import { attachZeroErrorGuards, loadFixture, loginAs, runAxeAudit } from './helpers.ts';

// Chromium WebAuthn requires a valid domain string (localhost) rather than an IPv4 literal (127.0.0.1).
test.use({ baseURL: 'http://localhost:8089' });

test.describe('Phase 1B-2: WebAuthn Passkeys (Real Chromium Virtual Authenticator)', () => {
  test('registers passkey, logs in passwordless without 2FA prompt, completes passkey Step-Up, and deletes passkey', async ({
    context,
    page,
  }) => {
    const guard = await attachZeroErrorGuards(page);
    const fixture = loadFixture();
    const passkeyAdmin = fixture.adminAccounts.passkey;

    const cdp = await context.newCDPSession(page);
    await cdp.send('WebAuthn.enable');
    const { authenticatorId } = await cdp.send('WebAuthn.addVirtualAuthenticator', {
      options: {
        protocol: 'ctap2',
        transport: 'internal',
        hasResidentKey: true,
        hasUserVerification: true,
        isUserVerified: true,
        automaticPresenceSimulation: true,
      },
    });

    try {
      // 1. Login as seeded admin (completing TOTP 2FA) -> Step-Up -> register Passkey "Arbeits-Laptop"
      await loginAs(page, passkeyAdmin.email, passkeyAdmin.password, passkeyAdmin.totpSecret);
      await expect(page).toHaveURL(/\/dashboard$/);

      await page.goto('/account/step-up?return_to=%2Faccount%2Fsecurity');
      await page.locator('#step-up-password').fill(passkeyAdmin.password);
      await Promise.all([
        page.waitForURL(/\/account\/security$/),
        page.locator('form[action="/account/step-up"] button[type="submit"]').click(),
      ]);
      await expect(page.locator('html')).toHaveAttribute('data-app-ready', 'true');

      const registerForm = page.locator('#passkey-register-form');
      await expect(registerForm).toBeVisible();
      await page.locator('#passkey-label').fill('Arbeits-Laptop');

      const [verifyResponse] = await Promise.all([
        page.waitForResponse(
          (response) =>
            response.url().includes('/account/security/passkeys/register/verify') &&
            response.request().method() === 'POST'
        ),
        registerForm.locator('[data-passkey-submit]').click(),
      ]);
      expect(verifyResponse.status()).toBe(200);

      const passkeysTable = page.locator('table[aria-label="Registrierte Passkeys"]');
      await expect(passkeysTable).toBeVisible();
      await expect(passkeysTable.getByText('Arbeits-Laptop')).toBeVisible();

      await runAxeAudit(page, 'account-security-with-passkey');

      // 2. Logout -> click "Mit Passkey anmelden" on /login -> direct landing on /dashboard (no /login/2fa!)
      await Promise.all([
        page.waitForURL(/\/login$/),
        page.locator('.topbar-logout-form button[type="submit"]').click(),
      ]);
      await expect(page.locator('html')).toHaveAttribute('data-app-ready', 'true');

      const passkeyLoginButton = page.locator('[data-passkey-auth="login"] [data-passkey-trigger]');
      await expect(passkeyLoginButton).toBeVisible();

      await Promise.all([page.waitForURL(/\/dashboard$/), passkeyLoginButton.click()]);
      await expect(page.locator('html')).toHaveAttribute('data-app-ready', 'true');

      // 3. Verify Passkey Step-Up on /account/step-up works end-to-end
      await page.goto('/account/step-up?return_to=%2Faccount%2Fsecurity');
      await expect(page.locator('html')).toHaveAttribute('data-app-ready', 'true');

      const passkeyStepUpButton = page.locator('[data-passkey-auth="step_up"] [data-passkey-trigger]');
      await expect(passkeyStepUpButton).toBeVisible();

      await Promise.all([page.waitForURL(/\/account\/security$/), passkeyStepUpButton.click()]);
      await expect(page.locator('html')).toHaveAttribute('data-app-ready', 'true');
      await expect(page.getByText('Identitaet per Passkey bestaetigt.')).toBeVisible();

      // 4. Delete the Passkey via <dialog class="app-dialog"> (allowed because TOTP is still active)
      const deleteButton = passkeysTable.getByRole('button', { name: 'Entfernen' }).first();
      await deleteButton.click();

      const deleteDialog = page.locator('#passkey-delete-dialog');
      await expect(deleteDialog).toBeVisible();
      await expect(deleteDialog).toContainText('Arbeits-Laptop');

      await Promise.all([
        page.waitForURL(/\/account\/security$/),
        deleteDialog.getByRole('button', { name: 'Passkey entfernen' }).click(),
      ]);
      await expect(page.locator('html')).toHaveAttribute('data-app-ready', 'true');
      await expect(page.getByText('Passkey "Arbeits-Laptop" wurde entfernt.')).toBeVisible();
      await expect(page.getByText('Es sind noch keine Passkeys fuer Ihr Konto hinterlegt.')).toBeVisible();

      await guard.assertZeroErrors();
    } finally {
      await cdp.send('WebAuthn.removeVirtualAuthenticator', { authenticatorId });
    }
  });
});
