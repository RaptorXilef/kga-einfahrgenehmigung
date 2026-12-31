import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import {
  createDirtyTracker,
  createSubmitBypassState,
  evaluateSubmitBypass,
  SUBMIT_BYPASS_RECOVERY_MS,
  serializeTrackedEntries,
  shouldBypassBeforeUnloadForSubmit,
} from '../../assets/ui/unsaved-changes.ts';

describe('unsaved-changes dirty tracker', () => {
  it('serializes form entries deterministically regardless of insertion order', () => {
    const a = serializeTrackedEntries([
      ['weekdays[]', '2'],
      ['name', 'Standard-Einfahrt'],
      ['weekdays[]', '1'],
    ]);
    const b = serializeTrackedEntries([
      ['name', 'Standard-Einfahrt'],
      ['weekdays[]', '1'],
      ['weekdays[]', '2'],
    ]);

    assert.equal(a, b);
  });

  it('tracks dirty state per form and clears automatically when reverted to baseline', () => {
    const baselineA = serializeTrackedEntries([
      ['name', 'Alt'],
      ['max_uses', '2'],
    ]);
    const baselineB = serializeTrackedEntries([['require_payment', '1']]);

    const tracker = createDirtyTracker({
      formA: baselineA,
      formB: baselineB,
    });

    assert.equal(tracker.isDirty(), false);
    assert.equal(tracker.isDirty('formA'), false);

    const editedA = serializeTrackedEntries([
      ['name', 'Neu'],
      ['max_uses', '2'],
    ]);
    assert.equal(tracker.update('formA', editedA), true);
    assert.equal(tracker.isDirty(), true);
    assert.equal(tracker.isDirty('formA'), true);
    assert.equal(tracker.isDirty('formB'), false);

    assert.equal(tracker.update('formA', baselineA), false);
    assert.equal(tracker.isDirty(), false);
    assert.equal(tracker.isDirty('formA'), false);

    tracker.update('formB', serializeTrackedEntries([]));
    assert.equal(tracker.isDirty('formB'), true);
    tracker.reset('formB');
    assert.equal(tracker.isDirty('formB'), false);
    assert.equal(tracker.getBaseline('formB'), baselineB);
  });

  it('bypasses beforeunload for POST submissions while still guarding GET filter forms', () => {
    assert.equal(shouldBypassBeforeUnloadForSubmit('post'), true);
    assert.equal(shouldBypassBeforeUnloadForSubmit('POST'), true);
    assert.equal(shouldBypassBeforeUnloadForSubmit('get'), false);
    assert.equal(shouldBypassBeforeUnloadForSubmit('GET'), false);
    assert.equal(shouldBypassBeforeUnloadForSubmit('  get  '), false);
  });

  it('scopes submit bypass strictly to non-prevented tracked POST forms without other dirty forms', () => {
    assert.ok(SUBMIT_BYPASS_RECOVERY_MS >= 10_000);

    assert.deepEqual(evaluateSubmitBypass('post', true, true, false), {
      bypass: false,
      recoveryDelayMs: null,
    });

    assert.deepEqual(evaluateSubmitBypass('post', false, false, false), {
      bypass: false,
      recoveryDelayMs: null,
    });

    assert.deepEqual(evaluateSubmitBypass('get', false, true, false), {
      bypass: false,
      recoveryDelayMs: null,
    });

    assert.deepEqual(evaluateSubmitBypass('post', false, true, true), {
      bypass: false,
      recoveryDelayMs: null,
    });

    assert.deepEqual(evaluateSubmitBypass('POST', false, true, false), {
      bypass: true,
      recoveryDelayMs: SUBMIT_BYPASS_RECOVERY_MS,
    });

    assert.deepEqual(evaluateSubmitBypass('POST', false, false, true, true), {
      bypass: true,
      recoveryDelayMs: SUBMIT_BYPASS_RECOVERY_MS,
    });

    assert.deepEqual(evaluateSubmitBypass('POST', true, false, false, true), {
      bypass: false,
      recoveryDelayMs: null,
    });
    assert.deepEqual(evaluateSubmitBypass('GET', false, false, false, true), {
      bypass: false,
      recoveryDelayMs: null,
    });
  });

  it('keeps beforeunload bypassed across async Firefox POST redirect and re-arms on pageshow or recovery timeout', () => {
    let nextTimerId = 1;
    const scheduled = new Map<number, { callback: () => void; delayMs: number }>();
    const bypassState = createSubmitBypassState(
      (callback, delayMs) => {
        const id = nextTimerId++;
        scheduled.set(id, { callback, delayMs });
        return id;
      },
      (timerId) => {
        scheduled.delete(timerId);
      }
    );

    assert.equal(bypassState.isBypassing(), false);

    bypassState.applyDecision(evaluateSubmitBypass('POST', true, true, false));
    assert.equal(bypassState.isBypassing(), false);
    assert.equal(scheduled.size, 0);

    bypassState.applyDecision(evaluateSubmitBypass('POST', false, true, false));
    assert.equal(bypassState.isBypassing(), true);
    assert.equal(scheduled.size, 1);
    const firstTimer = Array.from(scheduled.values())[0];
    assert.ok(firstTimer !== undefined);
    assert.equal(firstTimer.delayMs, SUBMIT_BYPASS_RECOVERY_MS);
    assert.ok(firstTimer.delayMs >= 10_000);

    assert.equal(bypassState.isBypassing(), true);

    bypassState.clear();
    assert.equal(bypassState.isBypassing(), false);
    assert.equal(scheduled.size, 0);

    bypassState.applyDecision(evaluateSubmitBypass('POST', false, true, false));
    assert.equal(bypassState.isBypassing(), true);
    const recoveryTimer = Array.from(scheduled.values())[0];
    assert.ok(recoveryTimer !== undefined);
    recoveryTimer.callback();
    assert.equal(bypassState.isBypassing(), false);
  });
});
