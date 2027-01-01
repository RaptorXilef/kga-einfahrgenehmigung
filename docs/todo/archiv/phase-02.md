# Phase 2: SharedKernel, Crypto-Key-Ring, Rotation & Vereinheitlichtes Audit-Log

**Status:** Abgeschlossen (2A und 2B vollstaendig umgesetzt)

## Checkliste

- [x] **2A** - Clean-Room `SharedKernel/Domain`-Value-Objects, versionierter AES-256-GCM-Key-Ring (`v1:` + `v2:<keyId8>:`), HKDF-HMAC-Blind-Index, selektives `#[EncryptedField]` + `DoctrineFieldEncryptionListener`, sichere Schluesselrotation + CLI `app:security:rotate-encryption-key` & `scripts/check-ascii.php` (`0` DB-Migrationen)
- [x] **2B** - Vereinheitlichtes Audit-Log mit Akteur-/Rollen-/Superadmin-Filterflags (`actor_type`, `actor_role_id/name`, `is_superadmin_event`), Identity-Event-Verdrahtung und `/system/audit-log`-Oberflaeche (Variante A)

## Umsetzungsprotokoll (append-only)

### Phase 2A - SharedKernel VOs, Key-Ring-Verschluesselung, Blind-Index, Rotation & ASCII-Validator

- **Datenbank-Migrationen:** `0` neue Migrationen (nutzt bestehende Spalte `users.totp_secret_encrypted`).
- **Clean-Room-Domain (`src/SharedKernel/Domain/`):**
  - Value Objects ergaenzt: `EmailAddress`, `LicensePlate` (Separator-Erhalt, Longest-Prefix-KBA-Erkennung, `E`/`H`-Suffixe, Auslands-Fallback, `toNormalized()` fuer Blind-Index), `MoneyCents` (exakte Ganzzahl-Cent-Arithmetik inkl. Ueberlaufschutz & Rundung), `PlotNumber` (inkl. `toLegacyPadded4()`, ohne Platzhalter `'0'`), `VoucherCode` (ergaenzend zu `PermitCode`).
  - Keine Legacy-Platzhalter (`'---'`, `'XXX-XX 9999'`, Parzelle `'0'`) in der Domain; optionale Kennzeichen / DSGVO-Anonymisierung ueber nullable Spalten + `is_anonymized = true`.
  - Neues reines Property-Attribut `src/SharedKernel/Domain/Attribute/EncryptedField.php`.
- **Contracts (`src/Contracts/Crypto/`):**
  - `SecretEncryptorInterface` erweitert um `needsReencryption(string $ciphertext): bool`.
  - Neu: `BlindIndexInterface`, `SecretRotationParticipantInterface`, `SecretRotationParticipantReport`, `SecretRotationReport`.
- **Crypto, Blind-Index & Doctrine-Listener (`src/SharedKernel/Infrastructure/Crypto/`):**
  - `EncryptionKeyParser` (`KEY_LENGTH = 32`, `base64:` oder 64 Hex-Zeichen, `computeKeyId()` = 8 Hex-Zeichen SHA-256).
  - `Aes256GcmSecretEncryptor` mit versioniertem Key-Ring: liest `v1:` und `v2:<keyId8>:`, schreibt `v2:<keyId8>:`, unterstuetzt `APP_ENCRYPTION_PREVIOUS_KEYS`, verschluesselt bedingungslos ohne Praefix-Bypass.
  - `HmacBlindIndexService` mit HKDF-SHA256-Subkey (`kga-blind-index-v1`), optionalem `APP_BLIND_INDEX_KEY`, laengenpraefixiertem Kontext (`<len>:<context>\0<normalizedValue>`), `computeAllForLookup()` ueber Alt-Schluessel und zeitkonstantem `matches()`.
  - `DoctrineFieldEncryptionListener` (`onFlush` bedingungslos verschluesseln + `recomputeSingleEntityChangeSet()`, `postFlush` Klartext-Wiederherstellung, `postLoad` Entschluesselung, `onClear` + `ResetInterface`). `UserEntity::$totpSecretEncrypted` bleibt bewusst ohne `#[EncryptedField]`.
- **Schluesselrotation & CLI:**
  - `SecretRotationService` fuehrt vor jeder Schreibtransaktion zwingend einen vollstaendigen Dry-Run ueber alle per `_instanceof` getaggten `app.secret_rotation_participant`-Dienste aus und rotiert bei `--execute` atomar in einer DBAL-Transaktion.
  - `UserTotpSecretRotationParticipant` (`identity.user_totp_secrets`) und `RotateEncryptionKeyCommand` (`app:security:rotate-encryption-key`, `--dry-run` Standard / `--execute`).
- **Tooling & Tests:**
  - `scripts/check-ascii.php` / `composer check-ascii` als abhaengigkeitsfreier ASCII-Validator fuer `docs/` (und optionale CLI-Pfade).
  - `composer-dependency-analyser.php`: obsoleten Ignore fuer `symfony/service-contracts` entfernt (`ResetInterface` aktiv genutzt).
  - Neue Unit-Tests unter `tests/Unit/SharedKernel/Domain/` (`EmailAddressTest`, `LicensePlateTest`, `MoneyCentsTest`, `PlotNumberTest`, `VoucherCodeTest`) und `tests/Unit/SharedKernel/Infrastructure/Crypto/` (`DoctrineFieldEncryptionListenerTest`, `HmacBlindIndexServiceTest`, erweitertes `Aes256GcmSecretEncryptorTest`).
  - Neuer Funktionaltest `tests/Functional/SharedKernel/Phase2AEncryptionAndRotationWorkflowTest.php` in `scripts/test-mariadb.php` aufgenommen.
  - Mutation-Testing-Ergebnis (Phase 2A): **100 % Mutation Code Coverage**, **92 % Covered Code MSI**, **`335/362` Mutanten getoetet**.
- **Dokumentation:**
  - Neu: `docs/entwickler/02-domain-rechenkern-und-datenmodell.md` (verlinkt in `docs/entwickler/README.md` und `docs/README.md`).
  - Aktualisiert: `docs/entwickler/03-sicherheit-authentifizierung-und-verschluesselung.md`, `docs/entwickler/05-entwicklung-tests-migrationen-und-deployment.md`, `docs/todo/00-projekt-ueberblick.md`, `docs/todo/04-roadmap-und-workflow.md`.

### Phase 2B - Vereinheitlichtes Audit-Log, Cross-Slice-Port, Identity-Events & `/system/audit-log`

- **Datenbank-Migration:** `migrations/Version20270102000100.php` (`audit_logs`-Tabelle idempotent fuer MariaDB 10.4+/MySQL und SQLite, inkl. Rollen-Momentaufnahme `actor_role_id`/`actor_role_name`, `is_superadmin_event`, Komposit-Index `idx_audit_logs_sa_occurred (is_superadmin_event, occurred_at)`, keine SQL-Defaults auf `JSON`/`TEXT`).
- **Cross-Slice-Port (`src/Contracts/Audit/`):** `AuditActorType` (`superadmin`, `staff`, `applicant`, `system_cron`, `anonymous`), `AuditActor`, `AuditEntry`, `AuditLoggerInterface` (DI-Alias in `config/services.yaml` auf `DoctrineAuditLogger`).
- **Reine Domain (`src/System/Domain/`, neuer Deptrac-Layer `SystemDomain`):**
  - `AuditContextRedactor` (rekursive, case-insensitive Secret-Redaktion mit `[REDACTED]`, Tiefen-/Laengen-/Element-Begrenzung `MAX_DEPTH = 6`, `MAX_STRING_LENGTH = 500`, `MAX_ITEMS_PER_LEVEL = 50`).
  - `AuditVisibilityPolicy` (Superadmin-Ereignisse immer persistieren, fail-closed Abfrage/UI-Aufloesung auch bei manipuliertem `?include_superadmin=1`).
  - `AuditLogFilter` (normalisierte Filter, ISO-Datumsvalidierung inkl. automatischem Tausch bei `dateFrom > dateTo`, Paginierung `10..100`, Standard `25`).
  - `src/System/Domain` in `infection.json5` aufgenommen; `deptrac.yaml` trennt `SystemDomain` (0 Symfony-/Doctrine-Abhaengigkeiten) von `System`.
- **Persistenz, Logging & Event-Verdrahtung:**
  - `AuditLogEntity` und `AuditLogRepository` (`findPaginated()`, `findDistinctRoles()`/`findDistinctActions()` via `SELECT DISTINCT` auf `audit_logs` ohne Kopplung an `Identity`, Zeitzonen-Konvertierung `Europe/Berlin` -> UTC).
  - `DoctrineAuditLogger` schreibt direkt via DBAL `insert()` (stoert weder aktive Doctrine-`UnitOfWork` noch fehlgeschlagene Auth-Flows).
  - `PermissionCatalog::SYSTEM_AUDIT_VIEW` (`system.audit.view`) als Konstante ergaenzt; `SecurityUser::toAuditActor()` hinzugefuegt.
  - `AuthAuditSubscriber` (`LoginSuccessEvent`, `LoginFailureEvent`, `LogoutEvent`; `/login/passkey/verify` delegiert an `PasskeyController`), alle 7 Identity-Controller (`AccountSecurityController`, `PasskeyController`, `ProfileController`, `RoleController`, `StepUpController`, `TwoFactorController`, `UserController`) sowie `RotateEncryptionKeyCommand` verdrahtet.
  - `/system` in `SecurityHeadersSubscriber::requiresNoStoreCache()` aufgenommen.
- **Variante-A-Oberflaeche:**
  - `AuditLogController` (`GET /system/audit-log`, `#[IsGranted('system.audit.view')]`), `templates/system/audit_log.html.twig` (Filterleiste, bedingte Checkbox `"Superadmin-Eintraege einblenden"` + `(i)`-Tipp, responsive Tabelle, aufklappbares `<details><pre><code>` ohne `|raw`, Paginierung).
  - Bedingter Seitenleisten-Eintrag **System -> Protokoll** in `templates/layout/app.html.twig` (`is_granted('system.audit.view')`); ergaenzende Token-basierte CSS-Klassen in `assets/styles/app.css`.
- **Tests & E2E:**
  - Neue Unit-Tests: `AuditContextRedactorTest`, `AuditLogFilterTest`, `AuditVisibilityPolicyTest`, `AuditLogEntityTest`.
  - Neuer Funktionaltest `tests/Functional/System/Phase2BAuditLogWorkflowTest.php` (in `scripts/test-mariadb.php` Smoke-Liste aufgenommen).
  - `NPlusOneQueryGuardTest` (`delta === 0` fuer `/system/audit-log`), `SecurityHardeningTest` (`/system/audit-log` `no-store` & CSP), `scripts/e2e-bootstrap.php` (Seed-Eintraege `staff` + `superadmin`), `accessibility-axe.spec.ts` und `mobile-overflow.spec.ts` um `/system/audit-log` erweitert.
- **Dokumentation:**
  - Neu: `docs/benutzerhandbuch/04-protokoll-und-nachvollziehbarkeit.md` (verlinkt in `docs/benutzerhandbuch/README.md` und `docs/README.md`).
  - Aktualisiert: `docs/rollen-und-berechtigungsgruppen.md`, `docs/entwickler/01-architektur-und-slices.md`, `docs/entwickler/03-sicherheit-authentifizierung-und-verschluesselung.md`, `docs/entwickler/04-frontend-styling-und-csp.md`, `docs/entwickler/05-entwicklung-tests-migrationen-und-deployment.md`, `docs/entwickler/README.md`, `docs/url-uebersicht.md`, `docs/todo/04-roadmap-und-workflow.md`.
- **Archivierungshinweis:** `docs/todo/phasen/phase-02.md` wird vor dem Commit manuell per `git mv` nach `docs/todo/archiv/` verschoben.
