# Phase 3 - Permit-Domain, Public Flow, `/embed` & Admin-Verwaltung

**Status:** Abgeschlossen (3A, 3B und 3C vollstaendig umgesetzt)

## Checkliste

- [x] **3A - Reiner `Permit/Domain`-Rechenkern, Migration & Feldverschluesselung:** Reiner `Permit/Domain`-Layer (`0` Symfony-/Doctrine-Abhaengigkeiten), Multi-Platform-Migration `Version20270103000100` (`permits` & `pending_permit_verifications`), `#[EncryptedField]`-Entities + Blind-Index-Repositories sowie `PermitFieldSecretRotationParticipant` (`permit.encrypted_fields`).
- [x] **3B - Oeffentlicher Antragsfluss, `/embed`, `/verify` & `/check`:** Oeffentliches Formular `/`, einbettbares `/embed` mit `frame-ancestors`-Allowlist, 4-stufiger DSGVO-konformer Anti-Bot-/Anti-Fakemail-Schutz inkl. `disposable_email_domains`, Double-Opt-In `/verify` mit tokenfreiem `303`-PRG-Redirect (`Referrer-Policy: no-referrer`, `Cache-Control: no-store, private`), `/check?code=...` mit entfernbarem `LegacyCompat`-HMAC-Flag sowie modernisiertes Dompdf-A4-PDF + lokaler QR-Code.
- [x] **3C - Admin-Verwaltung `/permits` & Schnellsuche:** Admin-Oberflaeche `/permits`, CSRF-geschuetzte `POST`-Schnellsuche `Kennzeichen <-> Parzelle` (0 PII in URLs) auf `/dashboard` und `/permits/lookup`, bedingte Sidebar-Gruppe, N+1-Guard sowie Playwright-E2E (WCAG 2.1 AA Light/Dark & `360px` Zero Overflow).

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

### 2027-01-01 - Phase 3B abgeschlossen

- **Oeffentlicher Antrag, `/embed`, Live-API & Double-Opt-In:**
  - `PublicPermitController` (`/` und `/embed`, `POST /api/permit/price-preview`, `POST /api/permit/date-info` ohne PII in URLs, ersetzt `LoginController::home()`); fail-closed `/embed` `frame-ancestors 'none'` bei leerer `APP_EMBED_FRAME_ANCESTORS`.
  - `PublicPermitVerificationService` und `PermitVerificationController` (`GET|POST /verify`, `GET /permit/confirmation`, sessiongebundenes `GET /permit/pdf` mit `nosniff` + `no-store`): SHA-256-Token-/Kurzcode-Hashes, tokenfreier `303`-PRG-Redirect, `Referrer-Policy: no-referrer` und `Cache-Control: no-store, private`.
  - `PermitCheckController` (`GET|POST /check`): oeffentlich nur opaker `PermitCode` (keine internen Kommentare/Sperrgruende); Personaldetails nur mit `permits.view` oder aktiviertem `LegacyCompat`-HMAC-Token (`APP_LEGACY_COMPAT_BOARD_HMAC_ENABLED` / `APP_LEGACY_COMPAT_HMAC_SECRET`).
- **4-stufiger Anti-Bot- / Anti-Spam- / Anti-Fakemail-Schutz & Migration:**
  - Neue reine `Permit/Domain`-Policies: `BotProtectionPolicy`, `ProofOfWorkChallenge`, `ContentSpamFilter`, `EmailDomainPolicy`, `LegacyBoardHmacVerifier`.
  - Multi-Platform-Migration `Version20270104000100` (`disposable_email_domains`, `block`/`allow`, `sync`/`manual`/`builtin`, 8 Builtin-Seeds) + `DisposableEmailDomainEntity` / `DisposableEmailDomainRepository`, `DisposableDomainSyncService`, CLI `app:system:sync-spam-domains` und fail-closed Cron-Endpunkt `POST /api/cron/spam-sync` (`X-Cron-Token`, `>= 16` Zeichen, `hash_equals()`, Query-Parameter gesperrt).
  - `PhpDnsMxChecker` (RFC-7505 Null-MX, A/AAAA-Fallback, fail-safe bei transienten DNS-Fehlern, `CacheItemPoolInterface`), 5 neue Sliding-Window-Rate-Limiter (`permit_submit`, `permit_verify`, `permit_check`, `permit_api`, `cron_spam_sync`) sowie nicht-PII-Audit-Logging (`permit.submit.blocked_*`, `permit.created_public`, `system.spam_domains.synced`, `system.cron.unauthorized`).
- **Cross-Slice-Reporting-Port, Dompdf-A4-PDF & Frontend:**
  - `src/Contracts/Reporting/` (`PermitPdfDataDto`, `PermitPdfRendererInterface`) haelt `Permit <-> Reporting` in `deptrac.yaml` entkoppelt; `@ReportingPdf`-Twig-Namespace zeigt auf `src/Reporting/Infrastructure/Pdf` (ausserhalb `templates/`).
  - `PermitPdfRenderer` + `permit-a4.html.twig` + reines CSS 2.1 `pdf-document.css` (`isRemoteEnabled: false`, lokaler QR-Code und lokales Logo).
  - Layouts `public.html.twig` / `embed.html.twig`, Views (`apply`, `verify`, `confirmation`, `check`, `emails/permit_verification`) sowie CSP-konforme TS-Module `assets/ui/permit-apply.ts` und `assets/ui/pow-solver.ts`.
- **Tests & Mutation-Testing:**
  - `Phase3BPublicPermitAndAntiSpamWorkflowTest` (inkl. `scripts/test-mariadb.php`), `PhpDnsMxCheckerTest`, 5 neue `tests/Unit/Permit/Domain/*`-Suites (`272/288` Mutanten getoetet, `94.44%` MSI, `100%` Mutation Code Coverage), `tests/Frontend/{permit-apply,pow-solver}.test.ts` sowie Playwright `public-permit-apply.spec.ts` (+ `/` & `/check` in `accessibility-axe.spec.ts` und `mobile-overflow.spec.ts`).

### 2027-01-01 - Phase 3C abgeschlossen

- **Cross-Slice-Ports & Entkopplung (0 Deptrac-Verstoesse, `0` neue DB-Migrationen):**
  - `CurrentAuditActorProviderInterface` (`src/Contracts/Audit/`) + `SecurityAuditActorProvider` (`src/Identity/Infrastructure/Security/`).
  - `PermitDashboardStatsDto` & `PermitDashboardStatsProviderInterface` (`src/Contracts/Permit/`) + `PermitDashboardStatsProvider` (`src/Permit/Infrastructure/Persistence/`).
  - `StepUpGuardInterface` (`src/SharedKernel/Infrastructure/Security/`), implementiert durch `StepUpService`.
  - Explizite `PermissionCatalog`-Konstanten fuer die aktiven Genehmigungs-, Zahlungs-, Datenschutz- und Vorlagenrechte (`PERMITS_*`, `FINANCE_MARK_PAID`, `PRIVACY_*`, `TEMPLATE_MANAGE`).
- **Admin-Verwaltung, Zero-PII-in-URL-Schnellsuche & Persistenz:**
  - `PermitLookupController` (`GET|POST /permits/lookup`, CSRF `permit_lookup`) und `PermitLookupService` (`auto`, `plate`, `plot`, `code`, `Wechselndes Fahrzeug` fuer `null`-Kennzeichen, `resolveListSearchCriteria()`, `maskEmail()`, `PermitLookupResult`, `PermitLookupMatch`).
  - `AdminPermitController` (`/permits`, `POST /permits/search` -> Session `_kga_permits_search` + `303`-PRG, `/permits/create`, `/permits/{id}`, `/permits/{id}/edit`, `/payment`, `/suspend`, `/unsuspend`, `/archive`, Step-Up-geschuetztes `/cancel` & `/anonymize`, `/pdf`) mit `Cache-Control: no-store, private`.
  - `PermitAdminService` (`PermitAdminInput`, `PermitAdminValidationException`): manuelle Anlage ueber alle 10 Vorlagen, Bearbeitung mit Blind-Index-Resync, Zahlungsstatus (`paid`/`unpaid`/`waived` inkl. `PermitLifecyclePolicy::assertCanMarkUnpaid()`), Sperre mit Pflichtgrund (`<= 500` Zeichen), Archivierung, Storno, DSGVO-Anonymisierung (`NULL` auf PII, Blind-Indizes und `plot_number`) sowie nicht-PII-Audit-Events (`permit.created_manual`, `permit.updated`, `permit.payment_updated`, `permit.suspended`, `permit.unsuspended`, `permit.archived`, `permit.cancelled`, `permit.anonymized`).
  - `PermitEntity` (`markUnpaid()`, `paidAt = null` bei `waivePayment()`, `updateAdminDetails()`), `PermitListFilter` (`validityWindow`, `referenceDate`, `emailBlindIndexes`, `matchAnySearch`, `forceEmpty`) und `PermitRepository` (`findByLicensePlateBlindIndexesOrCode()`, `getDashboardSummary()`).
- **Frontend, Variante-A-UI & Tests:**
  - Templates `templates/permit/admin_{lookup,list,detail,form}.html.twig` (3 `<dialog class="app-dialog">` ausserhalb von `<td>`/`<tbody>`), bedingte Sidebar-Gruppe **Genehmigungen** in `app.html.twig`, Dashboard-Schnellsuche & Live-Kennzahlenkarten in `dashboard.html.twig` sowie reine Token-CSS-Klassen in `assets/styles/app.css`.
  - `Phase3CAdminPermitWorkflowTest` (inkl. `scripts/test-mariadb.php`), `NPlusOneQueryGuardTest` (`delta === 0` fuer `GET /permits` `<= 6` Queries und `POST /permits/lookup` `<= 5` Queries), `SecurityHardeningTest`, `PermitLifecyclePolicyTest`, E2E-Seeding in `scripts/e2e-bootstrap.php` (`admin_permits`, 3 verschluesselte `permits`), `/permits`, `/permits/lookup`, `/permits/create` in `accessibility-axe.spec.ts` & `mobile-overflow.spec.ts` sowie `tests/E2E/admin-permits-lookup.spec.ts`.
