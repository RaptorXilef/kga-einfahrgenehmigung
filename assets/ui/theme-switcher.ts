export type ThemeChoice = 'light' | 'dark' | 'system';

export const THEME_COOKIE_NAME = 'app_theme';
const COOKIE_MAX_AGE_SECONDS = 31_536_000;

export function normalizeThemeChoice(value: string | undefined): ThemeChoice {
  if (value === 'light' || value === 'dark' || value === 'system') {
    return value;
  }
  return 'system';
}

export function buildThemeCookie(choice: ThemeChoice): string {
  return `${THEME_COOKIE_NAME}=${choice}; Path=/; Max-Age=${COOKIE_MAX_AGE_SECONDS}; SameSite=Lax`;
}

export function initThemeSwitcher(): void {
  const switchers = document.querySelectorAll<HTMLElement>('[data-theme-switcher]');
  if (switchers.length === 0) {
    return;
  }

  const syncButtons = (active: ThemeChoice): void => {
    for (const button of document.querySelectorAll<HTMLButtonElement>('[data-theme-choice]')) {
      const isSelected = button.dataset.themeChoice === active;
      button.classList.toggle('is-active', isSelected);
      button.setAttribute('aria-pressed', isSelected ? 'true' : 'false');
    }
  };

  for (const button of document.querySelectorAll<HTMLButtonElement>('[data-theme-choice]')) {
    button.addEventListener('click', () => {
      const choice = normalizeThemeChoice(button.dataset.themeChoice);
      document.documentElement.dataset.theme = choice;
      // biome-ignore lint/suspicious/noDocumentCookie: Synchronous SSR theme cookie persistence across all browsers including non-HTTPS local setups.
      document.cookie = buildThemeCookie(choice);
      syncButtons(choice);
    });
  }
}
