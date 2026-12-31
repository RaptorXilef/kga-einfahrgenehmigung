# 05 - Entwicklung, Tests, Migrationen und Deployment

## Lokale Voraussetzungen

- PHP 8.3+ (lokal PHP 8.5/8.6 mit `config.platform.php: 8.3.0`), Erweiterungen `ctype`, `dom`, `fileinfo`, `filter`, `gd`, `iconv`, `mbstring`, `openssl`, `pdo_mysql`, `pdo_sqlite`, `zip` sowie `pcov` (fuer Domain-Coverage & Mutation-Testing).
- Composer 2.x, Node.js >= 26.0.0, npm >= 11.0.0.
- Lokale MariaDB/MySQL-Instanz mit dedizierter Testdatenbank `kga_einfahrts_manager_v2_tests` (konfiguriert in gitignorierter `.env.test.local`, Vorlage: `.env.test.local.example`).

## Architektur (Vertical Slice Architecture & DDD)

- `src/SharedKernel/`: Gemeinsame Value Objects (`PermitCode`, Zeit-/Clock-Interfaces), globale HTTP-Security-Header.
- `src/Contracts/`: Schlanke Ports/Interfaces fuer Kommunikation zwischen Slices (erzwungen durch `deptrac.yaml`).
- `src/Identity/`: Benutzer, Rollen, Berechtigungen, bcrypt-`$2y$12$`-kompatibler Login, MFA (TOTP/Passkeys), Step-Up, Magic-Link-Auth.
- `src/Permit/`: Einfahrgenehmigungen, Tarife, Oeffnungs-/Ruhezeiten, Feiertagslogik, oeffentliches Formular, `/embed`, `/verify`, `/check`.
- `src/Voucher/`: Gutschein-Regeln, Rabattberechnung, pessimistisches Locking bei Einloesung, Archiv.
- `src/Finance/`: Ueberweisungslogik, Bank-CSV-Import inkl. optionalem Legacy-6-Zeichen-Suffix-Match, optional PayPal v2, SEPA-EPC-QR.
- `src/Reporting/`: Dompdf-A4-Generator (CSS 2.1), `chillerlan/php-qrcode`, Exporte und Statistiken.
- `src/System/`: Mail-Queue (`symfony/mailer`), Audit-Log, AES-256-Backups, Anti-Bot-/Wegwerf-Mail-Sync, Cron-CLI-Kommandos, Legacy-Importer.

Reine Domain-Schichten (`src/*/Domain/`) haben **0 Symfony- und 0 Doctrine-Abhaengigkeiten**.

## Qualitaets- & Test-Kommandos

- Schnelles Entwicklungs-Gate: `composer check-fast` (17/17 Checks ohne Vite-Build und ParaTest)
- Gezielter Einzeltest: `composer test-single <pfad>`
- Intelligenter Auto-Fixer (geaenderte Dateien): `composer fix`
- Phasen-Abnahme (lokal im Terminal): `composer verify-phase`
  - Fuehrt `composer check-all` (19/19), `composer test-coverage-domain` (`>= 90%`) und `npm run test:e2e` aus.
  - Fuehrt automatisch `composer test-mariadb` bei Aenderungen in `migrations/` oder `Infrastructure/Persistence/` und `composer test-mutation-diff` bei Aenderungen im `infection.json5`-Scope aus.
- Vollstaendige Release-Abnahme: `composer check-release -- --audit`

## Test-Architektur & High-Speed-Isolation

- **ParaTest-Worker-Isolation (`TEST_TOKEN`):** `App\Kernel::getCacheDir()` trennt Cache-Ordner (`var/cache/test_w<token>`), SQLite-Datei (`%kernel.cache_dir%/data_test.db`), Cache-Prefix und Monolog-Logs strikt pro Worker.
- **SQLite-Template-DB-Copy:** `tests/Functional/DatabaseWebTestCase.php` erzeugt pro Worker einmalig eine Schema-Hash-gebundene SQLite-Vorlage (`<dbPath>.<sha256-16>.template.db`) und setzt Datenbanken zwischen Tests per `copy()` zurueck. Fuer MariaDB (`composer test-mariadb`) und `:memory:` greift `TestDatabaseCleaner::dropAllTables()`.
- **Guard-Suites:** `SecurityHardeningTest` (Header + Twig-CSP-Scan + 0 `<dialog>` in Tabellen), `MigrationsSchemaSyncTest`, `NPlusOneQueryGuardTest`, `accessibility-axe.spec.ts` (Light & Dark WCAG 2.1 AA) und `mobile-overflow.spec.ts` (`360px`).

## Hosting & Deployment (Shared Webhosting / VServer)

- Kein Node.js und kein Docker auf dem Zielserver noetig; Document Root ist `public/`.
- `.github/workflows/release.yml` (manuelles `workflow_dispatch`) prueft das volle Quality-Gate, baut `public/build/` und `--no-dev --optimize-autoloader --classmap-authoritative` Vendor und uebertraegt per FTPS (`dangerous-clean-slate: false`).
- `.env.prod.local`, `var/`, `data/` werden auf dem Zielserver niemals ueberschrieben; Legacy-Verzeichnisse (`public/assets/img/test/`, `public/assets/css/`, `public/assets/js/`, `release_notes/`) sowie Dev-/Test-Dateien sind strikt ausgeschlossen.
