import { parseJsonResponse } from './json-response.ts';

export interface FieldVisibilityState {
  showCompany: boolean;
  companyDisabled: boolean;
  plateRequired: boolean;
  showCustomEnd: boolean;
  customEndDisabled: boolean;
}

export interface PricePreviewRequestPayload {
  template_key: string;
  vehicle_type: string;
  valid_from: string;
  valid_until?: string;
  voucher_code?: string;
}

interface PricePreviewResponse {
  templateKey: string;
  templateLabel: string;
  isCustomDuration: boolean;
  vehicleType: string;
  vehicleTypeLabel: string;
  showsCompany: boolean;
  requiresLicensePlate: boolean;
  basePriceCents?: number;
  basePriceFormatted?: string;
  discountCents?: number;
  discountFormatted?: string;
  finalPriceCents?: number;
  finalPriceFormatted?: string;
  priceCents: number;
  priceFormatted: string;
  voucherCode?: string | null;
  voucherValid?: boolean | null;
  voucherLabel?: string | null;
  voucherMessage?: string | null;
  validFrom: string;
  validUntil: string;
  validFromFormatted: string;
  validUntilFormatted: string;
  openingHoursSummary: string[];
  holidays: string[];
  error?: string;
}

export function computeFieldVisibility(
  vehicleShowsCompany: boolean,
  vehicleRequiresPlate: boolean,
  templateIsCustomDuration: boolean
): FieldVisibilityState {
  return {
    showCompany: vehicleShowsCompany,
    companyDisabled: !vehicleShowsCompany,
    plateRequired: vehicleRequiresPlate,
    showCustomEnd: templateIsCustomDuration,
    customEndDisabled: !templateIsCustomDuration,
  };
}

export function buildPricePreviewPayload(
  templateKey: string,
  vehicleType: string,
  validFrom: string,
  validUntil: string,
  includeCustomEnd: boolean,
  voucherCode = ''
): PricePreviewRequestPayload {
  const payload: PricePreviewRequestPayload = {
    template_key: templateKey,
    vehicle_type: vehicleType,
    valid_from: validFrom,
  };

  if (includeCustomEnd && validUntil.trim() !== '') {
    payload.valid_until = validUntil.trim();
  }

  const trimmedVoucher = voucherCode.trim();
  if (trimmedVoucher !== '') {
    payload.voucher_code = trimmedVoucher;
  }

  return payload;
}

function replaceListItems(listEl: HTMLElement | null, items: readonly string[]): void {
  if (!listEl) {
    return;
  }

  while (listEl.firstChild) {
    listEl.removeChild(listEl.firstChild);
  }

  for (const text of items) {
    const li = document.createElement('li');
    li.textContent = text;
    listEl.appendChild(li);
  }
}

export function initPermitApplyForm(root: ParentNode = document): void {
  const form = root.querySelector<HTMLFormElement>('form[data-permit-apply-form]');
  if (!form) {
    return;
  }

  const templateSelect = form.querySelector<HTMLSelectElement>('[data-template-select]');
  const vehicleSelect = form.querySelector<HTMLSelectElement>('[data-vehicle-type-select]');
  const validFromInput = form.querySelector<HTMLInputElement>('[data-valid-from-input]');
  const customEndField = form.querySelector<HTMLElement>('[data-custom-end-field]');
  const validUntilInput = form.querySelector<HTMLInputElement>('[data-valid-until-input]');
  const companyField = form.querySelector<HTMLElement>('[data-company-field]');
  const companyInput = form.querySelector<HTMLInputElement>('[data-company-input]');
  const plateInput = form.querySelector<HTMLInputElement>('[data-license-plate-input]');
  const plateReqLabel = form.querySelector<HTMLElement>('[data-plate-requirement-label]');
  const plateHint = form.querySelector<HTMLElement>('[data-plate-hint]');
  const voucherInput = form.querySelector<HTMLInputElement>('[data-voucher-code-input]');
  const voucherApplyBtn = form.querySelector<HTMLButtonElement>('[data-voucher-apply-btn]');
  const voucherFeedback = form.querySelector<HTMLElement>('[data-voucher-feedback]');

  const previewCard = root.querySelector<HTMLElement>('[data-permit-preview-card]');
  const previewPrice = previewCard?.querySelector<HTMLElement>('[data-preview-price]') ?? null;
  const previewTemplate = previewCard?.querySelector<HTMLElement>('[data-preview-template]') ?? null;
  const previewVehicle = previewCard?.querySelector<HTMLElement>('[data-preview-vehicle]') ?? null;
  const previewPeriod = previewCard?.querySelector<HTMLElement>('[data-preview-period]') ?? null;
  const previewDiscountWrap = previewCard?.querySelector<HTMLElement>('[data-preview-discount-wrap]') ?? null;
  const previewDiscountRow = previewCard?.querySelector<HTMLElement>('[data-preview-discount-row]') ?? null;
  const previewBasePrice = previewCard?.querySelector<HTMLElement>('[data-preview-base-price]') ?? null;
  const previewDiscount = previewCard?.querySelector<HTMLElement>('[data-preview-discount]') ?? null;
  const previewVoucherLabel = previewCard?.querySelector<HTMLElement>('[data-preview-voucher-label]') ?? null;
  const previewHoursList = previewCard?.querySelector<HTMLElement>('[data-preview-hours-list]') ?? null;
  const previewHolidaysWrap = previewCard?.querySelector<HTMLElement>('[data-preview-holidays-wrap]') ?? null;
  const previewHolidaysList = previewCard?.querySelector<HTMLElement>('[data-preview-holidays-list]') ?? null;
  const previewFeedback = previewCard?.querySelector<HTMLElement>('[data-preview-feedback]') ?? null;

  const previewUrl = form.dataset.pricePreviewUrl ?? '';
  const apiCsrf = form.dataset.apiCsrf ?? '';

  let activeController: AbortController | null = null;
  let voucherDebounceTimer: number | null = null;

  const readCurrentVisibility = (): FieldVisibilityState => {
    const selectedVehicleOption = vehicleSelect?.selectedOptions[0];
    const selectedTemplateOption = templateSelect?.selectedOptions[0];

    const showsCompany = selectedVehicleOption?.dataset.showsCompany === 'true';
    const requiresPlate = selectedVehicleOption?.dataset.requiresPlate !== 'false';
    const isCustomDuration = selectedTemplateOption?.dataset.isCustom === 'true';

    return computeFieldVisibility(showsCompany, requiresPlate, isCustomDuration);
  };

  const syncFieldVisibility = (): FieldVisibilityState => {
    const visibility = readCurrentVisibility();

    if (companyField) {
      companyField.hidden = !visibility.showCompany;
    }
    if (companyInput) {
      companyInput.disabled = visibility.companyDisabled;
    }

    if (customEndField) {
      customEndField.hidden = !visibility.showCustomEnd;
    }
    if (validUntilInput) {
      validUntilInput.disabled = visibility.customEndDisabled;
      validUntilInput.required = visibility.showCustomEnd;
    }

    if (plateInput) {
      plateInput.required = visibility.plateRequired;
    }
    if (plateReqLabel) {
      plateReqLabel.textContent = visibility.plateRequired ? '(Pflichtfeld)' : '(Optional)';
    }
    if (plateHint) {
      plateHint.textContent = visibility.plateRequired
        ? 'Fuer Privat-PKW erforderlich.'
        : 'Optional fuer Lieferanten, Firmenfahrzeuge oder Car-Sharing.';
    }

    return visibility;
  };

  const updateVoucherPreviewUi = (data: PricePreviewResponse): void => {
    const discountCents = typeof data.discountCents === 'number' ? data.discountCents : 0;
    const hasDiscount = data.voucherValid === true && discountCents > 0;

    if (previewDiscountWrap) {
      previewDiscountWrap.hidden = !hasDiscount;
    }
    if (previewDiscountRow) {
      previewDiscountRow.hidden = !hasDiscount;
    }
    if (previewBasePrice && typeof data.basePriceFormatted === 'string') {
      previewBasePrice.textContent = data.basePriceFormatted;
    }
    if (previewDiscount && typeof data.discountFormatted === 'string') {
      previewDiscount.textContent = `-${data.discountFormatted}`;
    }
    if (previewVoucherLabel) {
      previewVoucherLabel.textContent =
        typeof data.voucherLabel === 'string' && data.voucherLabel !== '' ? data.voucherLabel : 'Gutscheinrabatt';
    }

    if (voucherFeedback) {
      if (typeof data.voucherMessage === 'string' && data.voucherMessage !== '') {
        voucherFeedback.textContent =
          data.voucherValid === true ? `Gutschein angewendet: ${data.voucherMessage}` : data.voucherMessage;
        voucherFeedback.hidden = false;
      } else {
        voucherFeedback.textContent = '';
        voucherFeedback.hidden = true;
      }
    }
  };

  const refreshPreview = async (): Promise<void> => {
    const visibility = syncFieldVisibility();
    if (previewUrl === '' || !templateSelect || !vehicleSelect || !validFromInput) {
      return;
    }

    if (activeController) {
      activeController.abort();
    }
    activeController = new AbortController();

    const payload = buildPricePreviewPayload(
      templateSelect.value,
      vehicleSelect.value,
      validFromInput.value,
      validUntilInput?.value ?? '',
      visibility.showCustomEnd,
      voucherInput?.value ?? ''
    );

    try {
      const response = await fetch(previewUrl, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          Accept: 'application/json',
          'X-CSRF-Token': apiCsrf,
        },
        credentials: 'same-origin',
        body: JSON.stringify(payload),
        signal: activeController.signal,
      });

      const data = await parseJsonResponse<PricePreviewResponse>(response);
      const displayPrice =
        typeof data.finalPriceFormatted === 'string' ? data.finalPriceFormatted : data.priceFormatted;
      if (!response.ok || typeof displayPrice !== 'string') {
        if (previewFeedback) {
          previewFeedback.textContent = data.error ?? 'Vorschau konnte nicht aktualisiert werden.';
          previewFeedback.hidden = false;
        }
        return;
      }

      if (previewFeedback) {
        previewFeedback.textContent = '';
        previewFeedback.hidden = true;
      }
      if (previewPrice) {
        previewPrice.textContent = displayPrice;
      }
      if (previewTemplate) {
        previewTemplate.textContent = data.templateLabel;
      }
      if (previewVehicle) {
        previewVehicle.textContent = data.vehicleTypeLabel;
      }
      if (previewPeriod) {
        previewPeriod.textContent = `${data.validFromFormatted} - ${data.validUntilFormatted}`;
      }
      updateVoucherPreviewUi(data);
      replaceListItems(previewHoursList, data.openingHoursSummary ?? []);
      if (previewHolidaysWrap && previewHolidaysList) {
        const holidays = data.holidays ?? [];
        replaceListItems(previewHolidaysList, holidays);
        previewHolidaysWrap.hidden = holidays.length === 0;
      }
    } catch (error: unknown) {
      if (error instanceof DOMException && error.name === 'AbortError') {
        return;
      }
      if (previewFeedback) {
        previewFeedback.textContent = 'Live-Vorschau derzeit nicht verfuegbar.';
        previewFeedback.hidden = false;
      }
    }
  };

  syncFieldVisibility();

  const onChange = (): void => {
    void refreshPreview();
  };

  const onVoucherInput = (): void => {
    if (voucherDebounceTimer !== null) {
      window.clearTimeout(voucherDebounceTimer);
    }
    voucherDebounceTimer = window.setTimeout(() => {
      voucherDebounceTimer = null;
      void refreshPreview();
    }, 350);
  };

  templateSelect?.addEventListener('change', onChange);
  vehicleSelect?.addEventListener('change', onChange);
  validFromInput?.addEventListener('change', onChange);
  validUntilInput?.addEventListener('change', onChange);
  voucherInput?.addEventListener('change', onChange);
  voucherInput?.addEventListener('input', onVoucherInput);
  voucherApplyBtn?.addEventListener('click', () => {
    if (voucherDebounceTimer !== null) {
      window.clearTimeout(voucherDebounceTimer);
      voucherDebounceTimer = null;
    }
    void refreshPreview();
  });
}
