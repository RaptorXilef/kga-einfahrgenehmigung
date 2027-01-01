# 04 - Frontend, Styling, Barrierefreiheit und CSP

Das Frontend nutzt **Vite 8** (`pentatrion/vite-bundle`, `vite-plugin-symfony`), **striktes TypeScript** (`strict: true`, `erasableSyntaxOnly: true`, kein `any`, kein Framework) und **natives CSS** unter `assets/styles/`.

## Variante-A App-Shell (Einklappbare Seitenleiste)

Das interne Anwendungslayout liegt in `templates/layout/app.html.twig` und erweitert `templates/base.html.twig`.

- **Struktur:**
  - Wurzelcontainer `.app-shell` mit `data-app-shell`, `data-sidebar-collapsed="true|false"` und `data-sidebar-open="true|false"`.
  - Linke Seitenleiste `#app-sidebar` (`aria-label="Hauptnavigation"`): Markenkopf, gruppierte Navigationslinks (`Uebersicht`, `Verwaltung` nur bei passender Berechtigung) und Fussbereich (`Mein Profil`).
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

| Modul                            | Aufgabe                                                                                                                                                                                                                                                                                                                                                                                                                                                                                            |
| -------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `assets/ui/app-shell.ts`         | Verwaltet Desktop-Einklappen (`[data-sidebar-collapse-toggle]`, Cookie `app_sidebar_collapsed`, `Max-Age=31536000; SameSite=Lax`), mobile Menue-Schublade (`[data-sidebar-mobile-toggle]`, `[data-sidebar-close]`, Backdrop, Fokus-Rueckgabe, `Esc`-Schliessen, Auto-Schliessen bei Link-Klick) sowie generische `[data-dialog-close]`-Buttons fuer `<dialog>`.                                                                                                                                    |
| `assets/ui/theme-switcher.ts`    | Steuert `[data-theme-switcher]` / `[data-theme-choice="light                                                                                                                                                                                                                                                                                                                                                                                                                                       | dark | system"]`, aktualisiert `document.documentElement.dataset.theme`, synchronisiert `is-active`+`aria-pressed`und persistiert den Zustand synchron im Cookie`app_theme`. |
| `assets/ui/password-toggle.ts`   | Schaltet Passwortfelder ueber `[data-password-toggle="<input-id>"]` zwischen `type="password"` und `type="text"` um und aktualisiert `aria-pressed`, `aria-label` und `textContent` (`Anzeigen` / `Verbergen`).                                                                                                                                                                                                                                                                                    |
| `assets/ui/info-tip.ts`          | Steuert zugaengliche `(i)`-Hilfe-Popovers (`templates/_partials/_info_tip.html.twig`, `[data-info-tip-trigger]`, `aria-expanded`, `aria-controls`, `role="tooltip"`). Schliesst alle anderen Popovers beim Oeffnen sowie global per Klick ausserhalb oder `Esc`.                                                                                                                                                                                                                                   |
| `assets/ui/table-row-dialogs.ts` | Befuellt wiederverwendbare `<dialog>`-Elemente ausserhalb von Tabellen ueber `data-row-dialog-target`, `data-row-action`, `data-row-csrf`, `data-row-text-*`, `data-row-field-*`, `data-row-checks-*`, `data-row-section-*`, `data-row-submit-*`. Nutzt ausschliesslich `textContent` (CSP-konform), deaktiviert ausgeblendete Formularsektionen, validiert ggf. externe Forms (`reportValidity()`), setzt Fokus ins erste editierbare Feld und gibt ihn beim Schliessen an den Ausloeser zurueck. |
| `assets/ui/unsaved-changes.ts`   | Ueberwacht `form[data-track-unsaved]` ausserhalb von Dialogen auf ungespeicherte Aenderungen (Snapshot-Vergleich via `FormData`, ignoriert `_token`), warnt bei `beforeunload` und `section-tab:before-change` (per `<dialog data-unsaved-dialog>`) und setzt einen zeitgesteuerten Submit-Bypass (`15_000 ms`) fuer regulaere POST-Submits.                                                                                                                                                       |
| `assets/ui/section-tabs.ts`      | Verwaltet zugaengliche Tabs/Panels inkl. `section-tab:before-change`-Event fuer `unsaved-changes.ts`.                                                                                                                                                                                                                                                                                                                                                                                              |

Unit-Tests fuer die App-Shell-Helfer (`buildSidebarCollapsedCookie`, `parseSidebarCollapsedState`) liegen in `tests/Frontend/app-shell.test.ts` (Biome prueft alles mit `--error-on-warnings`).
