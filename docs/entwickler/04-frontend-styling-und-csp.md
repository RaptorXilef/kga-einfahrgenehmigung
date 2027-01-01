# 04 - Frontend, Styling, Barrierefreiheit und CSP

Das Frontend nutzt **Vite 8** (`pentatrion/vite-bundle`, `vite-plugin-symfony`), **striktes TypeScript** (`strict: true`, `erasableSyntaxOnly: true`, kein `any`, kein Framework) und **natives CSS** unter `assets/styles/`.

## Variante-A App-Shell (Einklappbare Seitenleiste)

Das interne Anwendungslayout liegt in `templates/layout/app.html.twig` und erweitert `templates/base.html.twig`.

- **Struktur:**
  - Wurzelcontainer `.app-shell` mit `data-app-shell`, `data-sidebar-collapsed="true|false"` und `data-sidebar-open="true|false"`.
  - Linke Seitenleiste `#app-sidebar` (`aria-label="Hauptnavigation"`): Markenkopf, gruppierte Navigationslinks (`Uebersicht`, `Verwaltung` nur bei passender Berechtigung) und Fussbereich (`Sicherheit & 2FA`, `Mein Profil`).
  - Mobiler Hintergrund-Backdrop (`[data-sidebar-backdrop]`).
  - Kopfbereich `.app-topbar`: Mobil-Menue-Toggle, Desktop-Collapse-Toggle, Bereichstitel, Theme-Umschalter (`Hell` / `Dunkel` / `Auto`), Benutzer-Badge (Avatar, Benutzername, Rollenname) und CSRF-geschuetztes `POST /logout`-Formular.
  - Hauptinhalt `<main id="main-content" class="app-content">` mit Flash-Meldungen (`templates/_partials/_flashes.html.twig`).
- **SSR-Persistenz ohne Flackern:**
  - `templates/base.html.twig` liest das Cookie `app_theme` (`light`, `dark`, `system`; Standard `system`) serverseitig und setzt `<html lang="de" data-theme="{{ active_theme }}">`.
  - `templates/layout/app.html.twig` liest das Cookie `app_sidebar_collapsed` (`1`/`0`) serverseitig fuer `data-sidebar-collapsed`.

## Natives CSS, Tokens & Design-Regeln

- **Kaskaden-Layer:** `@layer base, layout, components, modals;` in `assets/styles/app.css`.
- **Farbsystem:** Alle Farben und Design-Tokens stammen ausschliesslich aus `assets/styles/tokens.css` (**0 hartcodierte Hex-Farben** ausserhalb `tokens.css`, Ausnahme dokumentierte Print-Resets in `print.css`). Pruefung via `composer check-css-tokens`.
- **0 `!important`** und keine absteigende Spezifitaet.
- **PDF-Abgrenzung:** `src/Reporting/Infrastructure/Pdf/pdf-document.css` bleibt separates reines CSS 2.1 (ohne `var()`, `color-mix()` oder `@layer`).

## Barrierefreiheit (WCAG 2.1 AA) & Responsive (`360px`)

- **Light & Dark Mode:** Automatisierte Pruefung durch `tests/E2E/accessibility-axe.spec.ts` (Textkontrast `>= 4,5:1`, Grenzen/UI-Kontrast SC 1.4.11 `>= 3,0:1`).
- **`360px` Zero Overflow:** Automatisiert geprueft durch `tests/E2E/mobile-overflow.spec.ts`. Tabellen nutzen `.responsive-table` mit `data-label`-Attributen fuer die Kartenansicht auf schmalen Viewports.
- **Touch-Targets:** Interaktive Elemente (Buttons, Toggles, Icon-Schaltflaechen) sind fuer Maus, Tastatur und Touch (`>= 44px`) ausgelegt.
- **`label-content-name-mismatch` (WCAG SC 2.5.3):**
  - Sichtbarer Text eines Buttons/Links muss im zugaenglichen Namen enthalten sein.
  - Wenn ein zusaetzlicher Kontext noetig ist (z. B. beim Benutzer-Badge in der Topbar), wird **kein** abweichendes `aria-label` gesetzt, sondern ein `<span class="sr-only">` vorangestellt (z. B. `<span class="sr-only">Mein Profil oeffnen: </span>` gefolgt von Benutzername und Rolle).
  - Reinen Icon-Buttons (z. B. Sidebar-Toggle, Mobiles Schliessen) wird ein beschreibendes `aria-label` zusammen mit `aria-hidden="true"` auf dem Icon-SVG gegeben.
  - Umschalt-Buttons wie `Anzeigen` / `Verbergen` halten `textContent` und `aria-label` synchron.

## Strikte CSP im Frontend & Twig

- **0 Inline-Handler (`on*=`), 0 Inline-`style=`, 0 `<style>`/`<script>`-Tags.**
- **0 `|raw`** in Twig und **0 `innerHTML`** in TypeScript (DOM-Manipulation ausschliesslich ueber `textContent`, `setAttribute` und `createElement`).
- **0 `alert()` / `confirm()` / `prompt()`:** Alle Dialoge nutzen natives `<dialog class="app-dialog">` und liegen strikt **ausserhalb** von `<td>` / `<tbody>` (automatisch geprueft durch `SecurityHardeningTest`).
- **Twig-Format:** 2 Spaces Einrueckung, `{{ include(..., with_context: false) }}` (`composer twig-cs-check`).

## TypeScript-Module (`assets/ui/`)

Alle UI-Module werden zentral in `assets/app.ts` initialisiert (`bootApplication()`):

| Modul                            | Aufgabe                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                          |
| -------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `assets/ui/app-shell.ts`         | Verwaltet Desktop-Einklappen (`[data-sidebar-collapse-toggle]`, Cookie `app_sidebar_collapsed`, `Max-Age=31536000; SameSite=Lax`), mobile Menue-Schublade (`[data-sidebar-mobile-toggle]`, `[data-sidebar-close]`, Backdrop, Fokus-Rueckgabe, `Esc`-Schliessen, Auto-Schliessen bei Link-Klick) sowie generische `[data-dialog-close]`-Buttons fuer `<dialog>`.                                                                                                                                                                                                                  |
| `assets/ui/theme-switcher.ts`    | Steuert `[data-theme-switcher]` / `[data-theme-choice="light                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                     | dark       | system"]`, aktualisiert `document.documentElement.dataset.theme`, synchronisiert `is-active`+`aria-pressed`und persistiert den Zustand synchron im Cookie`app_theme`. |
| `assets/ui/password-toggle.ts`   | Schaltet Passwortfelder ueber `[data-password-toggle="<input-id>"]` zwischen `type="password"` und `type="text"` um und aktualisiert `aria-pressed`, `aria-label` und `textContent` (`Anzeigen` / `Verbergen`).                                                                                                                                                                                                                                                                                                                                                                  |
| `assets/ui/info-tip.ts`          | Steuert zugaengliche `(i)`-Hilfe-Popovers (`templates/_partials/_info_tip.html.twig`, `[data-info-tip-trigger]`, `aria-expanded`, `aria-controls`, `role="tooltip"`). Schliesst alle anderen Popovers beim Oeffnen sowie global per Klick ausserhalb oder `Esc`.                                                                                                                                                                                                                                                                                                                 |
| `assets/ui/table-row-dialogs.ts` | Befuellt wiederverwendbare `<dialog>`-Elemente ausserhalb von Tabellen ueber `data-row-dialog-target`, `data-row-action`, `data-row-csrf`, `data-row-text-*`, `data-row-field-*`, `data-row-checks-*`, `data-row-section-*`, `data-row-submit-*`. Nutzt ausschliesslich `textContent` (CSP-konform), deaktiviert ausgeblendete Formularsektionen, validiert ggf. externe Forms (`reportValidity()`), setzt Fokus ins erste editierbare Feld und gibt ihn beim Schliessen an den Ausloeser zurueck.                                                                               |
| `assets/ui/unsaved-changes.ts`   | Ueberwacht `form[data-track-unsaved]` ausserhalb von Dialogen auf ungespeicherte Aenderungen (Snapshot-Vergleich via `FormData`, ignoriert `_token`), warnt bei `beforeunload` und `section-tab:before-change` (per `<dialog data-unsaved-dialog>`) und setzt einen zeitgesteuerten Submit-Bypass (`15_000 ms`) fuer regulaere POST-Submits.                                                                                                                                                                                                                                     |
| `assets/ui/section-tabs.ts`      | Verwaltet zugaengliche Tabs/Panels inkl. `section-tab:before-change`-Event fuer `unsaved-changes.ts`.                                                                                                                                                                                                                                                                                                                                                                                                                                                                            |
| `assets/ui/json-response.ts`     | Zentrale Fetch-JSON-Auswertung (`parseJsonResponse<T>()`, `isLoginRedirectResponse()`, `SessionExpiredError`): erkennt HTTP `401`, HTML-Redirects auf `/login` und unerwartete Nicht-JSON-Antworten typsicher.                                                                                                                                                                                                                                                                                                                                                                   |
| `assets/ui/session-idle.ts`      | Clientseitiger Sliding-Idle-Timeout-Guard (`initSessionIdleGuard()`, `parseIdleSessionConfig()`, `computeIdleState()`, `computeWarningDelayMs()`, `formatRemainingSecondsLabel()`, `isSessionSyncMessage()`). Liest Serverzeit/Ablauf aus `#session-idle-dialog`, oeffnet den Warndialog mit Live-Countdown (`textContent`), fuehrt `POST /api/session/keepalive` mit `X-CSRF-Token` ueber `json-response.ts` aus und synchronisiert `keepalive` sowie `logout` (`.topbar-logout-form`, `[data-session-logout-form]`) tab-uebergreifend ueber `BroadcastChannel('kga-session')`. |
| `assets/ui/passkeys.ts`          | Strikte CSP-konforme WebAuthn-Passkey-Steuerung (`initPasskeys()`): Base64URL-/WebAuthn-Mapper (`base64UrlToUint8Array`, `arrayBufferToBase64Url`, `toPublicKeyCredentialCreationOptions`, `toPublicKeyCredentialRequestOptions`, `serializeAttestationCredential`, `serializeAssertionCredential`), Browser-Erkennung (`isWebAuthnSupported`), lokalisierte Fehleraufbereitung (`formatWebAuthnError`) sowie Fetch-Abwicklung ueber `json-response.ts` (`X-CSRF-Token`, `textContent`-Feedback) fuer `[data-passkey-register-form]` und `[data-passkey-auth="login              | two_factor | step_up"]`.                                                                                                                                                           |
| `assets/ui/permit-apply.ts`      | Steuert das oeffentliche Antragsformular (`form[data-permit-apply-form]`): Progressive Disclosure (`computeFieldVisibility()`) fuer `company`-Feld (`disabled`, wenn ausgeblendet), optionales/verpflichtendes Kfz-Kennzeichen, freies Enddatum (`valid_until`) sowie Live-`POST`-Aktualisierung gegen `/api/permit/price-preview` (`buildPricePreviewPayload()`, `X-CSRF-Token`, reine `textContent`/`createElement`-DOM-Updates).                                                                                                                                              |
| `assets/ui/pow-solver.ts`        | Selbst gehosteter WebCrypto-SHA-256 Proof-of-Work-Solver (`countLeadingZeroBits()`, `solveProofOfWork()`, `initPowSolver()`) fuer `form[data-permit-apply-form][data-pow-enabled="true"]`; gibt den Event-Loop alle 250 Iterationen frei, deaktiviert den Submit-Button waehrend der Berechnung und meldet den Status per `textContent`.                                                                                                                                                                                                                                         |

Unit-Tests fuer die App-Shell-Helfer (`buildSidebarCollapsedCookie`, `parseSidebarCollapsedState`) liegen in `tests/Frontend/app-shell.test.ts`, fuer die Idle-Timeout-/Multi-Tab-Logik in `tests/Frontend/session-idle.test.ts`, fuer die Base64URL-/WebAuthn-Passkey-Helfer in `tests/Frontend/passkeys.test.ts` sowie seit Phase 3B fuer Progressive Disclosure und Proof-of-Work in `tests/Frontend/permit-apply.test.ts` und `tests/Frontend/pow-solver.test.ts` (Biome prueft alles mit `--error-on-warnings`).

## Passkey-Dialog & Responsive Layout-Regeln (Phase 1B-2)

- **Loeschdialog (`templates/identity/account_security.html.twig`):** `<dialog id="passkey-delete-dialog" class="app-dialog">` liegt strikt **ausserhalb** von `<td>` / `<tbody>` und wird ueber `assets/ui/table-row-dialogs.ts` (`data-row-dialog-target="passkey-delete-dialog"`, `data-row-action`, `data-row-csrf`, `data-row-text-label`) mit der Passkey-Bezeichnung (`textContent`) und dem CSRF-Token befuellt.
- **Responsive Grids & Tabellen-Wrapper (`assets/styles/app.css`):**
  - `.profile-grid` nutzt `grid-template-columns: repeat(auto-fit, minmax(min(100%, 24rem), 1fr));`, sodass Karten ab `360px` Viewport-Breite ohne horizontalen Ueberlauf umbrechen.
  - `.panel-card`, `.summary-card`, `.notice-card` und `.toolbar-card` setzen `min-width: 0;`, damit innere Tabellen/Code-Elemente das CSS-Grid nicht sprengen.
  - `.table-wrap { width: 100%; overflow-x: auto; }` umschliessende Tabellen (z. B. `Registrierte Passkeys`) ermoeglichen sauberes horizontales Scrollen auf Zwischenbreiten.
  - Neue Abstandshelfer `.auth-passkey-block` und `.passkey-register-block` trennen Passkey-Aktionen optisch sauber ueber `var(--border-subtle)`.
- **Erweiterte Views (Phase 1B-2):** `login.html.twig` (`[data-passkey-auth="login"]`, Button `Mit Passkey anmelden`, zunaechst `hidden` bis `isWebAuthnSupported()`), `two_factor.html.twig` (`[data-passkey-auth="two_factor"]`, bedingtes Anzeigen von Passkey-/TOTP-/Notfall-Code-Bereichen), `step_up.html.twig` (`[data-passkey-auth="step_up"]`, Passkey als Alternative zum Passwort) und `account_security.html.twig` (Passkey-Abschnitt mit Tabelle, Registrierungsformular `#passkey-register-form` bzw. Step-Up-Link und Faktor-Status).

## Idle-Timeout-Dialog, `SessionIdleTwigExtension` & Phase-1B-1-Views

- **`SessionIdleTwigExtension` (`src/Identity/Infrastructure/Twig/SessionIdleTwigExtension.php`):** Stellt die Twig-Funktion `kga_idle_session_meta()` bereit (`{serverNowMs, expiresAtMs, warningSeconds}` aus `SessionIntegritySubscriber::getIdleExpiresAtMs()`, `ClockInterface` und `app.session_idle_warning_seconds`, mindestens `10`).
- **Globaler Warndialog (`templates/layout/app.html.twig`):** Rendert fuer angemeldete Benutzer `<dialog id="session-idle-dialog" class="app-dialog">` ausserhalb aller Tabellen mit `data-idle-*`-Attributen, Countdown `[data-session-idle-countdown]`, CSRF-geschuetztem Logout-Formular `[data-session-logout-form]` und Button `[data-session-keepalive-btn]` (`Sitzung verlaengern`).
- **QR-Code-Kontrast im Dark Mode (`assets/styles/tokens.css`):** Token `--surface-qr: #ffffff;` stellt auch im Dunkelmodus einen hellen, zuverlaessig scanbaren QR-Code-Hintergrund sicher.
- **Neue Views (Phase 1B-1):**
  - `templates/identity/two_factor.html.twig` (`/login/2fa`): 6-stelliger TOTP-Code (`inputmode="numeric"`, `autocomplete="one-time-code"`), aufklappbare `<details>`-Sektion fuer einmalige Notfall-Codes sowie `POST /logout`-Abbruch.
  - `templates/identity/account_security.html.twig` (`/account/security`): Statusuebersicht, Passwortwechsel, TOTP-Start mit PNG-Data-URI-QR-Code + 4er-gruppiertem manuellen Schluessel, Bestaetigungsformular, einmalige Anzeige frischer Notfall-Codes und Step-Up-geschuetzte Aktionen (Deaktivieren / Neu-Generieren).
  - `templates/identity/step_up.html.twig` (`/account/step-up`): Passwort-Re-Authentifizierung mit `data-password-toggle`, sanitisiertem `return_to`-Feld und Abbrechen-Link.
- **Erweiterte bestehende Views:** `login.html.twig` (Info-Banner `timeout_notice` bei `?reason=timeout`), `profile.html.twig` (Onboarding-Hinweis + Karte `Sicherheit & 2FA`), `users.html.twig` und `roles.html.twig` (Step-Up-Statusbanner mit Link auf `/account/step-up`).

## Audit-Log-Oberflaeche `/system/audit-log` (Phase 2B)

- **Template & Route:** `templates/system/audit_log.html.twig` fuer `GET /system/audit-log` (`app_system_audit_log`).
- **Bedingte Navigation (`templates/layout/app.html.twig`):** Der Navigationsbereich **System -> Protokoll** wird nur gerendert, wenn `is_granted('system.audit.view')` wahr ist (`can_view_audit`), sodass keine sichtbaren Links auf HTTP `403` fuehren.
- **Filterleiste & Fail-Closed-UX:** Formular `GET` mit `action`, `actor_type`, `actor_role_id`, `date_from`, `date_to`, `q` sowie nur bei `can_view_superadmin` sichtbarer Checkbox **"Superadmin-Eintraege einblenden"** (`include_superadmin=1`) inklusive zugaenglichem `(i)`-Tipp (`_partials/_info_tip.html.twig`, `with_context: false`).
- **CSP-konforme JSON-Vorschau (0 `|raw`, 0 Inline-JS/CSS):** Die Spalte `Details` nutzt natives `<details class="audit-details"><summary class="audit-details-summary">Kontext anzeigen</summary><pre class="audit-context-pre"><code>{{ entry.prettyContext }}</code></pre></details>`. Twig escapet den JSON-String automatisch; zum Aufklappen ist keinerlei JavaScript erforderlich.
- **Responsive Styling & WCAG 2.1 AA (`assets/styles/app.css`):** Neue rein token-basierte Klassen (`.audit-filter-toggle`, `.audit-actor-cell`, `.audit-actor-name`, `.audit-meta-row`, `.audit-target-text`, `.audit-details`, `.audit-details-summary`, `.audit-context-pre`, `.pagination`, `.pagination-meta`, `.pagination-actions`) mit `min-height: 2.75rem` Touch-Targets (`>= 44px`), `overflow-wrap: anywhere` / `word-break: break-word` und `.responsive-table`-Kartenansicht (`data-label`). Automatisch geprueft auf WCAG 2.1 AA (Light & Dark Mode) und `360px` Zero Overflow.

## Oeffentliche Layouts, Views & Dompdf-A4-Rendering (Phase 3B)

- **Oeffentliche Layouts:**
  - `templates/layout/public.html.twig`: Eigenstaendiges oeffentliches Shell-Layout (`has-public-shell`) mit Vereinskopf, Navigation (`Antrag`, `Pruefen`, `Verwaltung`), Theme-Umschalter (`Hell`/`Dunkel`/`Auto`), Flash-Meldungen und Fusszeile.
  - `templates/layout/embed.html.twig`: Schlanke Iframe-Huelle (`has-embed-shell`) ohne Kopf-/Fusszeile fuer `/embed`.
- **Oeffentliche Views (`templates/permit/` & `templates/emails/`):**
  - `templates/permit/apply.html.twig` (`/` und `/embed`): Erweitert bedingt `layout/embed.html.twig` oder `layout/public.html.twig`; enthaelt Progressive Disclosure (`hidden` + `disabled` fuer versteckte Felder), verstecktes Honeypot-Feld (`.hp-field`, `aria-hidden="true"`), signiertes `_bot_token`, optionale `data-pow-*`-Attribute und Live-Vorschaukarte (`[data-permit-preview-card]`).
  - `templates/permit/verify.html.twig` (`/verify`): Manuelle Eingabe von E-Mail und 6-stelligem Code (`inputmode="numeric"`, `autocomplete="one-time-code"`, CSRF `permit_verify`).
  - `templates/permit/confirmation.html.twig` (`/permit/confirmation`): Tokenfreie Bestaetigung mit Genehmigungscode, SEPA-Verwendungszweck, Zeiten und PDF-Download-Link (`/permit/pdf`).
  - `templates/permit/check.html.twig` (`/check`): CSRF-geschuetztes `POST`-Suchformular, Ampel-Ergebnis mit naechstem Einfahrtszeitpunkt und strikt bedingter Personal-Detailbox (`result.hasStaffDetails`, Kennzeichnung `Angemeldet` vs. `Legacy-Vorstandslink`).
  - `templates/emails/permit_verification.html.twig`: HTML-Double-Opt-In-E-Mail (ergaenzt durch eine Klartext-Alternative in `PublicPermitVerificationService`).
- **Dompdf-A4-Rendering (`src/Reporting/Infrastructure/Pdf/`, ausserhalb `templates/`):**
  - `PermitPdfRenderer` rendert `@ReportingPdf/permit-a4.html.twig` und bettet das reine CSS-2.1-Stylesheet `src/Reporting/Infrastructure/Pdf/pdf-document.css` (ohne `var()`, `color-mix()`, `@layer`, `flex`/`grid`) direkt in das Dompdf-HTML ein (niemals an Browser ausgeliefert).
  - **Sichere Dompdf-Optionen:** `setIsRemoteEnabled(false)`, `setIsPhpEnabled(false)`, `setDefaultFont('DejaVu Sans')` und restriktives `setChroot()` auf `src/Reporting/Infrastructure/Pdf` und `public/assets/img/logo`.
  - **100 % lokale Medien:** Der QR-Code entsteht lokal ueber `PngQrCodeGenerator::generateDataUri()`, das Vereinslogo (`kga.png`/`logo.png` oder via GD konvertiertes `kga.webp`) wird lokal als Base64-PNG-Data-URI eingebettet.
