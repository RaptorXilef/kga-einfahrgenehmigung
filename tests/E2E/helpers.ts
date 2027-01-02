import { createHmac } from 'node:crypto';
import { readFileSync } from 'node:fs';
import path from 'node:path';
import AxeBuilder from '@axe-core/playwright';
import { type BrowserContext, expect, type Page } from '@playwright/test';

export type ThemePreference = 'system' | 'light' | 'dark';

interface AdminFixtureAccount {
  email: string;
  password: string;
  totpSecret: string;
}

export interface E2eFixture {
  adminEmail: string;
  adminPassword: string;
  adminTotpSecret: string;
  adminRecoveryCodes: string[];
  adminAccounts: {
    light: AdminFixtureAccount;
    dark: AdminFixtureAccount;
    mobile: AdminFixtureAccount;
    passkey: AdminFixtureAccount;
    permits: AdminFixtureAccount;
    finance: AdminFixtureAccount;
    emailTemplates: AdminFixtureAccount;
  };
  permits: {
    activePkwId: string;
    activePkwCode: string;
    activePkwPlate: string;
    sharedPlot: string;
    sharingCode: string;
    suspendedCode: string;
    suspendedPlate: string;
  };
  finance: {
    rollover2026Code: string;
    rollover2027Code: string;
    overduePermitId: string;
    overduePermitCode: string;
  };
  history: {
    applicantEmail: string;
    permitCode: string;
    selfServiceToken: string;
    axeLightToken: string;
    axeDarkToken: string;
    mobileToken: string;
  };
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
const BASE32_ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

function decodeBase32(input: string): Buffer {
  const clean = input
    .toUpperCase()
    .replace(/[\s-]+/g, '')
    .replace(/=+$/g, '');
  const bytes: number[] = [];
  let buffer = 0;
  let bitsLeft = 0;

  for (const char of clean) {
    const val = BASE32_ALPHABET.indexOf(char);
    if (val < 0) {
      throw new Error(`Invalid Base32 character: ${char}`);
    }
    buffer = (buffer << 5) | val;
    bitsLeft += 5;
    if (bitsLeft >= 8) {
      bitsLeft -= 8;
      bytes.push((buffer >> bitsLeft) & 0xff);
    }
  }

  return Buffer.from(bytes);
}

function generateTotpCode(base32Secret: string, timestampMs = Date.now()): string {
  const key = decodeBase32(base32Secret);
  const slice = Math.floor(timestampMs / 1000 / 30);
  const counter = Buffer.alloc(8);
  counter.writeUInt32BE(Math.floor(slice / 0x1_0000_0000), 0);
  counter.writeUInt32BE(slice >>> 0, 4);

  const hmac = createHmac('sha1', key).update(counter).digest();
  const offset = (hmac[hmac.length - 1] ?? 0) & 0x0f;
  const binary =
    (((hmac[offset] ?? 0) & 0x7f) << 24) |
    (((hmac[offset + 1] ?? 0) & 0xff) << 16) |
    (((hmac[offset + 2] ?? 0) & 0xff) << 8) |
    ((hmac[offset + 3] ?? 0) & 0xff);

  return String(binary % 1_000_000).padStart(6, '0');
}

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

export async function submitPasswordLogin(page: Page, email: string, password: string): Promise<void> {
  await page.goto('/login');
  await page.locator('#login-identifier').fill(email);
  await page.locator('#login-password').fill(password);
  await Promise.all([
    page.waitForURL((url) => !url.pathname.endsWith('/login')),
    page.locator('form[action="/login"] button[type="submit"]').click(),
  ]);
  await expect(page.locator('html')).toHaveAttribute('data-app-ready', 'true');
}

export async function completeTotpChallenge(page: Page, totpSecret: string): Promise<void> {
  const code = generateTotpCode(totpSecret);
  await page.locator('#totp-code').fill(code);
  await Promise.all([
    page.waitForURL((url) => !url.pathname.endsWith('/login/2fa')),
    page.locator('form[action="/login/2fa"]').first().locator('button[type="submit"]').click(),
  ]);
  await expect(page.locator('html')).toHaveAttribute('data-app-ready', 'true');
}

export async function loginAs(page: Page, email: string, password: string, totpSecret?: string): Promise<void> {
  await submitPasswordLogin(page, email, password);

  if (new URL(page.url()).pathname === '/login/2fa') {
    if (!totpSecret) {
      throw new Error(`Account ${email} requires TOTP 2FA on /login/2fa, but no totpSecret was supplied.`);
    }
    await completeTotpChallenge(page, totpSecret);
  }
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
