import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import {
  computeIdleState,
  computeWarningDelayMs,
  formatRemainingSecondsLabel,
  isSessionSyncMessage,
  parseIdleSessionConfig,
} from '../../assets/ui/session-idle.ts';

describe('session-idle timing and sync helpers', () => {
  it('parses valid idle dialog dataset config and rejects incomplete datasets', () => {
    const valid = parseIdleSessionConfig({
      idleServerNowMs: '1700000000000',
      idleExpiresAtMs: '1700001800000',
      idleWarnSeconds: '120',
      keepaliveUrl: '/api/session/keepalive',
      keepaliveCsrf: 'token-abc',
      timeoutUrl: '/login?reason=timeout',
      logoutRedirectUrl: '/login',
    });

    assert.deepEqual(valid, {
      serverNowMs: 1700000000000,
      expiresAtMs: 1700001800000,
      warningSeconds: 120,
      keepaliveUrl: '/api/session/keepalive',
      keepaliveCsrf: 'token-abc',
      timeoutRedirectUrl: '/login?reason=timeout',
      logoutRedirectUrl: '/login',
    });

    assert.equal(parseIdleSessionConfig({}), null);
    assert.equal(
      parseIdleSessionConfig({
        idleServerNowMs: '1700000000000',
        idleExpiresAtMs: '1700001800000',
        idleWarnSeconds: '0',
        keepaliveUrl: '/api/session/keepalive',
        keepaliveCsrf: 'token-abc',
      }),
      null
    );
    assert.equal(
      parseIdleSessionConfig({
        idleServerNowMs: '1700000000000',
        idleExpiresAtMs: '1700001800000',
        idleWarnSeconds: '120',
        keepaliveUrl: '',
        keepaliveCsrf: 'token-abc',
      }),
      null
    );
  });

  it('computes warning delay and countdown state accurately relative to server timestamps', () => {
    const serverNowMs = 1_700_000_000_000;
    const expiresAtMs = serverNowMs + 1_800_000; // 30 min
    const warningSeconds = 120;

    // 30 min left -> not warning, 28 min delay before warning
    assert.deepEqual(computeIdleState(expiresAtMs, serverNowMs, warningSeconds), {
      remainingSeconds: 1800,
      shouldWarn: false,
      isExpired: false,
    });
    assert.equal(computeWarningDelayMs(expiresAtMs, serverNowMs, warningSeconds), 1_680_000);

    // Exactly 120s left -> warning active, delay 0
    const atWarningMs = expiresAtMs - 120_000;
    assert.deepEqual(computeIdleState(expiresAtMs, atWarningMs, warningSeconds), {
      remainingSeconds: 120,
      shouldWarn: true,
      isExpired: false,
    });
    assert.equal(computeWarningDelayMs(expiresAtMs, atWarningMs, warningSeconds), 0);

    // 0ms or negative remaining -> expired
    assert.deepEqual(computeIdleState(expiresAtMs, expiresAtMs, warningSeconds), {
      remainingSeconds: 0,
      shouldWarn: false,
      isExpired: true,
    });
    assert.deepEqual(computeIdleState(expiresAtMs, expiresAtMs + 5000, warningSeconds), {
      remainingSeconds: 0,
      shouldWarn: false,
      isExpired: true,
    });
  });

  it('formats German remaining time labels clearly', () => {
    assert.equal(formatRemainingSecondsLabel(0), '0 Sekunden');
    assert.equal(formatRemainingSecondsLabel(1), '1 Sekunde');
    assert.equal(formatRemainingSecondsLabel(45), '45 Sekunden');
    assert.equal(formatRemainingSecondsLabel(60), '1 Minute');
    assert.equal(formatRemainingSecondsLabel(61), '1 Minute 1 Sekunde');
    assert.equal(formatRemainingSecondsLabel(125), '2 Minuten 5 Sekunden');
  });

  it('validates BroadcastChannel session sync messages strictly', () => {
    assert.equal(isSessionSyncMessage({ type: 'logout' }), true);
    assert.equal(
      isSessionSyncMessage({ type: 'keepalive', serverNowMs: 1_700_000_000_000, expiresAtMs: 1_700_001_800_000 }),
      true
    );
    assert.equal(isSessionSyncMessage(null), false);
    assert.equal(isSessionSyncMessage({ type: 'unknown' }), false);
    assert.equal(isSessionSyncMessage({ type: 'keepalive', serverNowMs: 'bad', expiresAtMs: 123 }), false);
  });
});
