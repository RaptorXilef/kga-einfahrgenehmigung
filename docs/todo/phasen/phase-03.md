# Phase 3 - Permit-Domain, Public Flow, `/embed` & Admin-Verwaltung

**Status:** In Arbeit (3A abgeschlossen, 3B und 3C offen)

## Checkliste

- [x] **3A - Reiner `Permit/Domain`-Rechenkern, Migration & Feldverschluesselung:** Reiner `Permit/Domain`-Layer (`0` Symfony-/Doctrine-Abhaengigkeiten), Multi-Platform-Migration `Version20270103000100` (`permits` & `pending_permit_verifications`), `#[EncryptedField]`-Entities + Blind-Index-Repositories sowie `PermitFieldSecretRotationParticipant` (`permit.encrypted_fields`).
- [ ] **3B - Oeffentlicher Antragsfluss, `/embed`, `/verify` & `/check`:** Oeffentliches Formular `/`, einbettbares `/embed` mit `frame-ancestors`-Allowlist, 4-stufiger DSGVO-konformer Anti-Bot-/Anti-Fakemail-Schutz inkl. `disposable_email_domains`, Double-Opt-In `/verify` mit tokenfreiem `303`-PRG-Redirect (`Referrer-Policy: no-referrer`, `Cache-Control: no-store, private`), `/check?code=...` mit entfernbarem `LegacyCompat`-HMAC-Flag sowie modernisiertes Dompdf-A4-PDF + lokaler QR-Code.
- [ ] **3C - Admin-Verwaltung `/permits` & Schnellsuche:** Admin-Oberflaeche `/permits`, CSRF-geschuetzte `POST`-Schnellsuche `Kennzeichen <-> Parzelle` (0 PII in URLs) auf `/dashboard` und `/permits/lookup`, bedingte Sidebar-Gruppe, N+1-Guard sowie Playwright-E2E (WCAG 2.1 AA Light/Dark & `360px` Zero Overflow).

## Umsetzungsprotokoll (append-only)

### 2027-01-01 - Phase 3A abgeschlossen

- **Reine Domain-Schicht (`src/Permit/Domain/`, 0 Symfony-/Doctrine-Abhaengigkeiten):**
  - Enums: `PermitLifecycleState`, `PermitPaymentStatus`, `VehicleType`, `PermitTemplateType`, `PermitCheckStatus`.
  - Vorlagen & Tarife: `PermitTemplate` und `PermitTemplateCatalog` (10 Standard-Vorlagen, `MoneyCents`-Ganzzahlpreise, inklusive Berliner Enddatums-Regel `max(0, days - 1)`).
  - Oeffnungszeiten & Feiertage: `OpeningHoursAndHolidayResolver`, `OpeningHoursRule`, `SeasonSchedule`, `TimeSlot`, `OpeningHoursPeriodBlock`, `HolidayEntry` (reiner UTC-Oster-Computus ohne `ext-calendar`, Berliner fixe + bewegliche Feiertage + `customHolidays` inkl. `12-24 => Heiligabend`, Sommer `04-01..09-30` mit Mittagsruhe `13:00-15:00`, jahresuebergreifender Winter `10-01..03-31`, Sonntage geschlossen, DST-sichere `nextAvailableSlot()`).
  - Finanzen & Lifecycle: `PermitFinancialCalculator` & `PermitPricingConfig` (`max(createdAt + 14d, validFrom - 1d)` um `23:59:59`, Ueberfaelligkeitsstufen `0/1/2`, 7-Tage-Mahn-Cooldown, 140-Zeichen-SEPA-Verwendungszweck), `PermitLifecyclePolicy`, `PermitCodeGenerator` (8-stelliges Alphabet ohne `0/O/1/I`, `random_int()`), `PermitDomainException` und `PermitBlindIndexContext`.
  - Pruef-Auswertung: `PermitCheckEvaluator`, `PermitCheckSnapshot`, `PermitCheckResult` und `PermitStaffCheckDetails` (typisierte DTOs, 0 rohes HTML, strikte Public-vs.-Staff-Grenze).
- **Persistenz & Multi-Platform-Migration (`Version20270103000100`):**
  - Idempotente Tabellen `permits` und `pending_permit_verifications` fuer MariaDB 10.4+/MySQL und SQLite (0 SQL-Defaults auf `TEXT`/`JSON`/`CLOB`, Komposit-Indizes `(lifecycle_state, valid_from, valid_until)` und `(payment_status, lifecycle_state)`).
  - `PermitEntity` (8 `#[EncryptedField]`-Spalten, echtes `NULL` + `is_anonymized = true` + `anonymized_at`, 0 Legacy-Platzhalter) und `PendingPermitVerificationEntity` (SHA-256 `token_hash`/`short_code_hash`, `payload_encrypted` mit `#[EncryptedField]`).
  - Repositories: `PermitRepository`, `PermitListFilter`, `PermitListPage`, `PendingPermitVerificationRepository`.
- **Schluesselrotation & Konfiguration:**
  - `PermitFieldSecretRotationParticipant` (`permit.encrypted_fields`, automatisch via `_instanceof` getaggt): rotiert `permits` und `pending_permit_verifications`, berechnet Blind-Indizes bei leerem `APP_BLIND_INDEX_KEY` neu und bricht Dry-Runs bei korrupten Zeilen ohne Schreibzugriff ab.
  - `config/packages/framework.yaml` (`default_locale: de`), `config/services.yaml` (explizite Registrierung der 6 `Permit/Domain`-Services) und `scripts/test-mariadb.php` (`Phase3APermitPersistenceAndRotationTest`).
- **Tests & Mutation-Testing:**
  - 6 Unit-Test-Suites unter `tests/Unit/Permit/Domain/` sowie Functional-/MariaDB-Suite `tests/Functional/Permit/Phase3APermitPersistenceAndRotationTest.php`.
  - Infection Mutation-Testing: `750` Mutanten, `703` getoetet, `100%` Mutation Code Coverage, `93.73%` Covered Code MSI.
