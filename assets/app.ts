import './styles/tokens.css';
import './styles/app.css';
import './styles/print.css';

import { initSectionTabs } from './ui/section-tabs.ts';
import { initTableRowDialogs } from './ui/table-row-dialogs.ts';
import { initUnsavedChangesGuard } from './ui/unsaved-changes.ts';

function bootApplication(): void {
  initSectionTabs();
  initTableRowDialogs();
  initUnsavedChangesGuard();
  document.documentElement.dataset.appReady = 'true';
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', bootApplication, { once: true });
} else {
  bootApplication();
}
