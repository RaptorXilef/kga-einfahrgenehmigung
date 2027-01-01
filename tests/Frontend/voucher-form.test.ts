import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { computeVoucherFormState } from '../../assets/ui/voucher-form.ts';

describe('voucher-form progressive disclosure logic', () => {
  it('hides and disables discount value when free is selected', () => {
    const state = computeVoucherFormState('free', 1);

    assert.equal(state.showDiscountValue, false);
    assert.equal(state.discountValueDisabled, true);
    assert.equal(state.showCustomCode, true);
    assert.equal(state.customCodeDisabled, false);
  });

  it('shows percent label and hint when percent is selected', () => {
    const state = computeVoucherFormState('percent', 1);

    assert.equal(state.showDiscountValue, true);
    assert.equal(state.discountValueDisabled, false);
    assert.match(state.discountLabel, /Prozentrabatt/);
    assert.equal(state.discountPlaceholder, 'z. B. 50');
  });

  it('shows euro fixed amount label and disables custom code for batch creation', () => {
    const state = computeVoucherFormState('fixed_cents', 10);

    assert.equal(state.showDiscountValue, true);
    assert.equal(state.discountValueDisabled, false);
    assert.match(state.discountLabel, /Festbetrag in EUR/);
    assert.equal(state.showCustomCode, false);
    assert.equal(state.customCodeDisabled, true);
  });
});
