import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { SESSION_EXPIRED_MESSAGE, SessionExpiredError } from '../../assets/ui/json-response.ts';
import {
  arrayBufferToBase64Url,
  base64UrlToUint8Array,
  formatWebAuthnError,
  isWebAuthnSupported,
  serializeAssertionCredential,
  serializeAttestationCredential,
  toPublicKeyCredentialCreationOptions,
  toPublicKeyCredentialRequestOptions,
} from '../../assets/ui/passkeys.ts';

describe('passkeys WebAuthn helpers', () => {
  it('round-trips Base64URL encoding and decoding including URL-safe characters and binary bytes', () => {
    const original = new Uint8Array([0, 1, 2, 62, 63, 127, 128, 251, 252, 253, 254, 255]);
    const encoded = arrayBufferToBase64Url(original);

    assert.equal(encoded.includes('+'), false);
    assert.equal(encoded.includes('/'), false);
    assert.equal(encoded.includes('='), false);

    const decoded = base64UrlToUint8Array(encoded);
    assert.deepEqual(Array.from(decoded), Array.from(original));
  });

  it('encodes ArrayBuffer slices and rejects invalid Base64URL strings', () => {
    const buffer = new Uint8Array([10, 20, 30, 40, 50]).buffer;
    const view = new Uint8Array(buffer, 1, 3);
    const encoded = arrayBufferToBase64Url(view);
    assert.deepEqual(Array.from(base64UrlToUint8Array(encoded)), [20, 30, 40]);

    assert.throws(() => base64UrlToUint8Array(''), /Ungueltige Base64URL/);
    assert.throws(() => base64UrlToUint8Array('not valid!@#'), /Ungueltige Base64URL/);
  });

  it('detects WebAuthn browser support accurately', () => {
    const noop = () => undefined;
    assert.equal(
      isWebAuthnSupported({
        isSecureContext: true,
        PublicKeyCredential: noop,
        navigator: { credentials: { create: noop, get: noop } },
      }),
      true
    );

    assert.equal(
      isWebAuthnSupported({
        isSecureContext: false,
        PublicKeyCredential: noop,
        navigator: { credentials: { create: noop, get: noop } },
      }),
      false
    );

    assert.equal(
      isWebAuthnSupported({
        isSecureContext: true,
        navigator: { credentials: { create: noop, get: noop } },
      }),
      false
    );

    assert.equal(
      isWebAuthnSupported({
        isSecureContext: true,
        PublicKeyCredential: noop,
        navigator: { credentials: { create: noop } },
      }),
      false
    );
  });

  it('maps JSON registration options into PublicKeyCredentialCreationOptions with Uint8Array buffers', () => {
    const challenge = arrayBufferToBase64Url(new Uint8Array([1, 2, 3, 4]));
    const userId = arrayBufferToBase64Url(new TextEncoder().encode('user-uuid-123'));
    const excludedId = arrayBufferToBase64Url(new Uint8Array([9, 8, 7]));

    const mapped = toPublicKeyCredentialCreationOptions({
      rp: { id: 'localhost', name: 'KGA Einfahrgenehmigung' },
      user: { id: userId, name: 'admin', displayName: 'admin@example.test' },
      challenge,
      pubKeyCredParams: [
        { type: 'public-key', alg: -7 },
        { type: 'public-key', alg: -257 },
      ],
      timeout: 60000,
      excludeCredentials: [{ id: excludedId, type: 'public-key', transports: ['internal'] }],
      authenticatorSelection: { residentKey: 'preferred', userVerification: 'required' },
      attestation: 'none',
    });

    assert.deepEqual(mapped.rp, { id: 'localhost', name: 'KGA Einfahrgenehmigung' });
    assert.deepEqual(Array.from(new Uint8Array(mapped.challenge as ArrayBuffer)), [1, 2, 3, 4]);
    assert.equal(new TextDecoder().decode(mapped.user.id as ArrayBuffer), 'user-uuid-123');
    assert.equal(mapped.excludeCredentials?.length, 1);
    assert.deepEqual(Array.from(new Uint8Array(mapped.excludeCredentials?.[0]?.id as ArrayBuffer)), [9, 8, 7]);
    assert.deepEqual(mapped.excludeCredentials?.[0]?.transports, ['internal']);
    assert.equal(mapped.timeout, 60000);
    assert.equal(mapped.attestation, 'none');
  });

  it('maps JSON request options into PublicKeyCredentialRequestOptions with Uint8Array buffers', () => {
    const challenge = arrayBufferToBase64Url(new Uint8Array([11, 22, 33]));
    const allowedId = arrayBufferToBase64Url(new Uint8Array([44, 55, 66]));

    const mapped = toPublicKeyCredentialRequestOptions({
      challenge,
      rpId: 'localhost',
      timeout: 45000,
      userVerification: 'required',
      allowCredentials: [{ id: allowedId, type: 'public-key', transports: ['usb'] }],
    });

    assert.deepEqual(Array.from(new Uint8Array(mapped.challenge as ArrayBuffer)), [11, 22, 33]);
    assert.equal(mapped.rpId, 'localhost');
    assert.equal(mapped.timeout, 45000);
    assert.equal(mapped.userVerification, 'required');
    assert.equal(mapped.allowCredentials?.length, 1);
    assert.deepEqual(Array.from(new Uint8Array(mapped.allowCredentials?.[0]?.id as ArrayBuffer)), [44, 55, 66]);
  });

  it('serializes attestation and assertion credentials cleanly for webauthn-lib', () => {
    const rawId = new Uint8Array([5, 6, 7, 8]);
    const clientData = new Uint8Array([123, 125]);
    const attestationObject = new Uint8Array([161, 1, 2]);

    const attestation = serializeAttestationCredential({
      id: arrayBufferToBase64Url(rawId),
      rawId: rawId.buffer,
      type: 'public-key',
      response: {
        clientDataJSON: clientData.buffer,
        attestationObject: attestationObject.buffer,
        getTransports: () => ['internal'],
      },
    });

    assert.equal(attestation.id, arrayBufferToBase64Url(rawId));
    assert.equal(attestation.rawId, arrayBufferToBase64Url(rawId));
    assert.equal(attestation.type, 'public-key');
    assert.equal(attestation.response.clientDataJSON, arrayBufferToBase64Url(clientData));
    assert.equal(attestation.response.attestationObject, arrayBufferToBase64Url(attestationObject));
    assert.deepEqual(attestation.response.transports, ['internal']);

    const authData = new Uint8Array([10, 11, 12]);
    const signature = new Uint8Array([20, 21, 22]);
    const userHandle = new TextEncoder().encode('user-123');

    const assertionWithHandle = serializeAssertionCredential({
      id: arrayBufferToBase64Url(rawId),
      rawId: rawId.buffer,
      type: 'public-key',
      response: {
        clientDataJSON: clientData.buffer,
        authenticatorData: authData.buffer,
        signature: signature.buffer,
        userHandle: userHandle.buffer,
      },
    });

    assert.equal(assertionWithHandle.response.authenticatorData, arrayBufferToBase64Url(authData));
    assert.equal(assertionWithHandle.response.signature, arrayBufferToBase64Url(signature));
    assert.equal(assertionWithHandle.response.userHandle, arrayBufferToBase64Url(userHandle));

    const assertionWithoutHandle = serializeAssertionCredential({
      id: arrayBufferToBase64Url(rawId),
      rawId: rawId.buffer,
      type: 'public-key',
      response: {
        clientDataJSON: clientData.buffer,
        authenticatorData: authData.buffer,
        signature: signature.buffer,
        userHandle: null,
      },
    });
    assert.equal(assertionWithoutHandle.response.userHandle, null);
  });

  it('formats WebAuthn DOMExceptions and SessionExpiredError into plain-German messages', () => {
    const notAllowed = new Error('cancelled');
    notAllowed.name = 'NotAllowedError';
    assert.equal(formatWebAuthnError(notAllowed), 'Passkey-Vorgang abgebrochen oder Zeit ueberschritten.');

    const invalidState = new Error('duplicate');
    invalidState.name = 'InvalidStateError';
    assert.equal(formatWebAuthnError(invalidState), 'Dieser Passkey ist fuer Ihr Konto bereits registriert.');

    const securityErr = new Error('origin');
    securityErr.name = 'SecurityError';
    assert.equal(
      formatWebAuthnError(securityErr),
      'Passkeys erfordern eine sichere Verbindung (HTTPS oder localhost).'
    );

    const notSupported = new Error('unsupported');
    notSupported.name = 'NotSupportedError';
    assert.equal(formatWebAuthnError(notSupported), 'Ihr Geraet oder Browser unterstuetzt diesen Passkey-Typ nicht.');

    assert.equal(formatWebAuthnError(new SessionExpiredError()), SESSION_EXPIRED_MESSAGE);
    assert.equal(
      formatWebAuthnError('unexpected'),
      'Der Passkey-Vorgang konnte nicht abgeschlossen werden. Bitte versuchen Sie es erneut.'
    );
  });
});
