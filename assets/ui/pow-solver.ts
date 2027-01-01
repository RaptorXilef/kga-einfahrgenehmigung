const textEncoder = new TextEncoder();

export function countLeadingZeroBits(bytes: Uint8Array): number {
  let zeroBits = 0;

  for (const byte of bytes) {
    if (byte === 0) {
      zeroBits += 8;
      continue;
    }

    for (let bit = 7; bit >= 0; bit -= 1) {
      if ((byte & (1 << bit)) !== 0) {
        return zeroBits;
      }
      zeroBits += 1;
    }
  }

  return zeroBits;
}

export async function solveProofOfWork(salt: string, difficulty: number, maxIterations = 2_000_000): Promise<string> {
  if (difficulty < 1 || difficulty > 24) {
    throw new RangeError('Proof-of-work difficulty must be between 1 and 24.');
  }

  const subtle = globalThis.crypto?.subtle;
  if (!subtle) {
    throw new Error('Web Crypto API is not available in this browser context.');
  }

  for (let nonce = 0; nonce < maxIterations; nonce += 1) {
    const candidate = String(nonce);
    const data = textEncoder.encode(`${salt}:${candidate}`);
    const digestBuffer = await subtle.digest('SHA-256', data);
    const digestBytes = new Uint8Array(digestBuffer);

    if (countLeadingZeroBits(digestBytes) >= difficulty) {
      return candidate;
    }

    if (nonce > 0 && nonce % 250 === 0) {
      await new Promise<void>((resolve) => {
        setTimeout(resolve, 0);
      });
    }
  }

  throw new Error('Proof-of-work challenge could not be solved within iteration limit.');
}

export function initPowSolver(root: ParentNode = document): void {
  const forms = root.querySelectorAll<HTMLFormElement>('form[data-permit-apply-form][data-pow-enabled="true"]');

  for (const form of forms) {
    const salt = form.dataset.powSalt ?? '';
    const difficulty = Number.parseInt(form.dataset.powDifficulty ?? '0', 10);
    const nonceInput = form.querySelector<HTMLInputElement>('[data-pow-nonce-input]');
    const statusEl = form.querySelector<HTMLElement>('[data-pow-status]');
    const submitBtn = form.querySelector<HTMLButtonElement>('[data-permit-submit-btn]');

    if (salt === '' || !Number.isInteger(difficulty) || difficulty < 1 || !nonceInput) {
      continue;
    }

    if (nonceInput.value.trim() !== '') {
      if (statusEl) {
        statusEl.textContent = 'Sicherheitspruefung abgeschlossen.';
      }
      continue;
    }

    if (submitBtn) {
      submitBtn.disabled = true;
    }
    if (statusEl) {
      statusEl.textContent = 'Sicherheitspruefung laeuft...';
    }

    void solveProofOfWork(salt, difficulty)
      .then((nonce) => {
        nonceInput.value = nonce;
        if (submitBtn) {
          submitBtn.disabled = false;
        }
        if (statusEl) {
          statusEl.textContent = 'Sicherheitspruefung erfolgreich abgeschlossen.';
        }
      })
      .catch(() => {
        if (submitBtn) {
          submitBtn.disabled = false;
        }
        if (statusEl) {
          statusEl.textContent =
            'Sicherheitspruefung konnte nicht automatisch abgeschlossen werden. Bitte laden Sie die Seite neu.';
        }
      });
  }
}
