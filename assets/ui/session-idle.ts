import { parseJsonResponse, SessionExpiredError } from './json-response.ts';

const SESSION_SYNC_CHANNEL_NAME = 'kga-session';

export interface IdleSessionConfig {
  readonly serverNowMs: number;
  readonly expiresAtMs: number;
  readonly warningSeconds: number;
  readonly keepaliveUrl: string;
  readonly keepaliveCsrf: string;
  readonly timeoutRedirectUrl: string;
  readonly logoutRedirectUrl: string;
}

export interface IdleCountdownState {
  readonly remainingSeconds: number;
  readonly shouldWarn: boolean;
  readonly isExpired: boolean;
}

export type SessionSyncMessage =
  | {
      readonly type: 'keepalive';
      readonly expiresAtMs: number;
      readonly serverNowMs: number;
    }
  | {
      readonly type: 'logout';
    };

interface KeepaliveApiResponse {
  readonly ok?: boolean;
  readonly serverNowMs?: number;
  readonly expiresAtMs?: number;
}

export function parseIdleSessionConfig(
  dataset: Readonly<Record<string, string | undefined>>
): IdleSessionConfig | null {
  const serverNowMs = Number(dataset.idleServerNowMs ?? '');
  const expiresAtMs = Number(dataset.idleExpiresAtMs ?? '');
  const warningSeconds = Number(dataset.idleWarnSeconds ?? '');
  const keepaliveUrl = (dataset.keepaliveUrl ?? '').trim();
  const keepaliveCsrf = (dataset.keepaliveCsrf ?? '').trim();
  const timeoutRedirectUrl = (dataset.timeoutUrl ?? '/login?reason=timeout').trim();
  const logoutRedirectUrl = (dataset.logoutRedirectUrl ?? '/login').trim();

  if (
    !Number.isFinite(serverNowMs) ||
    !Number.isFinite(expiresAtMs) ||
    !Number.isFinite(warningSeconds) ||
    warningSeconds <= 0 ||
    keepaliveUrl === '' ||
    keepaliveCsrf === ''
  ) {
    return null;
  }

  return {
    serverNowMs,
    expiresAtMs,
    warningSeconds,
    keepaliveUrl,
    keepaliveCsrf,
    timeoutRedirectUrl: timeoutRedirectUrl !== '' ? timeoutRedirectUrl : '/login?reason=timeout',
    logoutRedirectUrl: logoutRedirectUrl !== '' ? logoutRedirectUrl : '/login',
  };
}

export function computeIdleState(
  expiresAtMs: number,
  estimatedServerNowMs: number,
  warningSeconds: number
): IdleCountdownState {
  const remainingMs = expiresAtMs - estimatedServerNowMs;
  if (remainingMs <= 0) {
    return {
      remainingSeconds: 0,
      shouldWarn: false,
      isExpired: true,
    };
  }

  const remainingSeconds = Math.ceil(remainingMs / 1000);
  return {
    remainingSeconds,
    shouldWarn: remainingSeconds <= warningSeconds,
    isExpired: false,
  };
}

export function computeWarningDelayMs(
  expiresAtMs: number,
  estimatedServerNowMs: number,
  warningSeconds: number
): number {
  const warnAtMs = expiresAtMs - warningSeconds * 1000;
  return Math.max(0, warnAtMs - estimatedServerNowMs);
}

export function formatRemainingSecondsLabel(remainingSeconds: number): string {
  const safeSeconds = Math.max(0, Math.floor(remainingSeconds));
  if (safeSeconds >= 60) {
    const minutes = Math.floor(safeSeconds / 60);
    const seconds = safeSeconds % 60;
    const minLabel = minutes === 1 ? 'Minute' : 'Minuten';
    if (seconds === 0) {
      return `${minutes} ${minLabel}`;
    }
    const secLabel = seconds === 1 ? 'Sekunde' : 'Sekunden';
    return `${minutes} ${minLabel} ${seconds} ${secLabel}`;
  }

  const secLabel = safeSeconds === 1 ? 'Sekunde' : 'Sekunden';
  return `${safeSeconds} ${secLabel}`;
}

export function isSessionSyncMessage(value: unknown): value is SessionSyncMessage {
  if (typeof value !== 'object' || value === null) {
    return false;
  }

  const record = value as Record<string, unknown>;
  if (record.type === 'logout') {
    return true;
  }

  return (
    record.type === 'keepalive' &&
    typeof record.expiresAtMs === 'number' &&
    Number.isFinite(record.expiresAtMs) &&
    typeof record.serverNowMs === 'number' &&
    Number.isFinite(record.serverNowMs)
  );
}

export function initSessionIdleGuard(): void {
  const dialogEl = document.getElementById('session-idle-dialog');
  if (!(dialogEl instanceof HTMLDialogElement)) {
    return;
  }

  const config = parseIdleSessionConfig(dialogEl.dataset);
  if (config === null) {
    return;
  }

  const countdownEl = dialogEl.querySelector<HTMLElement>('[data-session-idle-countdown]');
  const keepaliveBtn = dialogEl.querySelector<HTMLButtonElement>('[data-session-keepalive-btn]');

  let clockOffsetMs = config.serverNowMs - Date.now();
  let currentExpiresAtMs = config.expiresAtMs;
  let warnTimer: ReturnType<typeof globalThis.setTimeout> | null = null;
  let expireTimer: ReturnType<typeof globalThis.setTimeout> | null = null;
  let countdownInterval: ReturnType<typeof globalThis.setInterval> | null = null;
  let keepaliveInFlight = false;
  let redirected = false;

  const estimatedServerNowMs = (): number => Date.now() + clockOffsetMs;

  const clearTimers = (): void => {
    if (warnTimer !== null) {
      globalThis.clearTimeout(warnTimer);
      warnTimer = null;
    }
    if (expireTimer !== null) {
      globalThis.clearTimeout(expireTimer);
      expireTimer = null;
    }
    if (countdownInterval !== null) {
      globalThis.clearInterval(countdownInterval);
      countdownInterval = null;
    }
  };

  const redirectOnce = (url: string): void => {
    if (redirected) {
      return;
    }
    redirected = true;
    clearTimers();
    if (dialogEl.open) {
      dialogEl.close();
    }
    globalThis.location.assign(url);
  };

  const updateCountdownText = (): IdleCountdownState => {
    const state = computeIdleState(currentExpiresAtMs, estimatedServerNowMs(), config.warningSeconds);
    if (countdownEl) {
      countdownEl.textContent = formatRemainingSecondsLabel(state.remainingSeconds);
    }
    if (state.isExpired) {
      redirectOnce(config.timeoutRedirectUrl);
    }
    return state;
  };

  const openWarningDialog = (): void => {
    const state = updateCountdownText();
    if (state.isExpired) {
      return;
    }

    if (!dialogEl.open) {
      dialogEl.showModal();
    }

    if (countdownInterval === null) {
      countdownInterval = globalThis.setInterval(() => {
        updateCountdownText();
      }, 1000);
    }
  };

  const scheduleTimers = (): void => {
    clearTimers();

    const nowMs = estimatedServerNowMs();
    const state = computeIdleState(currentExpiresAtMs, nowMs, config.warningSeconds);
    if (state.isExpired) {
      redirectOnce(config.timeoutRedirectUrl);
      return;
    }

    const expireDelayMs = Math.max(0, currentExpiresAtMs - nowMs);
    expireTimer = globalThis.setTimeout(() => {
      redirectOnce(config.timeoutRedirectUrl);
    }, expireDelayMs);

    if (state.shouldWarn) {
      openWarningDialog();
      return;
    }

    const warnDelayMs = computeWarningDelayMs(currentExpiresAtMs, nowMs, config.warningSeconds);
    warnTimer = globalThis.setTimeout(() => {
      openWarningDialog();
    }, warnDelayMs);
  };

  const channel: BroadcastChannel | null =
    typeof globalThis.BroadcastChannel === 'function'
      ? new globalThis.BroadcastChannel(SESSION_SYNC_CHANNEL_NAME)
      : null;

  const broadcast = (message: SessionSyncMessage): void => {
    if (channel !== null) {
      try {
        channel.postMessage(message);
      } catch {
        // Ignore closed channel errors during navigation teardown.
      }
    }
  };

  if (channel !== null) {
    channel.addEventListener('message', (event: MessageEvent<unknown>) => {
      if (!isSessionSyncMessage(event.data)) {
        return;
      }

      if (event.data.type === 'logout') {
        redirectOnce(config.logoutRedirectUrl);
        return;
      }

      clockOffsetMs = event.data.serverNowMs - Date.now();
      currentExpiresAtMs = event.data.expiresAtMs;
      if (dialogEl.open) {
        dialogEl.close();
      }
      scheduleTimers();
    });
  }

  const performKeepalive = async (): Promise<void> => {
    if (keepaliveInFlight) {
      return;
    }

    keepaliveInFlight = true;
    if (keepaliveBtn) {
      keepaliveBtn.disabled = true;
    }

    try {
      const response = await globalThis.fetch(config.keepaliveUrl, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          Accept: 'application/json',
          'X-CSRF-Token': config.keepaliveCsrf,
        },
      });

      const payload = await parseJsonResponse<KeepaliveApiResponse>(response);
      if (payload.ok !== true || typeof payload.serverNowMs !== 'number' || typeof payload.expiresAtMs !== 'number') {
        redirectOnce(config.timeoutRedirectUrl);
        return;
      }

      clockOffsetMs = payload.serverNowMs - Date.now();
      currentExpiresAtMs = payload.expiresAtMs;
      dialogEl.dataset.idleServerNowMs = String(payload.serverNowMs);
      dialogEl.dataset.idleExpiresAtMs = String(payload.expiresAtMs);

      if (dialogEl.open) {
        dialogEl.close();
      }
      scheduleTimers();
      broadcast({
        type: 'keepalive',
        serverNowMs: payload.serverNowMs,
        expiresAtMs: payload.expiresAtMs,
      });
    } catch (error: unknown) {
      if (error instanceof SessionExpiredError) {
        redirectOnce(config.timeoutRedirectUrl);
      }
    } finally {
      keepaliveInFlight = false;
      if (keepaliveBtn) {
        keepaliveBtn.disabled = false;
      }
    }
  };

  keepaliveBtn?.addEventListener('click', () => {
    void performKeepalive();
  });

  for (const logoutForm of document.querySelectorAll<HTMLFormElement>(
    '.topbar-logout-form, [data-session-logout-form]'
  )) {
    logoutForm.addEventListener('submit', () => {
      broadcast({ type: 'logout' });
    });
  }

  scheduleTimers();
}
