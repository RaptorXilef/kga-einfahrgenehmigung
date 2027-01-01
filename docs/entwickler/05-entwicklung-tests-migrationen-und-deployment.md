# 05 - Entwicklung, Tests, Migrationen und Deployment

## Lokale Voraussetzungen

- PHP 8.3+ (lokal PHP 8.5/8.6 mit `config.platform.php: 8.3.0`), Erweiterungen `ctype`, `dom`, `fileinfo`, `filter`, `gd`, `iconv`, `mbstring`, `openssl`, `pdo_mysql`, `pdo_sqlite`, `zip` sowie `pcov` (fuer Domain-Coverage & Mutation-Testing).
- Composer 2.x, Node.js >= 26.0.0, npm >= 11.0.0.
- Lokale MariaDB/MySQL-Instanz mit dedizierter Testdatenbank `kga_einfahrts_manager_v2_tests` (konfiguriert in gitignorierter `.env.test.local`, Vorlage: `.env.test.local.example`).

## Architektur (Vertical Slice Architecture & DDD)

- `src/SharedKernel/`: Gemeinsame Value Objects (`PermitCode`, Zeit-/Clock-Interfaces), globale HTTP-Security-Header.
- `src/Contracts/`: Schlanke Ports/Interfaces fuer Kommunikation zwischen Slices (erzwungen durch `deptrac.yaml`).
- `src/Identity/`: Benutzer, Rollen, Berechtigungen, bcrypt-`$2y$12$`-kompatibler Login, GD-Avatare, CLI-Bootstrap, sowie in Folgephasen MFA (TOTP/Passkeys), Step-Up und Magic-Link-Auth.
- `src/Permit/`: Einfahrgenehmigungen, Tarife, Oeffnungs-/Ruhezeiten, Feiertagslogik, oeffentliches Formular, `/embed`, `/verify`, `/check`.
- `src/Voucher/`: Gutschein-Regeln, Rabattberechnung, pessimistisches Locking bei Einloesung, Archiv.
- `src/Finance/`: Ueberweisungslogik, Bank-Importe (`CAMT.052/053 XML` / `CSV-CAMT V8` / generisches CSV inkl. optionalem Legacy-6-Zeichen-Suffix-Match), PayPal REST v2, Mollie, SEPA-EPC-QR.
- `src/Reporting/`: Dompdf-A4-Generator (CSS 2.1), `chillerlan/php-qrcode`, Exporte und Statistiken.
- `src/System/`: Mail-Queue (`symfony/mailer`), Audit-Log, AES-256-ZIP-Backups, Anti-Bot-/Wegwerf-Mail-Sync, Cron-CLI-Kommandos, Legacy-Importer.

Reine Domain-Schichten (`src/*/Domain/`) haben **0 Symfony- und 0 Doctrine-Abhaengigkeiten**. Details siehe [01 - Architektur und Vertical Slices](./01-architektur-und-slices.md).

## Datenbank-Migrationen (MariaDB/MySQL & SQLite Parity)

Jede Migration unter `migrations/` muss idempotent (`tablesExist(...)`) sein und sowohl **MariaDB 10.4+/MySQL** als auch **SQLite** unterstuetzen.

### `Version20261231190000` (Phase 1A: `roles` und `users`)

- Legt die Tabellen `roles` und `users` idempotent fuer MariaDB (`utf8mb4_unicode_ci`, `InnoDB`) und SQLite an.
- **Keine SQL-`DEFAULT`-Klausel** auf `JSON`- bzw. `CLOB`/`LONGTEXT`-Spalten (`roles.permissions`, `users.direct_permissions`), da MariaDB/MySQL dies nicht portabel unterstuetzt; Standardwerte werden im Konstruktor der Entity gesetzt.
- **Eindeutigkeit & Indizes:**
  - `roles`: `PRIMARY KEY (id)`, `UNIQUE INDEX uniq_roles_name (name)`.
  - `users`: `PRIMARY KEY (id)`, `UNIQUE INDEX uniq_users_username_normalized (username_normalized)` (case-insensitive Eindeutigkeit), `UNIQUE INDEX uniq_users_email (email)`, `INDEX idx_users_role_id (role_id)`, `INDEX idx_users_active_superadmin (is_active, is_superadmin)`.
- **Fremdschluessel:** `CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles (id) ON DELETE RESTRICT` (verhindert das Loeschen noch zugewiesener Rollen auch auf Datenbankebene).
- **Typen-Paritaet:** MariaDB nutzt `JSON` und `TINYINT(1)`, SQLite nutzt `CLOB` und `BOOLEAN`.

### `Version20270101000100` (Phase 1B-1: MFA-Spalten an `users`)

- Erweitert die Tabelle `users` idempotent (prueft `tablesExist(['users'])` und `listTableColumns('users')`) um vier nullable Spalten fuer TOTP-2FA und Notfall-Codes:
  - `totp_secret_encrypted`: MariaDB `LONGTEXT DEFAULT NULL` / SQLite `CLOB DEFAULT NULL` (AES-256-GCM-Chiffrat im `v1:`-Format)
  - `totp_enabled_at`: MariaDB & SQLite `DATETIME DEFAULT NULL` (UTC)
  - `totp_last_used_slice`: MariaDB `INT DEFAULT NULL` / SQLite `INTEGER DEFAULT NULL` (Replay-Schutz)
  - `recovery_codes_json`: MariaDB `JSON DEFAULT NULL` / SQLite `CLOB DEFAULT NULL` (Liste bcrypt-gehashter Einmal-Codes)
- **Keine SQL-`DEFAULT`-Werte auf `TEXT`/`JSON`-Spalten** (nur `DEFAULT NULL`), vollstaendig kompatibel mit MariaDB 10.4+/MySQL und SQLite.

## Umgebungsvariablen (Phase 1B-1)

Konfiguriert in `.env` (leere/neutrale Vorgaben), `.env.test` (Test-Platzhalter) und `config/services.yaml`:

| Variable                           | Standard (`.env`) | Zweck                                                                                                                                                      |
| ---------------------------------- | ----------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `APP_ENCRYPTION_KEY`               | _(leer)_          | 32-Byte-Schluessel fuer `Aes256GcmSecretEncryptor` (`base64:<32-Byte-Base64>` oder `64` Hex-Zeichen). Ohne gueltigen Wert fail-closed (`CryptoException`). |
| `APP_SESSION_IDLE_TIMEOUT`         | `1800`            | Maximale Inaktivitaetsdauer in Sekunden (30 Minuten) bis zum automatischen Sliding-Logout.                                                                 |
| `APP_SESSION_IDLE_WARNING_SECONDS` | `120`             | Vorwarnzeit in Sekunden (2 Minuten) vor Ablauf fuer den `<dialog id="session-idle-dialog">`.                                                               |
| `APP_STEP_UP_TTL_SECONDS`          | `600`             | Gueltigkeitsdauer einer Passwort-Step-Up-Bestaetigung in Sekunden (10 Minuten).                                                                            |
| `APP_WEBAUTHN_RP_ID`               | _(leer)_          | Vorbereiteter Platzhalter fuer Phase 1B-2 (WebAuthn Passkeys).                                                                                             |
| `APP_WEBAUTHN_ALLOWED_ORIGINS`     | _(leer)_          | Vorbereiteter Platzhalter fuer Phase 1B-2 (WebAuthn Passkeys).                                                                                             |

**Produktiv-Hinweis (`.env.prod.local`):** Fuer jede Instanz einen kryptografisch zufaelligen 32-Byte-Schluessel erzeugen und **ausschliesslich** in `.env.prod.local` ablegen (niemals in `.env`, `.env.dev`, `.env.test` oder Git; bestehende `.env.prod.local` auf dem Server niemals ueberschreiben), z. B.:

```text
php -r "echo 'base64:' . base64_encode(random_bytes(32)) . PHP_EOL;"
```

Alternativ erzeugt `php -r "echo bin2hex(random_bytes(32)) . PHP_EOL;"` einen 64-stelligen Hex-Schluessel.

## CLI-Kommando: `app:identity:bootstrap-superadmin`

Legt die 4 Systemrollen (`role_admin`, `role_finance`, `role_support`, `role_inspector`) idempotent an und erstellt oder aktualisiert den initialen Superadmin:

```text
php bin/console app:identity:bootstrap-superadmin [optionen]
```

Optionen:

- `--username=<name>`: Benutzername des Superadmins (Standard: `admin`).
- `--email=<adresse>`: Optionale E-Mail-Adresse (validiert und normalisiert).
- `--password-env=<VAR>`: Name einer Umgebungsvariable mit dem Klartext-Passwort (vermeidet Passwoerter in der Shell-Historie). Ohne diese Option wird im interaktiven Modus verdeckt gefragt.
- `--update-password`: Aktualisiert das Passwort eines bereits existierenden Superadmins explizit.
- `--roles-only`: Legt ausschliesslich die 4 Standardrollen idempotent an, ohne einen Superadmin anzulegen oder zu aendern.

Das Kommando erzwingt die Passwort-Mindestlaenge von 12 Zeichen (`AccessPolicy::assertValidPassword()`).

## Qualitaets- & Test-Kommandos

- Schnelles Entwicklungs-Gate: `composer check-fast` (17/17 Checks ohne Vite-Build und ParaTest)
- Gezielter Einzeltest: `composer test-single <pfad>`
- Intelligenter Auto-Fixer (geaenderte Dateien): `composer fix` (Optionen: `--no-rector`, `--all`, `--with-twig`)
- Biome-Pruefung (Frontend & Markdown): `npm run chk:biome` (`--error-on-warnings`, 0 Warnungen)
- Mutation-Testing:
  - Vollstaendig: `composer test-mutation` (ruft `scripts/test-mutation.php` auf)
  - Diff-basiert: `composer test-mutation-diff` (ruft `scripts/test-mutation.php --diff` auf)
- Phasen-Abnahme (lokal im Terminal): `composer verify-phase`
  - Fuehrt `composer check-all` (19/19), `composer test-coverage-domain` (`>= 90%`) und `npm run test:e2e` aus.
  - Fuehrt automatisch `composer test-mariadb` bei Aenderungen in `migrations/` oder `Infrastructure/Persistence/` und `composer test-mutation-diff` bei Aenderungen im `infection.json5`-Scope aus.
  - Kompakte Fehlerausgabe: `var/log/verify-phase-failures.log`.
- Vollstaendige Release-Abnahme: `composer check-release -- --audit`

### Windows OPcache SHM & Infection `IncludeInterceptor` Fix

Unter Windows kann der gemeinsam genutzte CLI-OPcache (`opcache.enable_cli=1`) dazu fuehren, dass `infection/include-interceptor` unmutierten oder fremden Bytecode aus dem Shared Memory erhaelt. Drei aufeinander abgestimmte Massnahmen beheben dies dauerhaft:

1. **`scripts/test-mutation.php`:** Zentraler Runner fuer `composer test-mutation` und `composer test-mutation-diff`. Startet Infection explizit mit `-d xdebug.mode=off -d opcache.enable_cli=0 -d pcov.enabled=1 -d pcov.directory=src`, nutzt `--threads=8` unter Windows (sonst `12`) und `--min-msi=80 --min-covered-msi=85 --show-mutations=0`.
2. **`bin/phpunit`:** Prueft `getenv('INFECTION') === '1'` (oder deaktiviertes CLI-OPcache) und reicht `-d opcache.enable_cli=0` explizit an jeden Kind-PHPUnit-Worker weiter.
3. **`infection.json5`:**
   - `testFrameworkOptions`: `--testsuite=Unit --do-not-cache-result` (verhindert veraltete PHPUnit-Result-Caches zwischen Mutanten-Laeufen).
   - `initialTestsPhpOptions`: `-d pcov.enabled=1 -d pcov.directory=src -d xdebug.mode=off -d opcache.enable_cli=0`.

## Test-Architektur & High-Speed-Isolation

- **ParaTest-Worker-Isolation (`TEST_TOKEN`):** `App\Kernel::getCacheDir()` trennt Cache-Ordner (`var/cache/test_w<token>`), SQLite-Datei (`%kernel.cache_dir%/data_test.db`), Cache-Prefix und Monolog-Logs strikt pro Worker.
- **SQLite-Template-DB-Copy:** `tests/Functional/DatabaseWebTestCase.php` erzeugt pro Worker einmalig eine Schema-Hash-gebundene SQLite-Vorlage (`<dbPath>.<sha256-16>.template.db`) und setzt Datenbanken zwischen Tests per `copy()` zurueck. Fuer MariaDB (`composer test-mariadb`) und `:memory:` greift `TestDatabaseCleaner::dropAllTables()`.
- **E2E-Bootstrap (`scripts/e2e-bootstrap.php`):** Legt neben dem Superadmin (`admin` via `app:identity:bootstrap-superadmin`, mit real AES-256-GCM-verschluesseltem deterministischem TOTP-Secret und 4 Notfall-Codes) sowie dem Standard-Testbenutzer `inspector` (`role_inspector`, ohne MFA) drei dedizierte Superadmin-Konten (`admin_light`, `admin_dark`, `admin_mobile`) mit eigenen TOTP-Secrets in der isolierten E2E-SQLite-Datenbank an. So werden 30-Sekunden-TOTP-Replay-Kollisionen zwischen parallelen/aufeinanderfolgenden Playwright-Specs ausgeschlossen. `APP_ENCRYPTION_KEY` wird aus Umgebung oder `.env.test` geladen.
- **Guard-, Phase-1A- & Phase-1B-1-Suites:**
  - `SecurityHardeningTest` (Header inkl. `/dashboard`, `/profile`, `/users`, `/roles`, `/avatars`, `/login/2fa`, `/account/security`, `/account/step-up`, HTTP `401` JSON + `no-store` fuer anonyme `POST /api/session/keepalive`, Twig-CSP-Scan, 0 `<dialog>` in Tabellen)
  - `MigrationsSchemaSyncTest`
  - `NPlusOneQueryGuardTest` (auch in `scripts/test-mariadb.php`)
  - `tests/Functional/Identity/Phase1AWorkflowTest.php` (ebenfalls in `scripts/test-mariadb.php`)
  - `tests/Functional/Identity/Phase1B1SecurityWorkflowTest.php` (ebenfalls in `scripts/test-mariadb.php`)
  - `tests/Unit/Identity/Domain/*` (`AccessPolicyTest`, `Base32CodecTest`, `EffectivePermissionsTest`, `MfaPolicyTest`, `PermissionCatalogTest`, `RecoveryCodeServiceTest`, `RoleIdTest`, `SafeRedirectPathTest`, `TotpGeneratorTest`, `UsernameTest`)
  - `tests/Unit/SharedKernel/Infrastructure/Crypto/Aes256GcmSecretEncryptorTest.php`
  - `tests/Frontend/app-shell.test.ts` und `tests/Frontend/session-idle.test.ts`
  - `accessibility-axe.spec.ts` (Light & Dark WCAG 2.1 AA), `mobile-overflow.spec.ts` (`360px`) und `security-mfa-and-idle.spec.ts` (realer TOTP-Login, `/account/security`, Idle-Warndialog + `POST /api/session/keepalive`, `BroadcastChannel`-Multi-Tab-Logout).

## Hosting & Deployment (Shared Webhosting / VServer)

- Kein Node.js und kein Docker auf dem Zielserver noetig; Document Root ist `public/`.
- `.github/workflows/release.yml` (manuelles `workflow_dispatch`) prueft das volle Quality-Gate, baut `public/build/` und `--no-dev --optimize-autoloader --classmap-authoritative` Vendor und uebertraegt per FTPS (`dangerous-clean-slate: false`).
- `.env.prod.local`, `var/`, `data/` werden auf dem Zielserver niemals ueberschrieben; Dev-/Test-Dateien sowie `release_notes/` und `CHANGELOG.md` sind vom Upload ausgeschlossen.
- **Assets:** Moderne Web-Assets werden ausschliesslich ueber **Vite 8** nach `public/build/` erzeugt. Die frueheren `.gitignore`- und `release.yml`-Sonderregeln fuer die Legacy-Verzeichnisse `public/assets/css/`, `public/assets/js/` und `public/assets/img/test/` wurden bereinigt (entfernt); statische Bilder wie das Vereinslogo, Icons und Favicons liegen unter `public/assets/img/`.
