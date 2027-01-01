export function initPasswordToggles(): void {
  const buttons = document.querySelectorAll<HTMLButtonElement>('[data-password-toggle]');
  for (const button of buttons) {
    const targetId = button.dataset.passwordToggle;
    if (!targetId) {
      continue;
    }

    const input = document.getElementById(targetId);
    if (!(input instanceof HTMLInputElement)) {
      continue;
    }

    button.addEventListener('click', () => {
      const isCurrentlyHidden = input.type === 'password';
      input.type = isCurrentlyHidden ? 'text' : 'password';
      button.setAttribute('aria-pressed', isCurrentlyHidden ? 'true' : 'false');
      button.setAttribute('aria-label', isCurrentlyHidden ? 'Passwort verbergen' : 'Passwort anzeigen');
      button.textContent = isCurrentlyHidden ? 'Verbergen' : 'Anzeigen';
    });
  }
}
