import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { buildPricePreviewPayload, computeFieldVisibility } from '../../assets/ui/permit-apply.ts';

describe('permit-apply progressive disclosure logic', () => {
  it('hides and disables company field and requires license plate for PKW', () => {
    const state = computeFieldVisibility(false, true, false);

    assert.deepEqual(state, {
      showCompany: false,
      companyDisabled: true,
      plateRequired: true,
      showCustomEnd: false,
      customEndDisabled: true,
    });
  });

  it('shows and enables company field and makes plate optional for LKW and Sharing', () => {
    const state = computeFieldVisibility(true, false, false);

    assert.deepEqual(state, {
      showCompany: true,
      companyDisabled: false,
      plateRequired: false,
      showCustomEnd: false,
      customEndDisabled: true,
    });
  });

  it('enables custom end date field only for custom duration templates', () => {
    const state = computeFieldVisibility(false, true, true);

    assert.equal(state.showCustomEnd, true);
    assert.equal(state.customEndDisabled, false);
  });

  it('builds POST price preview payload omitting stale valid_until for fixed templates', () => {
    const fixedPayload = buildPricePreviewPayload('std_7', 'lkw', '2026-07-16', '2026-07-25', false);
    assert.deepEqual(fixedPayload, {
      template_key: 'std_7',
      vehicle_type: 'lkw',
      valid_from: '2026-07-16',
    });

    const customPayload = buildPricePreviewPayload('custom_std', 'pkw', '2026-07-16', '2026-07-25', true);
    assert.deepEqual(customPayload, {
      template_key: 'custom_std',
      vehicle_type: 'pkw',
      valid_from: '2026-07-16',
      valid_until: '2026-07-25',
    });

    const voucherPayload = buildPricePreviewPayload('std_7', 'pkw', '2026-07-16', '', false, '  kga-test-50  ');
    assert.deepEqual(voucherPayload, {
      template_key: 'std_7',
      vehicle_type: 'pkw',
      valid_from: '2026-07-16',
      voucher_code: 'kga-test-50',
    });
  });
});
