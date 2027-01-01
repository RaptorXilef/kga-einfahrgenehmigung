export interface VoucherFormFieldState {
  showDiscountValue: boolean;
  discountValueDisabled: boolean;
  discountLabel: string;
  discountPlaceholder: string;
  discountHint: string;
  showCustomCode: boolean;
  customCodeDisabled: boolean;
}

export function computeVoucherFormState(discountType: string, batchCount: number): VoucherFormFieldState {
  const isFree = discountType === 'free';
  const isPercent = discountType === 'percent';
  const isBatch = batchCount > 1;

  return {
    showDiscountValue: !isFree,
    discountValueDisabled: isFree,
    discountLabel: isPercent ? 'Prozentrabatt (1-100 %)' : 'Festbetrag in EUR (z. B. 5,00)',
    discountPlaceholder: isPercent ? 'z. B. 50' : 'z. B. 5,00',
    discountHint: isPercent
      ? 'Ganze Zahl von 1 bis 100 Prozent.'
      : 'Wird von der regulaeren Gebuehr abgezogen (Minimum 0,00 EUR).',
    showCustomCode: !isBatch,
    customCodeDisabled: isBatch,
  };
}

export function initVoucherForm(root: ParentNode = document): void {
  const form = root.querySelector<HTMLFormElement>('form[data-voucher-form]');
  if (!form) {
    return;
  }

  const discountTypeSelect = form.querySelector<HTMLSelectElement>('[data-voucher-discount-type]');
  const discountValueField = form.querySelector<HTMLElement>('[data-voucher-discount-value-field]');
  const discountValueInput = form.querySelector<HTMLInputElement>('[data-voucher-discount-value-input]');
  const discountValueLabel = form.querySelector<HTMLElement>('[data-voucher-discount-value-label]');
  const discountValueHint = form.querySelector<HTMLElement>('[data-voucher-discount-value-hint]');
  const batchCountInput = form.querySelector<HTMLInputElement>('[data-voucher-batch-count-input]');
  const customCodeField = form.querySelector<HTMLElement>('[data-voucher-custom-code-field]');
  const customCodeInput = form.querySelector<HTMLInputElement>('[data-voucher-custom-code-input]');

  if (!discountTypeSelect && !batchCountInput) {
    return;
  }

  const sync = (): void => {
    const discountType = discountTypeSelect?.value ?? 'free';
    const parsedBatch = Number.parseInt(batchCountInput?.value ?? '1', 10);
    const batchCount = Number.isFinite(parsedBatch) && parsedBatch > 0 ? parsedBatch : 1;
    const state = computeVoucherFormState(discountType, batchCount);

    if (discountValueField) {
      discountValueField.hidden = !state.showDiscountValue;
    }
    if (discountValueInput) {
      discountValueInput.disabled = state.discountValueDisabled;
      discountValueInput.required = state.showDiscountValue;
      discountValueInput.placeholder = state.discountPlaceholder;
    }
    if (discountValueLabel) {
      discountValueLabel.textContent = state.discountLabel;
    }
    if (discountValueHint) {
      discountValueHint.textContent = state.discountHint;
    }
    if (customCodeField) {
      customCodeField.hidden = !state.showCustomCode;
    }
    if (customCodeInput) {
      customCodeInput.disabled = state.customCodeDisabled;
      if (state.customCodeDisabled) {
        customCodeInput.value = '';
      }
    }
  };

  sync();
  discountTypeSelect?.addEventListener('change', sync);
  batchCountInput?.addEventListener('input', sync);
  batchCountInput?.addEventListener('change', sync);
}
