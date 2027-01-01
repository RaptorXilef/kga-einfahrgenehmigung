import { expect, test } from '@playwright/test';
import { attachZeroErrorGuards } from './helpers.ts';

test.describe('Public permit application progressive disclosure and live price preview', () => {
  test('switches pkw to lkw, reveals company field, marks plate optional, and updates live price preview', async ({
    page,
  }) => {
    const guard = await attachZeroErrorGuards(page);

    await page.goto('/');
    await expect(page.locator('html')).toHaveAttribute('data-app-ready', 'true');

    const companyField = page.locator('[data-company-field]');
    const companyInput = page.locator('[data-company-input]');
    const plateInput = page.locator('[data-license-plate-input]');
    const priceDisplay = page.locator('[data-preview-price]');

    // Initial state for PKW: company hidden & disabled, plate required, 3,00 EUR
    await expect(companyField).toBeHidden();
    await expect(companyInput).toBeDisabled();
    await expect(plateInput).toHaveAttribute('required', '');
    await expect(priceDisplay).toContainText('3,00');

    // Switch to LKW: company visible & enabled, plate optional, live POST updates price to 10,00 EUR
    const previewResponsePromise = page.waitForResponse(
      (res) => res.url().includes('/api/permit/price-preview') && res.request().method() === 'POST'
    );
    await page.locator('[data-vehicle-type-select]').selectOption('lkw');
    const previewResponse = await previewResponsePromise;
    expect(previewResponse.status()).toBe(200);

    await expect(companyField).toBeVisible();
    await expect(companyInput).toBeEnabled();
    await expect(plateInput).not.toHaveAttribute('required', '');
    await expect(priceDisplay).toContainText('10,00');

    // Apply seeded 50% voucher KGA-TEST-50 -> LKW 10,00 EUR drops to 5,00 EUR with discount row visible
    await page.locator('[data-voucher-code-input]').fill('KGA-TEST-50');
    const voucherPreviewPromise = page.waitForResponse(
      (res) => res.url().includes('/api/permit/price-preview') && res.request().method() === 'POST'
    );
    await page.locator('[data-voucher-apply-btn]').click();
    const voucherPreviewResponse = await voucherPreviewPromise;
    expect(voucherPreviewResponse.status()).toBe(200);

    await expect(priceDisplay).toContainText('5,00');
    await expect(page.locator('[data-preview-discount-wrap]')).toBeVisible();
    await expect(page.locator('[data-preview-discount]')).toContainText('-5,00');
    await expect(page.locator('[data-voucher-feedback]')).toContainText('50 % Rabatt');

    await guard.assertZeroErrors();
  });
});
