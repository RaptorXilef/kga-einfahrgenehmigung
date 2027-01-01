import { parseJsonResponse, SESSION_EXPIRED_MESSAGE, SessionExpiredError } from './json-response.ts';

interface JsonCredentialDescriptor {
  readonly id: string;
  readonly type: PublicKeyCredentialType;
  readonly transports?: ReadonlyArray<AuthenticatorTransport>;
}

interface JsonCreationOptions {
  readonly rp: {
    readonly id?: string;
    readonly name: string;
  };
  readonly user: {
    readonly id: string;
    readonly name: string;
    readonly displayName: string;
  };
  readonly challenge: string;
  readonly pubKeyCredParams: ReadonlyArray<PublicKeyCredentialParameters>;
  readonly timeout?: number;
  readonly excludeCredentials?: ReadonlyArray<JsonCredentialDescriptor>;
  readonly authenticatorSelection?: AuthenticatorSelectionCriteria;
  readonly attestation?: AttestationConveyancePreference;
}

interface JsonRequestOptions {
  readonly challenge: string;
  readonly timeout?: number;
  readonly rpId?: string;
  readonly allowCredentials?: ReadonlyArray<JsonCredentialDescriptor>;
  readonly userVerification?: UserVerificationRequirement;
}

interface SerializedAttestationCredential {
  readonly id: string;
  readonly rawId: string;
  readonly type: string;
  readonly response: {
    readonly clientDataJSON: string;
    readonly attestationObject: string;
    readonly transports?: ReadonlyArray<string>;
  };
}

interface SerializedAssertionCredential {
  readonly id: string;
  readonly rawId: string;
  readonly type: string;
  readonly response: {
    readonly clientDataJSON: string;
    readonly authenticatorData: string;
    readonly signature: string;
    readonly userHandle: string | null;
  };
}

interface PasskeyOptionsApiResponse<TOptions> {
  readonly ok: boolean;
  readonly publicKey?: TOptions;
  readonly redirectUrl?: string;
  readonly message?: string;
}

interface PasskeyVerifyApiResponse {
  readonly ok: boolean;
  readonly id?: string;
  readonly label?: string;
  readonly redirectUrl?: string;
  readonly message?: string;
}

interface WebAuthnEnvironmentLike {
  readonly PublicKeyCredential?: unknown;
  readonly isSecureContext?: boolean;
  readonly navigator?: {
    readonly credentials?: {
      readonly create?: unknown;
      readonly get?: unknown;
    };
  };
}

export function base64UrlToUint8Array(input: string): Uint8Array<ArrayBuffer> {
  const normalized = input.trim().replace(/-/g, '+').replace(/_/g, '/');
  if (normalized === '' || !/^[A-Za-z0-9+/]*={0,2}$/.test(normalized)) {
    throw new Error('Ungueltige Base64URL-Zeichenkette.');
  }

  const paddingLength = (4 - (normalized.length % 4)) % 4;
  const padded = normalized + '='.repeat(paddingLength);
  const decoded = atob(padded);
  const buffer = new ArrayBuffer(decoded.length);
  const bytes = new Uint8Array(buffer);
  for (let i = 0; i < decoded.length; i += 1) {
    bytes[i] = decoded.charCodeAt(i);
  }

  return bytes;
}

export function arrayBufferToBase64Url(data: ArrayBuffer | ArrayBufferView): string {
  const bytes =
    data instanceof ArrayBuffer ? new Uint8Array(data) : new Uint8Array(data.buffer, data.byteOffset, data.byteLength);

  let binary = '';
  for (let i = 0; i < bytes.length; i += 1) {
    binary += String.fromCharCode(bytes[i] ?? 0);
  }

  return btoa(binary).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/g, '');
}

export function isWebAuthnSupported(env: WebAuthnEnvironmentLike = globalThis): boolean {
  if (env.isSecureContext === false) {
    return false;
  }

  return (
    typeof env.PublicKeyCredential === 'function' &&
    typeof env.navigator?.credentials?.create === 'function' &&
    typeof env.navigator?.credentials?.get === 'function'
  );
}

function mapCredentialDescriptors(
  descriptors: ReadonlyArray<JsonCredentialDescriptor> | undefined
): PublicKeyCredentialDescriptor[] {
  if (!descriptors || descriptors.length === 0) {
    return [];
  }

  return descriptors.map((item) => {
    const mapped: PublicKeyCredentialDescriptor = {
      id: base64UrlToUint8Array(item.id),
      type: item.type,
    };

    if (item.transports && item.transports.length > 0) {
      mapped.transports = [...item.transports];
    }

    return mapped;
  });
}

export function toPublicKeyCredentialCreationOptions(raw: JsonCreationOptions): PublicKeyCredentialCreationOptions {
  const rp: PublicKeyCredentialRpEntity = raw.rp.id ? { id: raw.rp.id, name: raw.rp.name } : { name: raw.rp.name };

  const options: PublicKeyCredentialCreationOptions = {
    rp,
    user: {
      id: base64UrlToUint8Array(raw.user.id),
      name: raw.user.name,
      displayName: raw.user.displayName,
    },
    challenge: base64UrlToUint8Array(raw.challenge),
    pubKeyCredParams: raw.pubKeyCredParams.map((param) => ({
      type: param.type,
      alg: param.alg,
    })),
    excludeCredentials: mapCredentialDescriptors(raw.excludeCredentials),
  };

  if (typeof raw.timeout === 'number' && Number.isFinite(raw.timeout)) {
    options.timeout = raw.timeout;
  }

  if (raw.authenticatorSelection) {
    options.authenticatorSelection = { ...raw.authenticatorSelection };
  }

  if (raw.attestation) {
    options.attestation = raw.attestation;
  }

  return options;
}

export function toPublicKeyCredentialRequestOptions(raw: JsonRequestOptions): PublicKeyCredentialRequestOptions {
  const options: PublicKeyCredentialRequestOptions = {
    challenge: base64UrlToUint8Array(raw.challenge),
    allowCredentials: mapCredentialDescriptors(raw.allowCredentials),
  };

  if (typeof raw.timeout === 'number' && Number.isFinite(raw.timeout)) {
    options.timeout = raw.timeout;
  }

  if (typeof raw.rpId === 'string' && raw.rpId !== '') {
    options.rpId = raw.rpId;
  }

  if (raw.userVerification) {
    options.userVerification = raw.userVerification;
  }

  return options;
}

interface AttestationResponseLike {
  readonly clientDataJSON: ArrayBuffer;
  readonly attestationObject: ArrayBuffer;
  getTransports?: () => string[];
}

interface AssertionResponseLike {
  readonly clientDataJSON: ArrayBuffer;
  readonly authenticatorData: ArrayBuffer;
  readonly signature: ArrayBuffer;
  readonly userHandle: ArrayBuffer | null;
}

interface PublicKeyCredentialLike<TResponse> {
  readonly id: string;
  readonly rawId: ArrayBuffer;
  readonly type: string;
  readonly response: TResponse;
}

export function serializeAttestationCredential(
  credential: PublicKeyCredentialLike<AttestationResponseLike>
): SerializedAttestationCredential {
  const transports =
    typeof credential.response.getTransports === 'function' ? credential.response.getTransports() : undefined;

  const response: {
    clientDataJSON: string;
    attestationObject: string;
    transports?: ReadonlyArray<string>;
  } = {
    clientDataJSON: arrayBufferToBase64Url(credential.response.clientDataJSON),
    attestationObject: arrayBufferToBase64Url(credential.response.attestationObject),
  };

  if (transports && transports.length > 0) {
    response.transports = transports;
  }

  return {
    id: credential.id,
    rawId: arrayBufferToBase64Url(credential.rawId),
    type: credential.type,
    response,
  };
}

export function serializeAssertionCredential(
  credential: PublicKeyCredentialLike<AssertionResponseLike>
): SerializedAssertionCredential {
  const userHandle =
    credential.response.userHandle && credential.response.userHandle.byteLength > 0
      ? arrayBufferToBase64Url(credential.response.userHandle)
      : null;

  return {
    id: credential.id,
    rawId: arrayBufferToBase64Url(credential.rawId),
    type: credential.type,
    response: {
      clientDataJSON: arrayBufferToBase64Url(credential.response.clientDataJSON),
      authenticatorData: arrayBufferToBase64Url(credential.response.authenticatorData),
      signature: arrayBufferToBase64Url(credential.response.signature),
      userHandle,
    },
  };
}

export function formatWebAuthnError(error: unknown): string {
  if (error instanceof SessionExpiredError) {
    return SESSION_EXPIRED_MESSAGE;
  }

  if (error instanceof Error) {
    switch (error.name) {
      case 'NotAllowedError':
      case 'AbortError':
        return 'Passkey-Vorgang abgebrochen oder Zeit ueberschritten.';
      case 'InvalidStateError':
        return 'Dieser Passkey ist fuer Ihr Konto bereits registriert.';
      case 'SecurityError':
        return 'Passkeys erfordern eine sichere Verbindung (HTTPS oder localhost).';
      case 'NotSupportedError':
        return 'Ihr Geraet oder Browser unterstuetzt diesen Passkey-Typ nicht.';
      default:
        if (error.message.trim() !== '') {
          return error.message;
        }
    }
  }

  return 'Der Passkey-Vorgang konnte nicht abgeschlossen werden. Bitte versuchen Sie es erneut.';
}

function showFeedback(root: ParentNode, message: string | null): void {
  const banner = root.querySelector<HTMLElement>('[data-passkey-feedback]');
  const textEl = root.querySelector<HTMLElement>('[data-passkey-feedback-text]');
  if (!banner || !textEl) {
    return;
  }

  if (message === null || message.trim() === '') {
    banner.hidden = true;
    textEl.textContent = '';
    return;
  }

  textEl.textContent = message;
  banner.hidden = false;
}

async function postPasskeyJson<T>(url: string, csrfToken: string, body: Record<string, unknown>): Promise<T> {
  const response = await fetch(url, {
    method: 'POST',
    credentials: 'same-origin',
    headers: {
      'Content-Type': 'application/json',
      Accept: 'application/json',
      'X-CSRF-Token': csrfToken,
    },
    body: JSON.stringify(body),
  });

  return parseJsonResponse<T>(response);
}

function initPasskeyRegistration(): void {
  const form = document.querySelector<HTMLFormElement>('[data-passkey-register-form]');
  if (!form) {
    return;
  }

  const section = form.closest('section') ?? document;
  const submitButton = form.querySelector<HTMLButtonElement>('[data-passkey-submit]');
  const labelInput = form.querySelector<HTMLInputElement>('input[name="label"]');
  const unsupportedNotice = section.querySelector<HTMLElement>('[data-passkey-unsupported]');

  if (!isWebAuthnSupported()) {
    if (unsupportedNotice) {
      unsupportedNotice.hidden = false;
    }
    if (submitButton) {
      submitButton.disabled = true;
    }
    return;
  }

  const optionsUrl = form.dataset.passkeyOptionsUrl ?? '';
  const verifyUrl = form.dataset.passkeyVerifyUrl ?? '';
  const csrfToken = form.dataset.passkeyCsrf ?? '';
  if (optionsUrl === '' || verifyUrl === '' || csrfToken === '') {
    return;
  }

  form.addEventListener('submit', (event) => {
    event.preventDefault();
    void (async () => {
      showFeedback(section, null);

      const label = labelInput?.value.trim() ?? '';
      if (label === '') {
        showFeedback(section, 'Bitte geben Sie eine Bezeichnung fuer den neuen Passkey ein.');
        labelInput?.focus();
        return;
      }

      if (submitButton) {
        submitButton.disabled = true;
      }

      try {
        const optionsPayload = await postPasskeyJson<PasskeyOptionsApiResponse<JsonCreationOptions>>(
          optionsUrl,
          csrfToken,
          {}
        );

        if (!optionsPayload.ok || !optionsPayload.publicKey) {
          if (typeof optionsPayload.redirectUrl === 'string' && optionsPayload.redirectUrl.startsWith('/')) {
            window.location.assign(optionsPayload.redirectUrl);
            return;
          }
          showFeedback(section, optionsPayload.message ?? 'Passkey-Registrierung konnte nicht gestartet werden.');
          return;
        }

        const publicKey = toPublicKeyCredentialCreationOptions(optionsPayload.publicKey);
        const created = await navigator.credentials.create({ publicKey });

        if (
          !(created instanceof PublicKeyCredential) ||
          !(created.response instanceof AuthenticatorAttestationResponse)
        ) {
          showFeedback(section, 'Vom Geraet wurde keine gueltige Passkey-Antwort geliefert.');
          return;
        }

        const serialized = serializeAttestationCredential({
          id: created.id,
          rawId: created.rawId,
          type: created.type,
          response: created.response,
        });

        const verifyPayload = await postPasskeyJson<PasskeyVerifyApiResponse>(verifyUrl, csrfToken, {
          label,
          credential: serialized,
        });

        if (!verifyPayload.ok) {
          if (typeof verifyPayload.redirectUrl === 'string' && verifyPayload.redirectUrl.startsWith('/')) {
            window.location.assign(verifyPayload.redirectUrl);
            return;
          }
          showFeedback(section, verifyPayload.message ?? 'Der Passkey konnte nicht gespeichert werden.');
          return;
        }

        window.location.reload();
      } catch (error) {
        showFeedback(section, formatWebAuthnError(error));
      } finally {
        if (submitButton) {
          submitButton.disabled = false;
        }
      }
    })();
  });
}

function initPasskeyAuthentication(): void {
  const containers = document.querySelectorAll<HTMLElement>('[data-passkey-auth]');
  if (containers.length === 0) {
    return;
  }

  if (!isWebAuthnSupported()) {
    return;
  }

  for (const container of containers) {
    const optionsUrl = container.dataset.passkeyOptionsUrl ?? '';
    const verifyUrl = container.dataset.passkeyVerifyUrl ?? '';
    const csrfToken = container.dataset.passkeyCsrf ?? '';
    const triggerButton = container.querySelector<HTMLButtonElement>('[data-passkey-trigger]');

    if (optionsUrl === '' || verifyUrl === '' || csrfToken === '' || !triggerButton) {
      continue;
    }

    container.hidden = false;

    triggerButton.addEventListener('click', () => {
      void (async () => {
        showFeedback(container, null);
        triggerButton.disabled = true;

        try {
          const usernameInputId = container.dataset.passkeyUsernameInput ?? '';
          const usernameInput = usernameInputId !== '' ? document.getElementById(usernameInputId) : null;
          const username = usernameInput instanceof HTMLInputElement ? usernameInput.value.trim() : '';

          const optionsRequestBody: Record<string, unknown> = {};
          if (username !== '') {
            optionsRequestBody.username = username;
          }

          const optionsPayload = await postPasskeyJson<PasskeyOptionsApiResponse<JsonRequestOptions>>(
            optionsUrl,
            csrfToken,
            optionsRequestBody
          );

          if (
            optionsPayload.ok &&
            typeof optionsPayload.redirectUrl === 'string' &&
            optionsPayload.redirectUrl.startsWith('/')
          ) {
            window.location.assign(optionsPayload.redirectUrl);
            return;
          }

          if (!optionsPayload.ok || !optionsPayload.publicKey) {
            showFeedback(container, optionsPayload.message ?? 'Passkey-Anmeldung konnte nicht gestartet werden.');
            return;
          }

          const publicKey = toPublicKeyCredentialRequestOptions(optionsPayload.publicKey);
          const assertion = await navigator.credentials.get({ publicKey });

          if (
            !(assertion instanceof PublicKeyCredential) ||
            !(assertion.response instanceof AuthenticatorAssertionResponse)
          ) {
            showFeedback(container, 'Vom Geraet wurde keine gueltige Passkey-Bestaetigung geliefert.');
            return;
          }

          const serialized = serializeAssertionCredential({
            id: assertion.id,
            rawId: assertion.rawId,
            type: assertion.type,
            response: assertion.response,
          });

          const verifyBody: Record<string, unknown> = {
            credential: serialized,
          };

          const returnTo = container.dataset.passkeyReturnTo ?? '';
          if (returnTo !== '') {
            verifyBody.return_to = returnTo;
          }

          const verifyPayload = await postPasskeyJson<PasskeyVerifyApiResponse>(verifyUrl, csrfToken, verifyBody);

          if (!verifyPayload.ok) {
            showFeedback(container, verifyPayload.message ?? 'Die Passkey-Bestaetigung ist fehlgeschlagen.');
            return;
          }

          const targetUrl =
            typeof verifyPayload.redirectUrl === 'string' && verifyPayload.redirectUrl.startsWith('/')
              ? verifyPayload.redirectUrl
              : '/dashboard';
          window.location.assign(targetUrl);
        } catch (error) {
          showFeedback(container, formatWebAuthnError(error));
        } finally {
          triggerButton.disabled = false;
        }
      })();
    });
  }
}

export function initPasskeys(): void {
  initPasskeyRegistration();
  initPasskeyAuthentication();
}
