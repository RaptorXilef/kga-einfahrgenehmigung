import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import {
  buildSidebarCollapsedCookie,
  parseSidebarCollapsedState,
  SIDEBAR_COOKIE_NAME,
} from '../../assets/ui/app-shell.ts';
import { buildThemeCookie, normalizeThemeChoice, THEME_COOKIE_NAME } from '../../assets/ui/theme-switcher.ts';

describe('app-shell and theme-switcher pure helpers', () => {
  it('parses and serializes sidebar collapsed state cookies safely', () => {
    assert.equal(SIDEBAR_COOKIE_NAME, 'app_sidebar_collapsed');
    assert.equal(parseSidebarCollapsedState('1'), true);
    assert.equal(parseSidebarCollapsedState('true'), true);
    assert.equal(parseSidebarCollapsedState('0'), false);
    assert.equal(parseSidebarCollapsedState('false'), false);
    assert.equal(parseSidebarCollapsedState(undefined), false);

    assert.equal(buildSidebarCollapsedCookie(true), 'app_sidebar_collapsed=1; Path=/; Max-Age=31536000; SameSite=Lax');
    assert.equal(buildSidebarCollapsedCookie(false), 'app_sidebar_collapsed=0; Path=/; Max-Age=31536000; SameSite=Lax');
  });

  it('validates and serializes theme preference cookies safely', () => {
    assert.equal(THEME_COOKIE_NAME, 'app_theme');
    assert.equal(normalizeThemeChoice('light'), 'light');
    assert.equal(normalizeThemeChoice('dark'), 'dark');
    assert.equal(normalizeThemeChoice('system'), 'system');
    assert.equal(normalizeThemeChoice('invalid'), 'system');
    assert.equal(normalizeThemeChoice(undefined), 'system');

    assert.equal(buildThemeCookie('dark'), 'app_theme=dark; Path=/; Max-Age=31536000; SameSite=Lax');
    assert.equal(buildThemeCookie('light'), 'app_theme=light; Path=/; Max-Age=31536000; SameSite=Lax');
  });
});
