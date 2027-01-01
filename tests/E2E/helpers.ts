import { readFileSync } from 'node:fs';
import path from 'node:path';
import AxeBuilder from '@axe-core/playwright';
import { type BrowserContext, expect, type Page } from '@playwright/test';

export type ThemePreference = 'system' | 'light' | 'dark';

interface E2eFixture {
  adminEmail: string;
  adminPassword: string;
  userEmail: string;
  userPassword: string;
}

interface CspViolationRecord {
  violatedDirective: string;
  effectiveDirective: string;
  blockedURI: string;
  sourceFile: string;
  lineNumber: number;
}

interface WindowWithCspViolations extends Window {
  __e2eCspViolations?: CspViolationRecord[];
}

interface ZeroErrorGuard {
  assertZeroErrors: () => Promise<void>;
}

const BASE_URL = 'http://127.0.0.1:8089';
const THEME_COOKIE_NAME = 'app_theme';

export function loadFixture<T = E2eFixture>(): T {
  const fixturePath = path.resolve(process.cwd(), 'var/e2e/fixture.json');
  const raw = readFileSync(fixturePath, 'utf8');
  return JSON.parse(raw) as T;
}

export async function attachZeroErrorGuards(page: Page): Promise<ZeroErrorGuard> {
  const pageErrors: string[] = [];
  const consoleErrors: string[] = [];

  await page.addInitScript(() => {
    const win = window as WindowWithCspViolations;
    win.__e2eCspViolations = [];
    document.addEventListener('securitypolicyviolation', (event: SecurityPolicyViolationEvent) => {
      win.__e2eCspViolations?.push({
        violatedDirective: event.violatedDirective,
        effectiveDirective: event.effectiveDirective,
        blockedURI: event.blockedURI,
        sourceFile: event.sourceFile,
        lineNumber: event.lineNumber,
      });
    });
  });

  page.on('pageerror', (error: Error) => {
    pageErrors.push(error.message);
  });

  page.on('console', (message) => {
    if (message.type() === 'error') {
      consoleErrors.push(message.text());
    }
  });

  return {
    assertZeroErrors: async (): Promise<void> => {
      let cspViolations: CspViolationRecord[] = [];
      if (!page.isClosed()) {
        cspViolations = await page.evaluate(() => {
          const win = window as WindowWithCspViolations;
          return win.__e2eCspViolations ?? [];
        });
      }

      expect(pageErrors, `Unexpected uncaught pageerror(s): ${pageErrors.join(' | ')}`).toEqual([]);
      expect(consoleErrors, `Unexpected console.error(s): ${consoleErrors.join(' | ')}`).toEqual([]);
      expect(cspViolations, `Unexpected CSP securitypolicyviolation(s): ${JSON.stringify(cspViolations)}`).toEqual([]);
    },
  };
}

export async function loginAs(page: Page, email: string, password: string): Promise<void> {
  await page.goto('/login');
  await page.locator('#login-identifier').fill(email);
  await page.locator('#login-password').fill(password);
  await Promise.all([
    page.waitForURL((url) => !url.pathname.endsWith('/login')),
    page.locator('form[action="/login"] button[type="submit"]').click(),
  ]);
  await expect(page.locator('html')).toHaveAttribute('data-app-ready', 'true');
}

export async function setThemeCookie(context: BrowserContext, theme: ThemePreference): Promise<void> {
  await context.addCookies([
    {
      name: THEME_COOKIE_NAME,
      value: theme,
      url: BASE_URL,
      sameSite: 'Lax',
    },
  ]);
}

export async function assertNoHorizontalOverflow(page: Page, label: string): Promise<void> {
  const metrics = await page.evaluate(() => {
    const innerWidth = window.innerWidth;
    const scrollWidth = document.documentElement.scrollWidth;
    const offenders: string[] = [];

    if (scrollWidth > innerWidth) {
      const hasScrollOrHideAncestor = (el: HTMLElement): boolean => {
        let parent = el.parentElement;
        while (parent && parent !== document.body && parent !== document.documentElement) {
          const overflowX = window.getComputedStyle(parent).overflowX;
          if (overflowX === 'auto' || overflowX === 'scroll' || overflowX === 'hidden') {
            return true;
          }
          parent = parent.parentElement;
        }
        return false;
      };

      const candidates: Array<{ label: string; right: number }> = [];
      const elements = document.querySelectorAll<HTMLElement>('body *');
      for (const el of elements) {
        const style = window.getComputedStyle(el);
        if (style.display === 'none' || style.visibility === 'hidden') {
          continue;
        }
        if (hasScrollOrHideAncestor(el)) {
          continue;
        }
        const rect = el.getBoundingClientRect();
        if (rect.width > 0 && rect.right > innerWidth + 1) {
          const idPart = el.id ? `#${el.id}` : '';
          const classPart =
            typeof el.className === 'string' && el.className.trim() !== ''
              ? `.${el.className.trim().split(/\s+/).slice(0, 2).join('.')}`
              : '';
          candidates.push({
            label: `${el.tagName.toLowerCase()}${idPart}${classPart} (right=${Math.round(rect.right)}px, w=${Math.round(rect.width)}px, sw=${el.scrollWidth}px)`,
            right: rect.right,
          });
        }
      }
      candidates.sort((a, b) => b.right - a.right);
      for (const item of candidates.slice(0, 8)) {
        offenders.push(item.label);
      }
    }

    return { innerWidth, scrollWidth, offenders };
  });

  expect(
    metrics.scrollWidth,
    `Horizontal overflow on ${label}: scrollWidth=${metrics.scrollWidth}px > innerWidth=${metrics.innerWidth}px. Offenders: ${metrics.offenders.join(', ')}`
  ).toBeLessThanOrEqual(metrics.innerWidth);
}

export async function runAxeAudit(page: Page, label: string): Promise<void> {
  const results = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa']).analyze();

  const formatted = results.violations.map((violation) => {
    const firstNode = violation.nodes[0];
    const target = firstNode ? firstNode.target.join(' ') : '(unknown)';
    const summary = firstNode?.failureSummary?.replace(/\s+/g, ' ').trim() ?? violation.help;
    return `[${label}] ${violation.id} (${violation.impact ?? 'unknown'}): ${violation.help} | target=${target} | ${summary}`;
  });

  expect(formatted, formatted.join('\n')).toEqual([]);
}
