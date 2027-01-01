import './styles/tokens.css';
import './styles/app.css';
import './styles/print.css';

import { initAppShell } from './ui/app-shell.ts';
import { initInfoTips } from './ui/info-tip.ts';
import { initPasskeys } from './ui/passkeys.ts';
import { initPasswordToggles } from './ui/password-toggle.ts';
import { initPermitApplyForm } from './ui/permit-apply.ts';
import { initPowSolver } from './ui/pow-solver.ts';
import { initSectionTabs } from './ui/section-tabs.ts';
import { initSessionIdleGuard } from './ui/session-idle.ts';
import { initTableRowDialogs } from './ui/table-row-dialogs.ts';
import { initThemeSwitcher } from './ui/theme-switcher.ts';
import { initUnsavedChangesGuard } from './ui/unsaved-changes.ts';
import { initVoucherForm } from './ui/voucher-form.ts';

function bootApplication(): void {
  initAppShell();
  initThemeSwitcher();
  initPasswordToggles();
  initInfoTips();
  initSectionTabs();
  initTableRowDialogs();
  initUnsavedChangesGuard();
  initSessionIdleGuard();
  initPasskeys();
  initPermitApplyForm();
  initPowSolver();
  initVoucherForm();
  document.documentElement.dataset.appReady = 'true';
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', bootApplication, { once: true });
} else {
  bootApplication();
}
