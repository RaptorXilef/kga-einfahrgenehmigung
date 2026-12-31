# Projektregeln: KGA Einfahrgenehmigung

## Stack, Architektur & Hosting

- **Backend:** Symfony 7.4 LTS, PHP 8.3 kompatibel (`config.platform.php: 8.3.0`, lokal PHP 8.5/8.6). Jede PHP-Datei beginnt mit `declare(strict_types=1);`.
- **Frontend:** Vite 8 (`pentatrion/vite-bundle`, `vite-plugin-symfony`), striktes TypeScript unter `assets/` (`strict: true`, `erasableSyntaxOnly: true`, kein `any`, kein React/Vue/SCSS).
- **Web-CSS:** Natives CSS unter `assets/styles/` (`@layer base, layout, components, modals;`, Nesting, `color-mix()`). **0 `!important`**, keine absteigende Spezifitaet, **0 hartcodierte Hex-Farben** ausserhalb `assets/styles/tokens.css` (Ausnahme: dokumentierte `@media print`-Resets in `print.css`), keine undefinierten `var(--...)` oder neuen `--*` ausserhalb `tokens.css` (`composer check-css-tokens`).
- **PDF-CSS:** `src/Reporting/Infrastructure/Pdf/pdf-document.css` nutzt reines CSS 2.1 ohne `var()`, `color-mix()` oder `@layer`.
- **Architektur:** Single-Association (Single-Tenant, kein `tenant_id`, kein Multi-Domain-Tenant-Routing; jeder Verein betreibt eine eigene Instanz). KISS, Vertical Slice Architecture unter `src/<Slice>/` (`SharedKernel`, `Contracts`, `Identity`, `Permit`, `Voucher`, `Finance`, `Reporting`, `System`), Cross-Slice strikt ueber `src/Contracts/` (`deptrac.yaml`, 0 Verstoesse). Reine `Domain`-Schichten haben 0 Symfony-/Doctrine-Abhaengigkeiten.
- **Persistenz:** Fachlogik ueber Ports/Interfaces entkoppelt. Produktiv MariaDB/MySQL, Tests SQLite - **jede Migration muss idempotent sein und MariaDB/MySQL sowie SQLite unterstuetzen**.
- **Hosting:** Shared Webhosting / VServer (PHP 8.3+, MariaDB/MySQL; kein Node.js/Docker auf dem Server), Document Root `public/`. CI baut `public/build/` + `--no-dev --classmap-authoritative` Vendor (FTPS via `workflow_dispatch`). Bestehende `.env.prod.local` auf dem Server niemals ueberschreiben.

## Sicherheit, Datenschutz & UX

- **Strikte CSP (Twig & TS) & `/embed`-Isolation:** Keine Inline-Handler (`on*=`), kein Inline-`style=`, keine `<style>`/`<script>`-Tags, **0 `|raw`**, **0 `innerHTML`** (stattdessen `document.createElement`/`textContent`). Alle Admin-/Auth-Routen erzwingen `X-Frame-Options: DENY` und `frame-ancestors 'none'`; nur das oeffentliche Einbettungsformular `/embed` nutzt eine konfigurierbare `frame-ancestors`-Allowlist.
- **Dialoge:** Kein `alert()`/`confirm()`/`prompt()` - immer `<dialog class="app-dialog">` (streng **ausserhalb** `<td>`/`<tbody>`!) oder Toasts.
- **MFA, Step-Up & Fail-Closed RBAC:** Pflicht-MFA (TOTP/Passkeys) fuer Admin/Superadmin (optional fuer Vorstand/Sachbearbeitung); Step-Up-Bestaetigung fuer destruktive und Wartungs-Aktionen. Jeder schreibende Endpunkt prueft CSRF + Rollen-/Objektrechte. Keine sichtbaren Buttons/Links, die auf HTTP 403 fuehren.
- **Feldverschluesselung & Blind Index:** AES-256-GCM-Feldverschluesselung ohne Praefix-Bypass (Klartext im `onFlush()` immer bedingungslos verschluesseln, `isEncrypted()` prueft striktes Base64 + IV/Tag-Mindestlaenge) sowie HMAC-Blind-Index fuer schnelle `Kennzeichen <-> Parzelle`-Suche.
- **Anti-Bot / Anti-Spam / Anti-Fakemail (DSGVO-konform):** Gestaffelte Abwehr ohne Drittanbieter-Tracker: Honeypot, signiertes Min-Time-Token, Symfony RateLimiter, optional selbst gehostete Proof-of-Work-Challenge, synchronisierte Wegwerf-Mail-Sperrliste und DNS-MX-Pruefung.
- **Legacy-Cutover-Kompatibilitaet (entfernbar):** `$2y$12$`-bcrypt-Verifikation fuer bestehende Admin-Konten sowie `GET /check?code=...` (gedruckte QR-Codes) bleiben 100 % kompatibel; temporare Cutover-Shims (z. B. Legacy-Vorstands-HMAC-Links, 6-Zeichen-CSV-Suffix-Matching) sind hinter expliziten Config-Flags gekapselt.
- **Request-Caching:** Request-memoisierte Repositories/Services implementieren `ResetInterface`, invalidieren bei Writes, leeren via Doctrine `onClear`/`postFlush` und binden an `RequestStack`.
- **Datenschutz & Secrets:** Keine echten PII in Tests/Fixtures/Logs/Repo. Keine Secrets in `.env`, `.env.dev` oder `.env.test` (nur `.env.prod.local` oder GitHub Secrets).
- **UX & A11y:** Tastatur-, Maus- & Touch-Bedienung (`>= 44px`), WCAG 2.1 AA in Light & Dark Mode (Text `>= 4,5:1`, Grenzen SC 1.4.11 `>= 3,0:1`), `0` Overflow bei `360px`, saubere Druckansichten.

## Qualitaetssicherung

- **Waehrend der Entwicklung (im Agent):** Gezielt `composer test-single <pfad>` (bei Schema-Aenderungen inkl. `MigrationsSchemaSyncTest`, bei Sicherheit `SecurityHardeningTest`), danach **`composer check-fast`** (**17/17 OK**).
- **Auto-Format vor Abschluss:** Fuer geaenderte Dateien **`composer fix`** bevorzugen (Rector -> PHP-CS-Fixer -> Twig CS Fixer -> Biome, `XDEBUG_MODE=off`; Optionen `--no-rector`, `--all`, `--with-twig`, `--help`) statt blind `composer fix-all` (danach PHP-8.3-Kompatibilitaet pruefen). Twig nutzt 2 Spaces (`composer twig-cs-check`, `{{ include(..., with_context = false) }}`). Biome laeuft mit `--error-on-warnings` (**0 Warnungen**).
- **Gesamt-Gates (lokal im Terminal / CI):** **`composer verify-phase`** als zentraler Phasen-Runner (`check-all` 19/19 + `test-coverage-domain >= 90%` + `test:e2e`, plus automatisch `test-mariadb` bei `migrations/` oder `Infrastructure/Persistence/` und `test-mutation-diff` bei `infection.json5`-Scope; kompakte Fehlerausgabe in `var/log/verify-phase-failures.log`). Vor Releases: `composer check-release -- --audit`.
- **Keine Abkuerzungen:** `phpstan-baseline.neon` bleibt leer (**0 Eintraege**); niemals Checks, PHPStan-Level, Coverage oder Sicherheits-Assertions abschwaechen.
- **Abschluss:** Bei neuen Migrationen `composer db-migrate`, danach `composer cache-clear`.
- **Typografie & Commit:** Ueberall nur ASCII-Bindestriche (`-`) und gerade Anfuehrungszeichen (`"`/`'`). Am Ende Conventional Commit (`feat|fix|security|perf|refactor|build|ci|style|test|docs|chore|revert`) mit `[EN]` und `[DE]` vorschlagen.

## Terminal, Tools & Kontext-Effizienz

- **Serena MCP (LSP):** Fuer Symbol-, Referenz- und Implementierungssuchen in `src/`, `tests/`, `assets/` bevorzugt `s.lsp` nutzen (via `serena_repl`: `get_symbols_overview`, `find_symbol`, `find_referencing_symbols`, `find_implementations`).
- **Serena Multi-Projekt:** Pruefe vor der ersten s.lsp-Nutzung, ob dieses Repo aktiv ist - falls nicht, rufe zuerst activate_project fuer C:/xampp/htdocs/kga-einfahrgenehmigung_v2 auf.
- **Sparsames Lesen:** Dateien `> 400 Zeilen` bei bekannten Zeilenbereichen (z. B. aus Briefings) niemals komplett einlesen, sondern gezielt `+/-40` Zeilen um die Zielstellen.
- **Integrierte Datei-Tools:** Immer Datei-Tools statt Shell-Befehlen (`dir`, `ls`, `cat`, `Get-Content`, `Select-String`, `node -e`) nutzen - Ausnahme: Dateien in `.gitignore`.
- **Ein Befehl pro Aufruf & kein Polling:** Terminal-Befehle niemals mit `;`, `&&`, `||` oder `|` verketten. Allow-/Deny-Regeln stehen in `docs/antigravity-terminal-rules.md` (bei neuen Skripten mitpflegen). Laufende Hintergrund-Tasks nicht wiederholt pollen.

## 3-Teile-Workflow & Dokumentation

- Niemals Dateien aus `.notizen/` oder `_Notizen` lesen. `.cache/` und `.serena/` bleiben in `.gitignore`.
- **3-Teile-Workflow:** (1) Read-Only-Briefing nach `.cache/antigravity/<phase>-briefing.md`; (2) Implementierung liest nur `GEMINI.md` + das aktuelle Briefing, aendert nur Code/Migration/Tests (keine `docs/`-Edits) und uebergibt nach `test-single` + `composer fix` + `check-fast` fuers lokale `composer verify-phase`; (3) Diff-basierter Doku-Sync aktualisiert `docs/` anhand `git diff --cached` und prueft abschliessend `npm run chk:biome`.
- **`docs/todo/`:** `docs/todo/archiv/` ist unveraenderlich. Aktive Phasen nur append-only in `docs/todo/phasen/<phase>.md` ergaenzen.
- **Lebende Doku:** `docs/benutzerhandbuch/`, `docs/entwickler/` und `docs/url-uebersicht.md` detailliert aktuell halten - keine Kuerzungen.
