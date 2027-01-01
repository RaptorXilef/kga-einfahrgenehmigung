export const SIDEBAR_COOKIE_NAME = 'app_sidebar_collapsed';
const COOKIE_MAX_AGE_SECONDS = 31_536_000;

export function buildSidebarCollapsedCookie(collapsed: boolean): string {
  return `${SIDEBAR_COOKIE_NAME}=${collapsed ? '1' : '0'}; Path=/; Max-Age=${COOKIE_MAX_AGE_SECONDS}; SameSite=Lax`;
}

export function parseSidebarCollapsedState(raw: string | undefined): boolean {
  return raw === '1' || raw === 'true';
}

export function initAppShell(): void {
  const shell = document.querySelector<HTMLElement>('[data-app-shell]');
  const sidebar = document.getElementById('app-sidebar');
  const backdrop = document.querySelector<HTMLElement>('[data-sidebar-backdrop]');
  const collapseToggle = document.querySelector<HTMLButtonElement>('[data-sidebar-collapse-toggle]');
  const mobileToggle = document.querySelector<HTMLButtonElement>('[data-sidebar-mobile-toggle]');
  const mobileClose = document.querySelector<HTMLButtonElement>('[data-sidebar-close]');

  if (shell) {
    const setDrawerOpen = (open: boolean, returnFocus: boolean): void => {
      shell.dataset.sidebarOpen = open ? 'true' : 'false';
      if (backdrop) {
        backdrop.hidden = !open;
      }
      if (mobileToggle) {
        mobileToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      }
      if (open && mobileClose) {
        mobileClose.focus();
      } else if (!open && returnFocus && mobileToggle) {
        mobileToggle.focus();
      }
    };

    collapseToggle?.addEventListener('click', () => {
      const nextCollapsed = !parseSidebarCollapsedState(shell.dataset.sidebarCollapsed);
      shell.dataset.sidebarCollapsed = nextCollapsed ? 'true' : 'false';
      collapseToggle.setAttribute('aria-expanded', nextCollapsed ? 'false' : 'true');
      // biome-ignore lint/suspicious/noDocumentCookie: Synchronous SSR cookie persistence across all browsers including non-HTTPS local setups.
      document.cookie = buildSidebarCollapsedCookie(nextCollapsed);
    });

    mobileToggle?.addEventListener('click', () => {
      const isOpen = shell.dataset.sidebarOpen === 'true';
      setDrawerOpen(!isOpen, false);
    });

    mobileClose?.addEventListener('click', () => {
      setDrawerOpen(false, true);
    });

    backdrop?.addEventListener('click', () => {
      setDrawerOpen(false, true);
    });

    if (sidebar) {
      for (const link of sidebar.querySelectorAll<HTMLAnchorElement>('a[href]')) {
        link.addEventListener('click', () => {
          if (shell.dataset.sidebarOpen === 'true') {
            setDrawerOpen(false, false);
          }
        });
      }
    }

    document.addEventListener('keydown', (event: KeyboardEvent) => {
      if (event.key === 'Escape' && shell.dataset.sidebarOpen === 'true') {
        setDrawerOpen(false, true);
      }
    });
  }

  for (const closeButton of document.querySelectorAll<HTMLButtonElement>('[data-dialog-close]')) {
    closeButton.addEventListener('click', () => {
      const dialog = closeButton.closest('dialog');
      if (dialog instanceof HTMLDialogElement && dialog.open) {
        dialog.close();
      }
    });
  }
}
