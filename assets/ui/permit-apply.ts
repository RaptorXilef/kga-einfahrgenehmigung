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
}

interface PricePreviewResponse {
  templateKey: string;
  templateLabel: string;
  isCustomDuration: boolean;
  vehicleType: string;
  vehicleTypeLabel: string;
  showsCompany: boolean;
  requiresLicensePlate: boolean;
  priceCents: number;
  priceFormatted: string;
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
  includeCustomEnd: boolean
): PricePreviewRequestPayload {
  const payload: PricePreviewRequestPayload = {
    template_key: templateKey,
    vehicle_type: vehicleType,
    valid_from: validFrom,
  };

  if (includeCustomEnd && validUntil.trim() !== '') {
    payload.valid_until = validUntil.trim();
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

  const previewCard = root.querySelector<HTMLElement>('[data-permit-preview-card]');
  const previewPrice = previewCard?.querySelector<HTMLElement>('[data-preview-price]') ?? null;
  const previewTemplate = previewCard?.querySelector<HTMLElement>('[data-preview-template]') ?? null;
  const previewVehicle = previewCard?.querySelector<HTMLElement>('[data-preview-vehicle]') ?? null;
  const previewPeriod = previewCard?.querySelector<HTMLElement>('[data-preview-period]') ?? null;
  const previewHoursList = previewCard?.querySelector<HTMLElement>('[data-preview-hours-list]') ?? null;
  const previewHolidaysWrap = previewCard?.querySelector<HTMLElement>('[data-preview-holidays-wrap]') ?? null;
  const previewHolidaysList = previewCard?.querySelector<HTMLElement>('[data-preview-holidays-list]') ?? null;
  const previewFeedback = previewCard?.querySelector<HTMLElement>('[data-preview-feedback]') ?? null;

  const previewUrl = form.dataset.pricePreviewUrl ?? '';
  const apiCsrf = form.dataset.apiCsrf ?? '';

  let activeController: AbortController | null = null;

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
      visibility.showCustomEnd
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
      if (!response.ok || typeof data.priceFormatted !== 'string') {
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
        previewPrice.textContent = data.priceFormatted;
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

  templateSelect?.addEventListener('change', onChange);
  vehicleSelect?.addEventListener('change', onChange);
  validFromInput?.addEventListener('change', onChange);
  validUntilInput?.addEventListener('change', onChange);
}
