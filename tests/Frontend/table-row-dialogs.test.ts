import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import {
  applyRowDialogPayload,
  extractRowDialogPayload,
  type RowDialogAttribute,
  type RowDialogControlLike,
  type RowDialogSubmitVariant,
  type RowDialogTargetAdapter,
} from '../../assets/ui/table-row-dialogs.ts';
import { createDirtyTracker, serializeTrackedEntries } from '../../assets/ui/unsaved-changes.ts';

interface FakeControl extends RowDialogControlLike {
  changeEvents: number;
}

function createFakeDialogAdapter(controls: ReadonlyArray<FakeControl>): {
  adapter: RowDialogTargetAdapter;
  state: {
    action: string | null;
    csrf: string | null;
    texts: Record<string, string>;
    sections: Record<string, boolean>;
    detailsOpen: boolean | null;
    submitForm: string | null;
    submitLabel: string | null;
    submitVariant: RowDialogSubmitVariant | null;
    populatedEvents: number;
    eventOrder: string[];
  };
} {
  const state = {
    action: null as string | null,
    csrf: null as string | null,
    texts: {} as Record<string, string>,
    sections: {} as Record<string, boolean>,
    detailsOpen: null as boolean | null,
    submitForm: null as string | null,
    submitLabel: null as string | null,
    submitVariant: null as RowDialogSubmitVariant | null,
    populatedEvents: 0,
    eventOrder: [] as string[],
  };

  const adapter: RowDialogTargetAdapter = {
    setFormAction(action: string): void {
      state.action = action;
    },
    setCsrfToken(token: string): void {
      state.csrf = token;
    },
    setTextSlots(key: string, text: string): void {
      state.texts[key] = text;
    },
    getControlsByName(name: string): ReadonlyArray<RowDialogControlLike> {
      return controls.filter((c) => c.name === name);
    },
    setSectionVisible(key: string, visible: boolean): void {
      state.sections[key] = visible;
    },
    setDetailsOpen(open: boolean): void {
      state.detailsOpen = open;
    },
    setSubmitForm(formId: string): void {
      state.submitForm = formId;
    },
    setSubmitLabel(label: string): void {
      state.submitLabel = label;
    },
    setSubmitVariant(variant: RowDialogSubmitVariant): void {
      state.submitVariant = variant;
    },
    dispatchPopulatedEvent(): void {
      state.populatedEvents += 1;
      state.eventOrder.push('row-dialog:populated');
    },
  };

  return { adapter, state };
}

function makeFakeControl(
  name: string,
  kind: FakeControl['kind'],
  initialValue = '',
  initialChecked = false,
  noChangeEvent = false,
  eventOrder?: string[]
): FakeControl {
  const ctrl: FakeControl = {
    name,
    kind,
    noChangeEvent,
    value: initialValue,
    checked: initialChecked,
    changeEvents: 0,
    dispatchChange(): void {
      ctrl.changeEvents += 1;
      eventOrder?.push(`change:${name}`);
    },
  };
  return ctrl;
}

describe('table-row-dialogs payload extraction and application', () => {
  it('returns null when data-row-dialog-target is missing or blank', () => {
    assert.equal(extractRowDialogPayload([]), null);
    assert.equal(extractRowDialogPayload([{ name: 'data-row-dialog-target', value: '   ' }]), null);
  });

  it('preserves snake_case field names, checkbox groups, sections, and metadata verbatim', () => {
    const attrs: RowDialogAttribute[] = [
      { name: 'data-row-dialog-target', value: 'edit-item-dialog' },
      { name: 'data-row-action', value: '/items/i1/update' },
      { name: 'data-row-csrf', value: 'csrf-token-123' },
      { name: 'data-row-text-code', value: '<script>alert(1)</script>' },
      { name: 'data-row-field-full_name', value: 'Example Item' },
      { name: 'data-row-field-is_private', value: '1' },
      { name: 'data-row-field-use_custom_color', value: '0' },
      { name: 'data-row-checks-weekdays', value: '1,2,3,5' },
      { name: 'data-row-section-details', value: '0' },
      { name: 'data-row-details-open', value: '1' },
      { name: 'data-row-submit-form', value: 'confirm-action-form-42' },
      { name: 'data-row-submit-label', value: 'Speichern' },
      { name: 'data-row-submit-variant', value: 'danger' },
    ];

    const payload = extractRowDialogPayload(attrs);
    assert.notEqual(payload, null);
    if (payload === null) {
      return;
    }

    assert.equal(payload.targetId, 'edit-item-dialog');
    assert.equal(payload.action, '/items/i1/update');
    assert.equal(payload.csrf, 'csrf-token-123');
    assert.equal(payload.texts.code, '<script>alert(1)</script>');
    assert.equal(payload.fields.full_name, 'Example Item');
    assert.equal(payload.fields.is_private, '1');
    assert.equal(payload.fields.use_custom_color, '0');
    assert.deepEqual(payload.checks.weekdays, ['1', '2', '3', '5']);
    assert.equal(payload.sections.details, false);
    assert.equal(payload.detailsOpen, true);
    assert.equal(payload.submitForm, 'confirm-action-form-42');
    assert.equal(payload.submitLabel, 'Speichern');
    assert.equal(payload.submitVariant, 'danger');
  });

  it('populates action, csrf, text slots safely, fields, checkboxes, selects and dispatches change + populated without touching color events', () => {
    const eventOrder: string[] = [];
    const codeCtrl = makeFakeControl('code', 'other', '', false, false, eventOrder);
    const fullNameCtrl = makeFakeControl('full_name', 'other', '', false, false, eventOrder);
    const modeCtrl = makeFakeControl('mode', 'select', 'default', false, false, eventOrder);
    const categoryCtrl = makeFakeControl('category_id', 'select', '', false, true, eventOrder);
    const colorCtrl = makeFakeControl('color_hex', 'color', '#000000', false, false, eventOrder);
    const useColorCtrl = makeFakeControl('use_custom_color', 'checkbox', '1', true, false, eventOrder);
    const privateCtrl = makeFakeControl('is_private', 'checkbox', '1', false, false, eventOrder);
    const wd1 = makeFakeControl('weekdays[]', 'checkbox', '1', false, false, eventOrder);
    const wd2 = makeFakeControl('weekdays[]', 'checkbox', '2', true, false, eventOrder);
    const wd3 = makeFakeControl('weekdays[]', 'checkbox', '3', false, false, eventOrder);

    const { adapter, state } = createFakeDialogAdapter([
      codeCtrl,
      fullNameCtrl,
      modeCtrl,
      categoryCtrl,
      colorCtrl,
      useColorCtrl,
      privateCtrl,
      wd1,
      wd2,
      wd3,
    ]);
    state.eventOrder = eventOrder;

    const payload = extractRowDialogPayload([
      { name: 'data-row-dialog-target', value: 'edit-item-dialog' },
      { name: 'data-row-action', value: '/items/i1/update' },
      { name: 'data-row-csrf', value: 'tok-abc' },
      { name: 'data-row-text-code', value: '<img src=x onerror=alert(1)>' },
      { name: 'data-row-field-code', value: 'EX-01' },
      { name: 'data-row-field-full_name', value: 'Example Item' },
      { name: 'data-row-field-mode', value: 'custom' },
      { name: 'data-row-field-category_id', value: 'cat-1' },
      { name: 'data-row-field-color_hex', value: '#1d4ed8' },
      { name: 'data-row-field-use_custom_color', value: '0' },
      { name: 'data-row-field-is_private', value: '1' },
      { name: 'data-row-checks-weekdays', value: '1,3' },
      { name: 'data-row-section-details', value: '0' },
      { name: 'data-row-details-open', value: '1' },
    ]);

    assert.notEqual(payload, null);
    if (payload === null) {
      return;
    }

    applyRowDialogPayload(adapter, payload);

    assert.equal(state.action, '/items/i1/update');
    assert.equal(state.csrf, 'tok-abc');
    assert.equal(state.texts.code, '<img src=x onerror=alert(1)>');
    assert.equal(codeCtrl.value, 'EX-01');
    assert.equal(fullNameCtrl.value, 'Example Item');
    assert.equal(modeCtrl.value, 'custom');
    assert.equal(categoryCtrl.value, 'cat-1');
    assert.equal(colorCtrl.value, '#1d4ed8');
    assert.equal(useColorCtrl.checked, false);
    assert.equal(privateCtrl.checked, true);
    assert.equal(wd1.checked, true);
    assert.equal(wd2.checked, false);
    assert.equal(wd3.checked, true);
    assert.equal(state.sections.details, false);
    assert.equal(state.detailsOpen, true);

    assert.equal(modeCtrl.changeEvents, 1);
    assert.equal(categoryCtrl.changeEvents, 0);
    assert.equal(colorCtrl.changeEvents, 0);
    assert.equal(useColorCtrl.changeEvents, 1);
    assert.equal(privateCtrl.changeEvents, 1);
    assert.equal(state.populatedEvents, 1);
    assert.equal(eventOrder[eventOrder.length - 1], 'row-dialog:populated');
  });

  it('does not dirty page-level unsaved-changes trackers when populating an external dialog', () => {
    const pageBaseline = serializeTrackedEntries([
      ['code', ''],
      ['full_name', ''],
    ]);
    const pageTracker = createDirtyTracker({ 'create-form': pageBaseline });

    const codeCtrl = makeFakeControl('code', 'other', '');
    const { adapter } = createFakeDialogAdapter([codeCtrl]);
    const payload = extractRowDialogPayload([
      { name: 'data-row-dialog-target', value: 'edit-item-dialog' },
      { name: 'data-row-field-code', value: 'ITEM' },
    ]);

    assert.notEqual(payload, null);
    if (payload === null) {
      return;
    }

    applyRowDialogPayload(adapter, payload);

    assert.equal(codeCtrl.value, 'ITEM');
    assert.equal(pageTracker.isDirty(), false);
  });
});
