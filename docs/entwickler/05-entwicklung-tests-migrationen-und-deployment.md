# 05 - Entwicklung, Tests, Migrationen und Deployment

## Lokale Voraussetzungen

- PHP 8.3+ (lokal PHP 8.5/8.6 mit `config.platform.php: 8.3.0`), Erweiterungen `ctype`, `dom`, `fileinfo`, `filter`, `gd`, `iconv`, `mbstring`, `openssl`, `pdo_mysql`, `pdo_sqlite`, `zip` sowie `pcov` (fuer Domain-Coverage & Mutation-Testing).
- Composer 2.x, Node.js >= 26.0.0, npm >= 11.0.0.
- Lokale MariaDB/MySQL-Instanz mit dedizierter Testdatenbank `kga_einfahrts_manager_v2_tests` (konfiguriert in gitignorierter `.env.test.local`, Vorlage: `.env.test.local.example`).

## Architektur (Vertical Slice Architecture & DDD)

- `src/SharedKernel/`: Gemeinsame Clean-Room-Value-Objects (`PermitCode`, `LicensePlate`, `PlotNumber`, `MoneyCents`, `EmailAddress`, `VoucherCode`), `#[EncryptedField]`, versionierte AES-256-GCM-Key-Ring-Verschluesselung (`EncryptionKeyParser`, `Aes256GcmSecretEncryptor`), `HmacBlindIndexService`, `DoctrineFieldEncryptionListener`, `SecretRotationService`, Zeit-/Clock-Interfaces sowie globale HTTP-Security-Header.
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

### `Version20270101000200` (Phase 1B-2: `user_passkeys` fuer WebAuthn Passkeys)

- Legt die Tabelle `user_passkeys` idempotent (`tablesExist(['user_passkeys'])`) fuer **MariaDB 10.4+/MySQL** (`InnoDB`, `utf8mb4_unicode_ci`) und **SQLite** an.
- **Spalten & Typen-Paritaet:**
  - `id VARCHAR(36) NOT NULL` (`PRIMARY KEY`)
  - `user_id VARCHAR(36) NOT NULL` (`INDEX idx_user_passkeys_user_id`, FK `fk_user_passkeys_user` -> `users (id)` mit `ON DELETE CASCADE`; in SQLite `NOT DEFERRABLE INITIALLY IMMEDIATE`)
  - `credential_id_hash VARCHAR(64) NOT NULL` (`UNIQUE INDEX uniq_user_passkeys_credential_id_hash`)
  - `credential_id_b64`: MariaDB `LONGTEXT NOT NULL` / SQLite `CLOB NOT NULL`
  - `credential_record_json`: MariaDB `LONGTEXT NOT NULL` / SQLite `CLOB NOT NULL`
  - `label VARCHAR(100) NOT NULL`
  - `sign_count`: MariaDB `INT DEFAULT 0 NOT NULL` / SQLite `INTEGER DEFAULT 0 NOT NULL`
  - `created_at DATETIME NOT NULL` (UTC)
  - `last_used_at DATETIME DEFAULT NULL` (UTC)
- **Keine SQL-`DEFAULT`-Werte auf `TEXT`/`LONGTEXT`/`CLOB`-Spalten.**

### Phase 2A: `0` Datenbank-Migrationen

Phase 2A (SharedKernel-Value-Objects, versionierter AES-256-GCM-Key-Ring, HMAC-Blind-Index, `#[EncryptedField]`, `DoctrineFieldEncryptionListener`, Schluesselrotation inkl. CLI und `scripts/check-ascii.php`) benoetigt **0 Datenbank-Migrationen** und arbeitet direkt auf der bestehenden Spalte `users.totp_secret_encrypted`.

### `Version20270102000100` (Phase 2B: `audit_logs` fuer das vereinheitlichte Audit-Log)

- Legt die Tabelle `audit_logs` idempotent (`tablesExist(['audit_logs'])`) fuer **MariaDB 10.4+/MySQL** (`InnoDB`, `utf8mb4_unicode_ci`) und **SQLite** an.
- **Spalten & Typen-Paritaet:**
  - `id VARCHAR(36) NOT NULL` (`PRIMARY KEY`)
  - `occurred_at DATETIME NOT NULL` (UTC)
  - `action VARCHAR(100) NOT NULL`
  - `actor_type VARCHAR(24) NOT NULL` (`superadmin`, `staff`, `applicant`, `system_cron`, `anonymous`)
  - `actor_user_id VARCHAR(36) DEFAULT NULL`
  - `actor_username VARCHAR(80) DEFAULT NULL`
  - `actor_role_id VARCHAR(64) DEFAULT NULL` (historische Rollen-Momentaufnahme ohne FK auf `roles`)
  - `actor_role_name VARCHAR(100) DEFAULT NULL` (historischer Rollenname)
  - `is_superadmin_event`: MariaDB `TINYINT(1) DEFAULT 0 NOT NULL` / SQLite `BOOLEAN DEFAULT 0 NOT NULL`
  - `target_type VARCHAR(64) DEFAULT NULL`
  - `target_id VARCHAR(80) DEFAULT NULL`
  - `ip_address VARCHAR(45) DEFAULT NULL`
  - `context_json`: MariaDB `JSON DEFAULT NULL` / SQLite `CLOB DEFAULT NULL`
- **Indizes:** `idx_audit_logs_occurred_at (occurred_at)`, `idx_audit_logs_action (action)`, `idx_audit_logs_actor_type (actor_type)`, `idx_audit_logs_actor_user_id (actor_user_id)`, `idx_audit_logs_actor_role_id (actor_role_id)` sowie Komposit-Index `idx_audit_logs_sa_occurred (is_superadmin_event, occurred_at)` fuer performante Standardabfragen ohne Superadmin-Eintraege.
- **Keine SQL-`DEFAULT`-Werte auf `JSON`/`TEXT`/`CLOB`-Spalten** (nur `DEFAULT NULL`).

### `Version20270103000100` (Phase 3A: `permits` und `pending_permit_verifications`)

- Legt die Tabellen `permits` und `pending_permit_verifications` idempotent (`tablesExist(...)`) fuer **MariaDB 10.4+/MySQL** (`InnoDB`, `utf8mb4_unicode_ci`) und **SQLite** an.
- **Keine SQL-`DEFAULT`-Werte auf `TEXT`/`LONGTEXT`/`CLOB`/`JSON`-Spalten** (nur `DEFAULT NULL` bzw. `NOT NULL` ohne Default).
- **Typen-Paritaet:** MariaDB nutzt `TINYINT(1)`, `INT`, `LONGTEXT`, `JSON`; SQLite nutzt `BOOLEAN`, `INTEGER`, `CLOB`.
- **Tabelle `permits`:**
  - Primaer- & Eindeutigkeitsindex: `PRIMARY KEY (id)` (`VARCHAR(36)`), `UNIQUE INDEX uniq_permits_code (code)`.
  - Status-/Zeitraum-/Finanzspalten: `lifecycle_state`, `payment_status`, `is_suspended` (Default `0`), `is_anonymized` (Default `0`), `anonymized_at`, `template_key`, `vehicle_type`, `purpose`, `valid_from` (`DATE`), `valid_until` (`DATE`), `price_cents` (Default `0`), `voucher_code`, `discount_cents` (Default `0`), `agreements_json`, `paid_at`, `last_reminder_at`, `created_at`, `updated_at`.
  - Verschluesselte PII-/Notizspalten (`#[EncryptedField]`, alle `DEFAULT NULL`): `suspension_reason`, `first_name`, `last_name`, `email`, `phone`, `company`, `license_plate`, `internal_comment`.
  - Such-/Blind-Index-Spalten (alle `DEFAULT NULL`): `plot_number` (`VARCHAR(20)`), `license_plate_blind_index` (`VARCHAR(64)`), `email_blind_index` (`VARCHAR(64)`).
  - Indizes: Einzelindizes auf `lifecycle_state`, `payment_status`, `is_anonymized`, `valid_from`, `valid_until`, `plot_number`, `license_plate_blind_index`, `email_blind_index`, `created_at` sowie Komposit-Indizes `idx_permits_lifecycle_dates (lifecycle_state, valid_from, valid_until)`, `idx_permits_payment_lifecycle (payment_status, lifecycle_state)` und `idx_permits_plot_dates (plot_number, lifecycle_state, valid_from, valid_until)`.
- **Tabelle `pending_permit_verifications`:**
  - Primaer- & Token-Hash-Indizes: `PRIMARY KEY (id)` (`VARCHAR(36)`), `UNIQUE INDEX uniq_ppv_token_hash (token_hash)`, `INDEX idx_ppv_short_code_hash (short_code_hash)`.
  - Weitere Spalten: `stage` (`VARCHAR(16)`), `plot_number` (`VARCHAR(20)`), `license_plate_blind_index` (`VARCHAR(64) DEFAULT NULL`), `email_blind_index` (`VARCHAR(64) NOT NULL`), `valid_from` (`DATE`), `valid_until` (`DATE`), `payload_encrypted` (`LONGTEXT`/`CLOB NOT NULL`), `expires_at` (`DATETIME NOT NULL`), `verified_at` (`DATETIME DEFAULT NULL`), `created_at` (`DATETIME NOT NULL`).
  - Weitere Indizes: `idx_ppv_stage_expires (stage, expires_at)`, `idx_ppv_collision (plot_number, valid_from, valid_until)`, `idx_ppv_email_bi (email_blind_index)`, `idx_ppv_plate_bi (license_plate_blind_index)` und `idx_ppv_expires_at (expires_at)`.

### `Version20270104000100` (Phase 3B: `disposable_email_domains`)

- Legt die Tabelle `disposable_email_domains` idempotent (`tablesExist(['disposable_email_domains'])`) fuer **MariaDB 10.4+/MySQL** (`InnoDB`, `utf8mb4_unicode_ci`) und **SQLite** an.
- **Spalten & Indizes:** `id VARCHAR(36) NOT NULL` (`PRIMARY KEY`), `domain VARCHAR(191) NOT NULL` (`UNIQUE INDEX uniq_ded_domain`), `list_type VARCHAR(16) NOT NULL` (`block` | `allow`, `INDEX idx_ded_list_type`), `source VARCHAR(24) NOT NULL` (`sync` | `manual` | `builtin`, `INDEX idx_ded_source`), `updated_at DATETIME NOT NULL` (UTC).
- **Idempotente Builtin-Seed-Daten:** Fuegt 8 Fallback-Wegwerf-Domains (`mailinator.com`, `10minutemail.com`, `tempmail.com`, `trashmail.com`, `yopmail.com`, `guerrillamail.com`, `sharklasers.com`, `throwawaymail.com`) mit `list_type = 'block'` und `source = 'builtin'` via `INSERT IGNORE` (MariaDB/MySQL) bzw. `INSERT OR IGNORE` (SQLite) ein.

### Phase 3C: `0` neue Datenbank-Migrationen

Phase 3C (Admin-Genehmigungsverwaltung `/permits*`, bidirektionale `POST`-Schnellsuche `/permits/lookup`, Dashboard-Kennzahlen und Playwright-E2E) benoetigt **0 neue Datenbank-Migrationen** und arbeitet vollstaendig auf dem bestehenden Schema (`permits` aus `Version20270103000100`).

### `Version20270105000100` (Phase 4A: `vouchers` und `voucher_redemptions`)

- Legt die Tabellen `vouchers` und `voucher_redemptions` idempotent (`tablesExist(...)`) fuer **MariaDB 10.4+/MySQL** (`InnoDB`, `utf8mb4_unicode_ci`) und **SQLite** an.
- **Keine SQL-`DEFAULT`-Werte auf `TEXT`/`LONGTEXT`/`CLOB`/`JSON`-Spalten** (nur `note LONGTEXT DEFAULT NULL` bzw. `CLOB DEFAULT NULL`).
- **Typen-Paritaet:** MariaDB nutzt `INT`, `TINYINT(1)`, `LONGTEXT`; SQLite nutzt `INTEGER`, `BOOLEAN`, `CLOB`.
- **Tabelle `vouchers`:**
  - `id VARCHAR(36) NOT NULL` (`PRIMARY KEY`), `code VARCHAR(50) NOT NULL` (`UNIQUE INDEX uniq_vouchers_code`), `discount_type VARCHAR(20) NOT NULL`, `discount_value` (Default `0`), `max_uses` (`DEFAULT NULL`), `used_count` (Default `0`), `valid_from DATE DEFAULT NULL`, `valid_until DATE DEFAULT NULL`, `allowed_template_key VARCHAR(40) DEFAULT NULL`, `is_active` (Default `1`, `INDEX idx_vouchers_is_active`), `note` (`DEFAULT NULL`), `created_by_user_id VARCHAR(36) DEFAULT NULL`, `created_at DATETIME NOT NULL` (`INDEX idx_vouchers_created_at`), `updated_at DATETIME NOT NULL`.
- **Tabelle `voucher_redemptions`:**
  - `id VARCHAR(36) NOT NULL` (`PRIMARY KEY`), `voucher_id VARCHAR(36) NOT NULL` (`INDEX idx_vr_voucher_id`, FK `fk_vr_voucher` -> `vouchers (id)` mit `ON DELETE CASCADE`; in SQLite `NOT DEFERRABLE INITIALLY IMMEDIATE`), `permit_id VARCHAR(36) NOT NULL` (`UNIQUE INDEX uniq_vr_permit_id`), `discount_cents` (Default `0`), `redeemed_at DATETIME NOT NULL` (`INDEX idx_vr_redeemed_at`).
  - Keine Klartext-PII in `voucher_redemptions`.

### `Version20270105000200` (Phase 4B: `history_access_tokens`)

- Legt die Tabelle `history_access_tokens` idempotent (`tablesExist(['history_access_tokens'])`) fuer **MariaDB 10.4+/MySQL** (`InnoDB`, `utf8mb4_unicode_ci`) und **SQLite** an.
- **Spalten & Indizes:**
  - `id VARCHAR(36) NOT NULL` (`PRIMARY KEY`)
  - `token_hash VARCHAR(64) NOT NULL` (`UNIQUE INDEX uniq_hat_token_hash`, SHA-256-Hex)
  - `email_blind_index VARCHAR(64) NOT NULL` (`INDEX idx_hat_email_bi`)
  - `expires_at DATETIME NOT NULL` (`INDEX idx_hat_expires_at`, UTC)
  - `consumed_at DATETIME DEFAULT NULL` (UTC)
  - `created_at DATETIME NOT NULL` (UTC)
- **Idempotenz & Rueckbau:** `down()` prueft `tablesExist(['history_access_tokens'])` vor `DROP TABLE history_access_tokens`. Keine Klartext-Tokens und keine Klartext-PII in der Tabelle.

### `Version20270106000100` (Phase 5A: Index `idx_permits_payment_paid_at`)

- Ergaenzt die Tabelle `permits` idempotent (`tablesExist(['permits'])` und `!$table->hasIndex('idx_permits_payment_paid_at')`) um den Komposit-Index `idx_permits_payment_paid_at` auf `(payment_status, paid_at)` fuer schnelle Jahres-/Monats-Umsatzabfragen und CSV-Exporte.
- **Plattform-Paritaet (MariaDB 10.4+/MySQL & SQLite):** `up()` fuehrt portables `CREATE INDEX idx_permits_payment_paid_at ON permits (payment_status, paid_at)` aus. `down()` nutzt plattformspezifisch `DROP INDEX idx_permits_payment_paid_at ON permits` auf `AbstractMySQLPlatform` und `DROP INDEX idx_permits_payment_paid_at` auf SQLite. Synchron mit dem `#[ORM\Index]`-Attribut auf `PermitEntity`.

### `Version20270106000200` (Phase 5B: `email_templates`)

- Legt die Tabelle `email_templates` idempotent (`tablesExist(['email_templates'])`) fuer **MariaDB 10.4+/MySQL** (`InnoDB`, `utf8mb4_unicode_ci`) und **SQLite** an.
- **Spalten & Typen-Paritaet:**
  - `template_key VARCHAR(64) NOT NULL` (`PRIMARY KEY`)
  - `subject_template VARCHAR(255) NOT NULL`
  - `body_template`: MariaDB `LONGTEXT NOT NULL` / SQLite `CLOB NOT NULL`
  - `updated_by_user_id VARCHAR(36) DEFAULT NULL`
  - `updated_at DATETIME NOT NULL` (UTC)
- **Keine SQL-`DEFAULT`-Werte auf `TEXT`/`LONGTEXT`/`CLOB`-Spalten.** `down()` prueft `tablesExist(['email_templates'])` vor `DROP TABLE email_templates`. Synchron mit `EmailTemplateEntity`.

## Laufzeit- & Dev-Mode-Konfiguration (Phase 3A & Dev-Toolbar-Fixes)

- **`config/packages/framework.yaml`:** Setzt `default_locale: de` (Phase 3A) sowie `property_info.with_constructor_extractor: true` (bereinigt Deprecation-Warnungen).
- **`config/services.yaml`:** Registriert die sechs zustandsfreien `Permit/Domain`-Services explizit fuer DI: `PermitTemplateCatalog`, `OpeningHoursAndHolidayResolver`, `PermitFinancialCalculator`, `PermitCheckEvaluator`, `PermitLifecyclePolicy` und `PermitCodeGenerator`. `PermitFieldSecretRotationParticipant` wird durch `_instanceof` automatisch mit `app.secret_rotation_participant` getaggt.
- **Dev-Mode-Fixes (vorherige Commits `07f57dee` & `a0a617f3`):**
  - `SecurityHeadersSubscriber` lockert die CSP ausschliesslich bei `kernel.environment === 'dev'` fuer Symfony Web Debug Toolbar und Vite HMR (`127.0.0.1:5173`); `prod`, `test` und Default bleiben strikt fail-closed.
  - `config/routes/pentatrion_vite.yaml` (`when@dev`) registriert `_profiler_vite` unter `/_profiler/vite` vor der Wildcard-Route `/_profiler/{token}` aus `web_profiler.yaml`, damit die Web Debug Toolbar im Dev-Betrieb fehlerfrei laedt.
  - `config/packages/doctrine.yaml` setzt `controller_resolver.auto_mapping: false`.
  - `config/packages/doctrine_php84.php` aktiviert `doctrine.orm.enable_native_lazy_objects: true` bedingt nur ab `PHP_VERSION_ID >= 80400`, damit PHP 8.3 (CI / Shared Webhosting) keine `LogicException` ausloest.

## Umgebungsvariablen (Phase 1B-1, 1B-2, 2A & 3B)

Konfiguriert in `.env` (leere/neutrale Vorgaben), `.env.test` (Test-Platzhalter) und `config/services.yaml`:

| Variable                               | Standard (`.env`)                                                                             | Zweck                                                                                                                                                                                                                                       |
| -------------------------------------- | --------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `APP_ENCRYPTION_KEY`                   | _(leer)_                                                                                      | Aktiver 32-Byte-Schluessel fuer `Aes256GcmSecretEncryptor` (`base64:<32-Byte-Base64>` oder `64` Hex-Zeichen) und HKDF-Basis fuer `HmacBlindIndexService`. Ohne gueltigen Wert fail-closed (`CryptoException`).                              |
| `APP_ENCRYPTION_PREVIOUS_KEYS`         | _(leer)_                                                                                      | Optionale kommagetrennte Liste frueherer 32-Byte-Schluessel fuer nahtlose Schluesselrotation (`decrypt()` und `computeAllForLookup()` in `HmacBlindIndexService`).                                                                          |
| `APP_BLIND_INDEX_KEY`                  | _(leer)_                                                                                      | Optionaler dedizierter 32-Byte-Schluessel fuer `HmacBlindIndexService` (ueberschreibt HKDF-Ableitung aus `APP_ENCRYPTION_KEY`).                                                                                                             |
| `APP_SESSION_IDLE_TIMEOUT`             | `1800`                                                                                        | Maximale Inaktivitaetsdauer in Sekunden (30 Minuten) bis zum automatischen Sliding-Logout.                                                                                                                                                  |
| `APP_SESSION_IDLE_WARNING_SECONDS`     | `120`                                                                                         | Vorwarnzeit in Sekunden (2 Minuten) vor Ablauf fuer den `<dialog id="session-idle-dialog">`.                                                                                                                                                |
| `APP_STEP_UP_TTL_SECONDS`              | `600`                                                                                         | Gueltigkeitsdauer einer Passwort- oder Passkey-Step-Up-Bestaetigung in Sekunden (10 Minuten).                                                                                                                                               |
| `APP_HISTORY_SESSION_TTL_SECONDS`      | `1800`                                                                                        | Gueltigkeitsdauer einer `/history`-Self-Service-Sitzung nach Magic-Link-Login in Sekunden (Standard 30 Minuten, Mindestwert `60` s; `.env.test`: `1800`).                                                                                   |
| `WEBAUTHN_RP_ID`                       | _(leer)_                                                                                      | Relying-Party-ID (Domain ohne Protokoll/Pfad, z. B. `permits.example.org`). Im Umfeld `prod` zwingend eindeutig und gueltig (fail-closed); in `.env.test`: `localhost`.                                                                     |
| `WEBAUTHN_RP_NAME`                     | `"KGA Einfahrgenehmigung"`                                                                    | Anzeigename der Anwendung im Passkey-Dialog des Browsers/Betriebssystems.                                                                                                                                                                   |
| `WEBAUTHN_ALLOWED_ORIGINS`             | _(leer)_                                                                                      | Kommagetrennte Liste erlaubter Origins (im Umfeld `prod` ausschliesslich `https://`-Origins ohne Pfad/Query/Fragment, z. B. `https://permits.example.org`). In `.env.test`: `http://localhost,http://localhost:8089,http://127.0.0.1:8089`. |
| `APP_EMBED_FRAME_ANCESTORS`            | _(leer)_                                                                                      | Leer- oder Leerzeichen-/Komma-getrennte Liste erlaubter `https://`-Origins fuer `/embed`. Leer = fail-closed (`frame-ancestors 'none'`, `X-Frame-Options: DENY`).                                                                           |
| `APP_CRON_TOKEN`                       | _(leer)_                                                                                      | Geheimnis (`>= 16` Zeichen) fuer den Header `X-Cron-Token` an `POST /api/cron/spam-sync` und `POST /api/cron/payment-reminders`. Leer oder zu kurz = fail-closed HTTP `403`.                                                                |
| `APP_ANTIBOT_POW_ENABLED`              | `1` (`.env.test`: `0`)                                                                        | Aktiviert die selbst gehostete WebCrypto-SHA-256 Proof-of-Work-Challenge auf `/` und `/embed`.                                                                                                                                              |
| `APP_ANTIBOT_POW_DIFFICULTY`           | `14` (`.env.test`: `8`)                                                                       | Anzahl erforderlicher fuehrender Null-Bits (`1..24`) fuer `ProofOfWorkChallenge`.                                                                                                                                                           |
| `APP_ANTIBOT_MIN_SUBMIT_SECONDS`       | `3`                                                                                           | Mindestzeit in Sekunden zwischen Formularausgabe und Absenden (`BotProtectionPolicy`).                                                                                                                                                      |
| `APP_DNS_MX_CHECK_ENABLED`             | `1` (`.env.test`: `0`)                                                                        | Aktiviert die gecachte DNS-MX-/Null-MX-/A-AAAA-Pruefung in `PhpDnsMxChecker`.                                                                                                                                                               |
| `APP_DISPOSABLE_FEED_URL`              | `https://raw.githubusercontent.com/eramitgupta/disposable-email/master/disposable_email.json` | `https://`-URL fuer den Wegwerf-E-Mail-Sync (`DisposableDomainSyncService`, max. `5 MiB`, `.env.test`: `https://disposable.invalid/list.json`).                                                                                             |
| `APP_LEGACY_COMPAT_BOARD_HMAC_ENABLED` | `0`                                                                                           | Aktiviert optional den rueckbaubaren `LegacyCompat`-Modus fuer historische Vorstands-HMAC-Links auf `GET /check?code=...&token=...`.                                                                                                        |
| `APP_LEGACY_COMPAT_HMAC_SECRET`        | _(leer)_                                                                                      | Geheimnis fuer `LegacyBoardHmacVerifier` (nur wirksam bei `APP_LEGACY_COMPAT_BOARD_HMAC_ENABLED=1`).                                                                                                                                        |
| `APP_ASSOCIATION_NAME`                 | `"KGA e.V."`                                                                                  | Vereinsname fuer oeffentliche Seiten, Bestaetigungs-E-Mails und A4-PDFs.                                                                                                                                                                    |
| `APP_MAX_PLOT_NUMBER`                  | `1270`                                                                                        | Hoechste zulaessige Parzellennummer bei der Antragstellung (`PlotNumber`).                                                                                                                                                                  |
| `APP_PERMIT_CODE_PREFIX`               | `ZM`                                                                                          | Optionales Praefix fuer neu erzeugte Genehmigungscodes (`PermitCodeGenerator`).                                                                                                                                                             |
| `APP_USE_LONG_PERMIT_CODE`             | `0`                                                                                           | `0`: kompaktes Format mit 8-stelliger Zufallskomponente; `1`: Legacy-Langformat `<PREFIX>-<PLOT4>-<PLATE_OR_TYPE>-<RAND8>`.                                                                                                                 |
| `APP_MAIL_FROM`                        | `noreply@kga.local`                                                                           | Absenderadresse fuer oeffentliche Double-Opt-In-E-Mails.                                                                                                                                                                                    |
| `APP_CALENDAR_URL`                     | _(leer)_                                                                                      | Optionale Terminbuchungs-/Schluesselausgabe-URL fuer das A4-PDF.                                                                                                                                                                            |

**Produktiv-Hinweis (`.env.prod.local`):**

- Fuer jede Instanz einen kryptografisch zufaelligen 32-Byte-Schluessel erzeugen und **ausschliesslich** in `.env.prod.local` ablegen (niemals in `.env`, `.env.dev`, `.env.test` oder Git; bestehende `.env.prod.local` auf dem Server niemals ueberschreiben), z. B.:

```text
php -r "echo 'base64:' . base64_encode(random_bytes(32)) . PHP_EOL;"
```

Alternativ erzeugt `php -r "echo bin2hex(random_bytes(32)) . PHP_EOL;"` einen 64-stelligen Hex-Schluessel.

- Fuer WebAuthn Passkeys in `.env.prod.local` zwingend `WEBAUTHN_RP_ID`, `WEBAUTHN_RP_NAME` und `WEBAUTHN_ALLOWED_ORIGINS` (`https://`-Origin) hinterlegen. Ohne gueltige Werte verweigert `WebAuthnService` die Zeremonien fail-closed mit HTTP `503`.
- **Runtime-Abhaengigkeit (`composer.json`):** `spomky-labs/cbor-php` (`^3.5`) wurde von `require-dev` nach `require` hochgestuft, da `web-auth/webauthn-lib` den CBOR-Codec zur Laufzeit auch in `--no-dev`-Produktions-Builds benoetigt (in `composer-dependency-analyser.php` dokumentiert).
- **Bereinigung (`composer-dependency-analyser.php`):** Der fruehere `UNUSED_DEPENDENCY`-Ignore fuer `symfony/service-contracts` wurde entfernt, da `ResetInterface` nun aktiv von `DoctrineFieldEncryptionListener` genutzt wird.

## Schluesselrotation-Workflow (`app:security:rotate-encryption-key`)

Um `APP_ENCRYPTION_KEY` ohne Ausfallzeit und ohne Datenverlust zu wechseln:

1. Alten Wert von `APP_ENCRYPTION_KEY` an `APP_ENCRYPTION_PREVIOUS_KEYS` in `.env.prod.local` anhaengen (kommagetrennt bei mehreren Alt-Schluesseln).
2. Neuen 32-Byte-Schluessel als `APP_ENCRYPTION_KEY` setzen und Cache leeren (`composer cache-clear` bzw. `php bin/console cache:clear`).
3. Pflicht-Prueflauf ohne Schreibzugriff ausfuehren:

```text
php bin/console app:security:rotate-encryption-key --dry-run
```

4. Bei `0` Fehlern die atomare Neuverschluesselung ausfuehren:

```text
php bin/console app:security:rotate-encryption-key --execute
```

5. Optional zweiten `--dry-run` ausfuehren (muss `0` zu rotierende Eintraege melden), danach kann der Alt-Schluessel aus `APP_ENCRYPTION_PREVIOUS_KEYS` entfernt werden (bei laufender Blind-Index-Suche erst nach Re-Indexierung der betroffenen Spalten).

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

## CLI-Kommando & Cron-Endpunkt: Wegwerf-E-Mail-Sync (Phase 3B)

- **CLI (`SyncDisposableDomainsCommand`):** `php bin/console app:system:sync-spam-domains` synchronisiert `disposable_email_domains` aus `APP_DISPOSABLE_FEED_URL` (`https://`, max. `5 MiB`, `5 s` Timeout, JSON-Array/Map oder zeilenbasierte Textliste) unter dem Akteur `AuditActor::systemCron('cli')`. Manuelle Eintraege (`source = 'manual'`) und `builtin`-Zeilen bleiben unangetastet.
- **HTTP-Cron (`SpamSyncCronController`):** `POST /api/cron/spam-sync` fuer Shared Webhosting ohne SSH/Cron-CLI. Verlangt `APP_CRON_TOKEN` (`>= 16` Zeichen) ausschliesslich im Header `X-Cron-Token` (`hash_equals()`), lehnt Query-Parameter pauschal mit HTTP `403` ab und unterliegt dem Limiter `cron_spam_sync` (`10 / 15 minutes`).

## CLI-Kommando & Cron-Endpunkt: Automatische Zahlungserinnerungen (Phase 5B)

- **CLI (`SendPaymentRemindersCommand`):** `php bin/console app:finance:send-payment-reminders` versendet faellige Zahlungserinnerungen (7-Tage-Cooldown) unter `AuditActor::systemCron('cli')`. Mit `--dry-run` wird ausschliesslich die Anzahl zu versendender und zu ueberspringender Erinnerungen ausgegeben (`FinancePaymentService::previewBatchDueReminders()`), ohne E-Mails zu versenden.
- **HTTP-Cron (`PaymentRemindersCronController`):** `POST /api/cron/payment-reminders` fuer Shared Webhosting ohne SSH/Cron-CLI. Verlangt `APP_CRON_TOKEN` (`>= 16` Zeichen) ausschliesslich im Header `X-Cron-Token` (`hash_equals()`), lehnt Query-Parameter pauschal mit HTTP `403` ab, unterliegt dem Limiter `cron_payment_reminders` (`10 / 15 minutes`) und erzwingt `Cache-Control: no-store, private` + `Referrer-Policy: no-referrer`. Ausfuehrung erfolgt unter `AuditActor::systemCron('http_cron')` und liefert `{status, sentCount, skippedCount}`.

## Qualitaets- & Test-Kommandos

- Schnelles Entwicklungs-Gate: `composer check-fast` (17/17 Checks ohne Vite-Build und ParaTest)
- Gezielter Einzeltest: `composer test-single <pfad>`
- Intelligenter Auto-Fixer (geaenderte Dateien): `composer fix` (Optionen: `--no-rector`, `--all`, `--with-twig`)
- Biome-Pruefung (Frontend & Markdown): `npm run chk:biome` (`--error-on-warnings`, 0 Warnungen)
- ASCII-Pruefung (`scripts/check-ascii.php`): `composer check-ascii` (abhaengigkeitsfreier Validator, ersetzt ad-hoc `php -r`-Aufrufe). Prueft standardmaessig rekursiv alle `*.md`-Dateien unter `docs/` (versteckte Ordner werden uebersprungen) oder explizite Datei-/Ordner-Argumente auf strenges ASCII (`TAB`, `LF`, `CR`, `0x20-0x7E`). Exit-Codes: `0` (OK), `1` (Verstoesse), `2` (ungueltiger Pfad).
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
   - `source.directories`: umfasst `src/SharedKernel/Domain`, `src/Identity/Domain`, `src/Permit/Domain`, `src/Voucher/Domain`, `src/Finance/Domain`, seit Phase 5A **`src/Reporting/Domain`** und seit Phase 2B auch **`src/System/Domain`**.
   - `testFrameworkOptions`: `--testsuite=Unit --do-not-cache-result` (verhindert veraltete PHPUnit-Result-Caches zwischen Mutanten-Laeufen).
   - `initialTestsPhpOptions`: `-d pcov.enabled=1 -d pcov.directory=src -d xdebug.mode=off -d opcache.enable_cli=0`.

## Test-Architektur & High-Speed-Isolation

- **ParaTest-Worker-Isolation (`TEST_TOKEN`):** `App\Kernel::getCacheDir()` trennt Cache-Ordner (`var/cache/test_w<token>`), SQLite-Datei (`%kernel.cache_dir%/data_test.db`), Cache-Prefix und Monolog-Logs strikt pro Worker.
- **SQLite-Template-DB-Copy:** `tests/Functional/DatabaseWebTestCase.php` erzeugt pro Worker einmalig eine Schema-Hash-gebundene SQLite-Vorlage (`<dbPath>.<sha256-16>.template.db`) und setzt Datenbanken zwischen Tests per `copy()` zurueck. Fuer MariaDB (`composer test-mariadb`) und `:memory:` greift `TestDatabaseCleaner::dropAllTables()`.
- **E2E-Bootstrap (`scripts/e2e-bootstrap.php`):** Legt neben dem Superadmin (`admin` via `app:identity:bootstrap-superadmin`, mit real AES-256-GCM-verschluesseltem deterministischem TOTP-Secret und 4 Notfall-Codes) sowie dem Standard-Testbenutzer `inspector` (`role_inspector`, ohne MFA) sieben dedizierte Superadmin-Konten (`admin_light`, `admin_dark`, `admin_mobile`, `admin_passkey`, `admin_permits`, `admin_finance`, **`admin_email_templates`**) mit eigenen TOTP-Secrets in der isolierten E2E-SQLite-Datenbank an. So werden 30-Sekunden-TOTP-Replay-Kollisionen zwischen parallelen/aufeinanderfolgenden Playwright-Specs ausgeschlossen. `APP_ENCRYPTION_KEY` und `APP_BLIND_INDEX_KEY` werden aus Umgebung oder `.env.test` geladen. Seit Phase 2B seedet das Skript zwei repraesentative `audit_logs`-Eintraege (`auth.login.success` als `staff` und `role.updated` als `superadmin`). Seit Phase 3C seedet es zusaetzlich drei real AES-256-GCM-verschluesselte `permits` inkl. HMAC-Blind-Indizes (`E2E3C001` aktiver PKW `B-AB 1234` auf Parzelle `42`, `E2E3C002` Carsharing ohne festes Kennzeichen auf Parzelle `42`, `E2E3C003` gesperrter unbezahlter PKW `BAR-XY 99` auf Parzelle `7`) und exportiert deren Metadaten im E2E-Fixture unter `permits`. Seit Phase 4A seedet es ausserdem zwei Gutscheine (`KGA-TEST-50` mit `50 %` Rabatt, `2/25` genutzt, alle Vorlagen und `KGA-FREE-100` als Freigutschein `0/10` fuer `std_7`) und exportiert deren Codes unter `vouchers` (`percentCode`, `freeCode`). Seit Phase 4B seedet es vier deterministische Einmal-Magic-Link-Tokens fuer `anna.e2e@example.test` (nur SHA-256-Hashes in `history_access_tokens`, Gueltigkeit `+2 h`) und exportiert sie im E2E-Fixture unter `history` (`selfServiceToken`, `axeLightToken`, `axeDarkToken`, `mobileToken`, `applicantEmail`, `permitCode: E2E3C001`). Seit Phase 5A seedet es zusaetzlich drei Finanz-Testgenehmigungen fuer den Jahreswechsel- und Mahn-Test (`E2EFIN26` bezahlt `2026-12-31 22:30:00 UTC` = `2026-12` CET `10,00 EUR`, `E2EFIN27` bezahlt `2026-12-31 23:15:00 UTC` = `2027-01` CET `50,00 EUR`, sowie `E2EFINOD` ueberfaellig/unbezahlt `5,00 EUR`) und exportiert deren Referenzen im E2E-Fixture unter `finance` (`rollover2026Code`, `rollover2027Code`, `overduePermitId`, `overduePermitCode`). Seit Phase 5B wird zusaetzlich `adminAccounts.emailTemplates` fuer `email-templates.spec.ts` exportiert.
- **Guard-, Phase-1A-, Phase-1B-1-, Phase-1B-2-, Phase-2A-, Phase-2B-, Phase-3A/3B/3C-, Phase-4A-, Phase-4B-, Phase-5A- & Phase-5B-Suites:**
  - `SecurityHardeningTest` (Header inkl. `/dashboard`, `/profile`, `/users`, `/roles`, `/avatars`, `/login/2fa`, `/account/security`, `/account/step-up`, `/system/audit-log`, **`/system/email-templates`**, **`/system/email-templates/payment_reminder/edit`**, `/permits`, `/permits/lookup`, `/permits/create`, `/vouchers`, `/vouchers/create`, `/history`, `/history/access?token=...` (`303 -> /history`, `no-referrer`, `no-store`), `/history/pdf/{id}` (`403`, `nosniff`, `no-referrer`, `no-store`), `/finance`, anonyme `POST /finance/export/csv` (`302 -> /login`, `no-store`), sowie seit Phase 5B **`GET /api/cron/payment-reminders`** (`405`) und **`POST /api/cron/payment-reminders`** (`403`, `no-store`, `no-referrer`), HTTP `401` JSON + `no-store` fuer anonyme `POST /api/session/keepalive`, HTTP `403` + `no-store` fuer `POST /login/passkey/options` ohne gueltiges CSRF-Token, Twig-CSP-Scan, 0 `<dialog>` in Tabellen)
  - `MigrationsSchemaSyncTest`
  - `NPlusOneQueryGuardTest` (auch in `scripts/test-mariadb.php`; seit Phase 2B inkl. `delta === 0`-Pruefung fuer `/system/audit-log` beim Skalieren von 2 auf 8 Eintraege, `<= 8` SQL-Queries; seit Phase 3C zusaetzlich `delta === 0`-Pruefung fuer `GET /permits` (`<= 6` Queries) und `POST /permits/lookup` (`<= 5` Queries) beim Skalieren von 2 auf 8 Genehmigungen auf Parzelle `42`; seit Phase 4A zusaetzlich `delta === 0`-Pruefung fuer `GET /vouchers` (`<= 5` Queries) beim Skalieren von 2 auf 8 Gutscheinen; seit Phase 4B zusaetzlich `delta === 0`-Pruefung fuer `GET /history/overview` (`<= 3` Queries) beim Skalieren von 2 auf 8 Genehmigungen desselben Antragstellers; seit Phase 5A zusaetzlich `delta === 0`-Pruefung fuer `GET /finance?year=2026&status=all` (`<= 8` Queries) beim Skalieren von 8 auf 14 Genehmigungen mit gesetztem `paid_at`; seit Phase 5B zusaetzlich **`delta === 0`-Pruefung fuer `GET /system/email-templates` (`<= 4` Queries)** beim Skalieren von 0 auf 4 DB-Overrides)
  - `tests/Functional/Identity/Phase1AWorkflowTest.php` (ebenfalls in `scripts/test-mariadb.php`)
  - `tests/Functional/Identity/Phase1B1SecurityWorkflowTest.php` (ebenfalls in `scripts/test-mariadb.php`)
  - `tests/Functional/Identity/Phase1B2PasskeyWorkflowTest.php` (ebenfalls in `scripts/test-mariadb.php`)
  - `tests/Functional/SharedKernel/Phase2AEncryptionAndRotationWorkflowTest.php` (ebenfalls in `scripts/test-mariadb.php` Smoke-Liste; prueft CLI `--dry-run` / `--execute`, Idempotenz, Key-Ring-Rotation `v1:` -> `v2:<keyId8>:` und Blind-Index-Lookup)
  - `tests/Functional/System/Phase2BAuditLogWorkflowTest.php` (ebenfalls in `scripts/test-mariadb.php` Smoke-Liste; prueft Identity-Event-Verdrahtung, Rollen-Momentaufnahme, Secret-Redaktion, Fail-Closed-Filter inkl. manipuliertem `?include_superadmin=1` und `/system/audit-log`-Workflow)
  - `tests/Functional/Permit/Phase3APermitPersistenceAndRotationTest.php` (ebenfalls in `scripts/test-mariadb.php` Smoke-Liste; prueft Persistenz, Feldverschluesselung, Blind-Index-Lookup, Kollisionspruefung, DSGVO-Anonymisierung mit echtem `NULL` sowie Key-Rotation und Dry-Run-Abbruch bei korrupten Zeilen fuer `permits` und `pending_permit_verifications`)
  - `tests/Functional/Permit/Phase3BPublicPermitAndAntiSpamWorkflowTest.php` (ebenfalls in `scripts/test-mariadb.php` Smoke-Liste; nutzt `tests/Support/FakeHttpClient.php`; prueft `/`, `/embed` inkl. fail-closed `frame-ancestors`, `POST /api/permit/{price-preview,date-info}`, 4-Layer-Anti-Bot/PoW-Replay/Content-Spam/Wegwerf-Mail/MX, Double-Opt-In `/verify` mit tokenfreiem `303`-PRG-Redirect, sessiongebundenes Dompdf-PDF `/permit/pdf`, `/check?code=...` inkl. Public-vs.-Staff & `LegacyCompat`-HMAC sowie `POST /api/cron/spam-sync` und `app:system:sync-spam-domains`)
  - `tests/Functional/Permit/Phase3CAdminPermitWorkflowTest.php` (ebenfalls in `scripts/test-mariadb.php` Smoke-Liste; prueft RBAC & Zero-403-Links fuer Konten ohne `permits.view` sowie Read-Only-Pruefer `role_inspector` inkl. E-Mail-Maskierung, Zero-PII-in-URL-`POST`-Schnellsuche & Session-Listensuche, manuelle Anlage/Bearbeitung mit Blind-Index-Resync, Zahlungsstatus-Wechsel, Sperren/Entsperren, Archivieren, Step-Up-erzwungenes Stornieren & DSGVO-Anonymisieren, Staff-PDF-Abruf und nicht-PII-Audit-Logs)
  - `tests/Functional/Voucher/Phase4AVoucherWorkflowTest.php` (ebenfalls in `scripts/test-mariadb.php` Smoke-Liste; prueft Admin-CRUD, Stapel-Erstellung `1..50`, RBAC/Zero-403-Links, Step-Up-Loeschung, Checkout-Vorschau, `/verify`-Einloesung, Ausblenden des Zahlungshinweises bei `0,00 EUR`, **TOCTOU-Wettlaufbedingungen** bei aufgebrauchten/deaktivierten Gutscheinen sowie **Double-Click-Verifikation** ueber atomaren Claim)
  - `tests/Functional/Permit/Phase4BHistoryPortalWorkflowTest.php` (ebenfalls in `scripts/test-mariadb.php` Smoke-Liste; prueft non-enumerating `POST /history` inkl. identischem Rate-Limit-Verbrauch `5/15m`, atomaren Einmal-Verbrauch von Magic-Link-Tokens, tokenfreien `303`-PRG-Redirect auf `/history/overview`, Ausblenden interner Kommentare/Sperrgruende, IDOR- und Empty-Session-Schutz auf `/history/pdf/{id}`, `POST /history/logout` sowie nicht-PII `history.*`-Audit-Logs)
  - `tests/Functional/Finance/Phase5AFinanceAndAnalyticsWorkflowTest.php` (ebenfalls in `scripts/test-mariadb.php` Smoke-Liste; prueft RBAC/Zero-403-Links, `privacy.finance.view`-/`privacy.emails.view`-Maskierung, Jahreswechsel-Umsatzbuchungen, Zahlungsverbuchung, Einzel-/Sammel-Zahlungserinnerungen inkl. 7-Tage-Cooldown und `force_manual`, sanitized CSV/DATEV-Export sowie nicht-PII `finance.*`-Audit-Events)
  - `tests/Functional/System/Phase5BEmailTemplatesAndCronWorkflowTest.php` (ebenfalls in `scripts/test-mariadb.php` Smoke-Liste; prueft RBAC/Zero-403-Links fuer `system.settings.manage`, Zero-SSTI/Validation-Ablehnung `422`, sichere Vorschau, DB-Override-Auslieferung in ausgehenden E-Mails, Reset auf Standard, nicht-PII `system.email_template.*`-Audit-Events, fail-closed `POST /api/cron/payment-reminders` inkl. Header-Token/Query-Rejection/Rate-Limit sowie CLI `app:finance:send-payment-reminders` inkl. `--dry-run`)
  - `tests/Unit/Reporting/Domain/*` (`RevenueAnalyticsCalculatorTest`, `RevenueChartViewBuilderTest`, `CsvFormulaSanitizerTest`, `EmailMaskerTest`; `src/Reporting/Domain` ist im `infection.json5`-Scope enthalten)
  - `tests/Unit/Voucher/Domain/*` (`VoucherDiscountCalculatorTest`, `VoucherCodeGeneratorTest`; `src/Voucher/Domain` ist im `infection.json5`-Scope enthalten)
  - `tests/Unit/Identity/Domain/*` (`AccessPolicyTest`, `Base32CodecTest`, `EffectivePermissionsTest`, `MfaPolicyTest`, `PermissionCatalogTest`, `RecoveryCodeServiceTest`, `RoleIdTest`, `SafeRedirectPathTest`, `TotpGeneratorTest`, `UsernameTest`)
  - `tests/Unit/Permit/Domain/*` (Phase 3A: `OpeningHoursAndHolidayResolverTest`, `PermitCheckEvaluatorTest`, `PermitCodeGeneratorTest`, `PermitFinancialCalculatorTest`, `PermitLifecyclePolicyTest` - in Phase 3C um `assertCanMarkUnpaid()`-Assertions ergaenzt -, `PermitTemplateCatalogTest` - `750` Mutanten, `703` getoetet, `100%` Mutation Code Coverage, `93.73%` Covered Code MSI; Phase 3B ergaenzt: `BotProtectionPolicyTest`, `ContentSpamFilterTest`, `EmailDomainPolicyTest`, `LegacyBoardHmacVerifierTest`, `ProofOfWorkChallengeTest` - **`272/288` Mutanten getoetet, `94.44%` MSI, `100%` Mutation Code Coverage**)
  - `tests/Unit/Permit/Infrastructure/PhpDnsMxCheckerTest.php` (RFC-7505 Null-MX, A/AAAA-Fallback, fail-safe bei transientem DNS-Fehler, Caching)
  - `tests/Unit/SharedKernel/Domain/*` (`EmailAddressTest`, `LicensePlateTest`, `MoneyCentsTest`, `PlotNumberTest`, `VoucherCodeTest`)
  - `tests/Unit/SharedKernel/Infrastructure/Crypto/*` (`Aes256GcmSecretEncryptorTest` inkl. Key-Ring/`needsReencryption`, `DoctrineFieldEncryptionListenerTest`, `HmacBlindIndexServiceTest`)
  - `tests/Unit/System/Domain/*` (`AuditContextRedactorTest`, `AuditLogFilterTest`, `AuditVisibilityPolicyTest` sowie seit Phase 5B **`EmailTemplateCatalogTest`** und **`EmailTemplateRendererTest`** - **`88/92` Mutanten getoetet, `100%` Mutation Code Coverage, `95.65%` Covered Code MSI**) sowie `tests/Unit/System/Infrastructure/Persistence/Entity/AuditLogEntityTest.php`
  - `tests/Unit/SharedKernel/Infrastructure/Http/SecurityHeadersSubscriberTest.php` (seit Phase 5A inkl. `testFinanceAndReportsRoutesEnforceNoStorePrivateCache()` fuer `/finance`, `/finance/export/csv` und `/reports`; seit Phase 5B inkl. **`testCronEndpointsEnforceNoStoreAndNoReferrerHeaders()`** fuer `/api/cron/payment-reminders` und `/api/cron/spam-sync`) und `tests/Functional/DevWebDebugToolbarTest.php` (Dev-Toolbar-CSP- und `/_profiler/vite`-Regressionstests)
  - `tests/Frontend/app-shell.test.ts`, `tests/Frontend/session-idle.test.ts`, `tests/Frontend/passkeys.test.ts`, `tests/Frontend/permit-apply.test.ts` (inkl. `voucher_code`), `tests/Frontend/pow-solver.test.ts` und `tests/Frontend/voucher-form.test.ts`
  - `accessibility-axe.spec.ts` (Light & Dark WCAG 2.1 AA, inkl. `/`, `/check`, `/history`, `/history/overview`, `/login`, `/system/audit-log`, **`/system/email-templates`**, **`/system/email-templates/payment_reminder/edit`**, `/permits`, `/permits/lookup`, `/permits/create`, `/vouchers`, `/vouchers/create`, `/finance`), `mobile-overflow.spec.ts` (`360px`, inkl. `/`, `/check`, `/history`, `/history/overview`, `/login`, `/system/audit-log`, **`/system/email-templates`**, **`/system/email-templates/payment_reminder/edit`**, `/permits`, `/permits/lookup`, `/permits/create`, `/vouchers`, `/vouchers/create`, `/finance`), `email-templates.spec.ts` (Login als `admin_email_templates`, Sidebar-Link `/system/email-templates`, Bearbeiten von `payment_reminder`, sichere Vorschau ohne Speichern, Speichern -> Badge `Angepasst`, Reset via `<dialog id="email-template-reset-dialog">` -> wieder `Standard`), `finance-analytics.spec.ts` (Login als `admin_finance`, Navigation ueber Sidebar `/finance`, strikte CSP-SVG-Diagramme + 12-Monats-Begleittabelle, Jahreswechsel-Pruefung `2026` `E2EFIN26` `10,00 EUR` in `2026-12` vs. `2027` `E2EFIN27` in `2027-01`, Oeffnen/Schliessen von `#finance-mark-paid-dialog` fuer `E2EFINOD`), `history-self-service.spec.ts` (Magic-Link `/history/access?token=...` -> tokenfreier `303`-PRG-Redirect auf `/history/overview`, Sichtbarkeit von `E2E3C001` und PDF-Link, Ausschluss interner Notizen, `POST /history/logout` -> Sperre von `/history/overview`), `public-permit-apply.spec.ts` (Progressive Disclosure `PKW` -> `LKW`, Live-`POST`-Preisvorschau `3,00 EUR` -> `10,00 EUR` sowie Gutschein `KGA-TEST-50` -> `5,00 EUR` mit `-5,00`-Rabattzeile und Feedback `50 % Rabatt`), `admin-permits-lookup.spec.ts` (Login als `admin_permits`, Dashboard-`POST`-Schnellsuche `bab1234` -> Parzelle `42` & `0042` -> `B-AB 1234` + `Wechselndes Fahrzeug` ohne PII in der URL, Detailansicht + natives `#permit-suspend-dialog`, `/permits`-Session-Suche + Reset per `POST`), `security-mfa-and-idle.spec.ts` (realer TOTP-Login, `/account/security`, Idle-Warndialog + `POST /api/session/keepalive`, `BroadcastChannel`-Multi-Tab-Logout) und `passkeys-webauthn.spec.ts` (realer Chromium-CDP-Virtual-Authenticator `ctap2`/`internal` auf `http://localhost:8089`: Registrierung, Axe-Audit, passwortloser Login direkt zu `/dashboard` ohne `/login/2fa`, Passkey-Step-Up und Loeschung via `#passkey-delete-dialog`).

## Hosting & Deployment (Shared Webhosting / VServer)

- Kein Node.js und kein Docker auf dem Zielserver noetig; Document Root ist `public/`.
- `.github/workflows/release.yml` (manuelles `workflow_dispatch`) prueft das volle Quality-Gate, baut `public/build/` und `--no-dev --optimize-autoloader --classmap-authoritative` Vendor und uebertraegt per FTPS (`dangerous-clean-slate: false`).
- `.env.prod.local`, `var/`, `data/` werden auf dem Zielserver niemals ueberschrieben; Dev-/Test-Dateien sowie `release_notes/` und `CHANGELOG.md` sind vom Upload ausgeschlossen.
- **Assets:** Moderne Web-Assets werden ausschliesslich ueber **Vite 8** nach `public/build/` erzeugt. Die frueheren `.gitignore`- und `release.yml`-Sonderregeln fuer die Legacy-Verzeichnisse `public/assets/css/`, `public/assets/js/` und `public/assets/img/test/` wurden bereinigt (entfernt); statische Bilder wie das Vereinslogo, Icons und Favicons liegen unter `public/assets/img/`.
