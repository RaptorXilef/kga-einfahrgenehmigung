# 01 - Architektur und Vertical Slices

Die **KGA Einfahrgenehmigung** ist als **Single-Association Modular Monolith** (ein Verein pro Instanz) nach **Vertical Slice Architecture (VSA)** und **Domain-Driven Design (DDD)** aufgebaut.

## Grundprinzipien

1. **Single-Association (Single-Tenant):**
   - Kein Multi-Tenancy, kein `tenant_id`, kein Multi-Domain-Tenant-Routing.
   - Jeder Verein betreibt seine eigene Instanz auf eigener Domain und eigener Datenbank (Shared Webhosting / VServer).
2. **Vertical Slice Architecture unter `src/<Slice>/`:**
   - Fachbereiche sind vertikal gekapselt in `Domain` (reine Geschaeftslogik) und `Infrastructure` (HTTP-Controller, Persistenz, Security, CLI, externe Adapter).
   - Kommunikation zwischen Slices erfolgt ausschliesslich ueber schlanke Ports/Interfaces in `src/Contracts/`.
3. **Rahmenfreie `Domain`-Schichten:**
   - Dateien unter `src/*/Domain/` duerfen **keinerlei Symfony- oder Doctrine-Abhaengigkeiten** besitzen.
   - `config/services.yaml` schliesst `src/*/Domain/` explizit vom DI-Autowiring aus.

## Slice-Uebersicht

| Slice / Schicht     | Verantwortung                                                                                                                                                                                                                                                                               |
| ------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `src/SharedKernel/` | Gemeinsame Value Objects (`PermitCode`, `LicensePlate`, `PlotNumber`, `MoneyCents`, `EmailAddress`, `VoucherCode`), `ClockInterface` / `SystemClock`, Key-Ring-Crypto, Blind-Index, globale HTTP-Security-Header (`SecurityHeadersSubscriber`)                                              |
| `src/Contracts/`    | Schlanke Cross-Slice-Ports/Interfaces (einziger erlaubter Kopplungspunkt zwischen Slices, z. B. `Crypto/`, `Audit/`, `Mail/`, `Finance/`, `Permit/`, `Reporting/`, `Voucher/`)                                                                                                              |
| `src/Identity/`     | Benutzer (`users`), Rollen (`roles`), `PermissionCatalog` (49 Schluessel), `EffectivePermissions`, `AccessPolicy`, Symfony Security (`StaffUserProvider`, `StaffUserChecker`, `PermissionVoter`, `SessionIntegritySubscriber`), GD-Avatar-Speicherung, CLI-Bootstrap, spaeter MFA & Step-Up |
| `src/Permit/`       | Einfahrgenehmigungen, Tarife, Oeffnungs-/Ruhezeiten, Feiertagslogik, oeffentliches Formular, `/embed`, `/verify`, `/check`                                                                                                                                                                  |
| `src/Voucher/`      | Gutschein-Regeln (`free`/`percent`/`fixed_cents`), Rabattberechnung, Code-Generator (`1..50`), atomare Anti-TOCTOU-Einloesung (bedingter DBAL-`UPDATE` + `UNIQUE`), Admin-Verwaltung `/vouchers*`                                                                                           |
| `src/Finance/`      | Ueberweisungslogik, Kontoauszugs-Importe (Berliner Sparkasse `CAMT.052/053 XML`, `CSV-CAMT V8`, generisches CSV inkl. optionalem Legacy-6-Zeichen-Suffix-Flag), PayPal REST v2, Mollie (SEPA-Lastschrift standardmaessig deaktiviert), SEPA-EPC-QR                                          |
| `src/Reporting/`    | Dompdf-A4-Generator (reines CSS 2.1), `chillerlan/php-qrcode`, Exporte und Statistiken                                                                                                                                                                                                      |
| `src/System/`       | Mail-Queue (`symfony/mailer`), vereinheitlichtes Audit-Log mit Akteur-/Rollen-Filterflags, AES-256-ZIP-Backups (FTPS empfohlen, optional FTP), Anti-Bot-/Wegwerf-Mail-Sync, Cron-CLI, `app:legacy:import`                                                                                   |

## Identity-Slice im Detail (Phase 1A)

### Reine Domain (`src/Identity/Domain/`)

- `PermissionCatalog`: Zentrale Registry aller 49 kanonischen Berechtigungsschluessel in 9 Gruppen, inkl. `impliedKeys`, `assignableByNonSuperadmin`-Flag und der 4 Systemrollen (`defaultRoles()`).
- `PermissionDefinition`: Unveraenderliches `readonly`-Value-Object fuer Katalogeintraege.
- `EffectivePermissions`: Deterministische additive Aufloesung (`rolle.permissions U user.direct_permissions`), transitive `impliedKeys`, Wildcard-Aufloesung mit explizitem Ausschluss von `system.audit.view_superadmin`.
- `AccessPolicy`: Reines Fachregelwerk fuer Passwort-Mindestlaenge (`12`), Anti-Lockout, Schutz des letzten aktiven Superadmins, Anti-Privilege-Escalation und UI-Hilfsmethoden (`canEdit*`, `canDelete*`).
- `Username`: Validierung (2-80 Zeichen, `/^[\p{L}\p{N}._@-]{2,80}$/u`) und Normalisierung (`mb_strtolower(trim(...), 'UTF-8')`).
- `RoleId`: Formatvalidierung (`/^[a-z0-9][a-z0-9_-]{1,63}$/`) und Hex-ID-Erzeugung (`role_<hex>`).
- `IdentityInvariantException`: Domain-Exception fuer verletzte Fachinvarianten.

### Infrastructure (`src/Identity/Infrastructure/`)

- `Persistence/Entity/`: `RoleEntity`, `UserEntity` (Doctrine ORM 3.3, strikt PHP 8.3+ kompatibel).
- `Persistence/Repository/`: `RoleRepository`, `UserRepository` (ohne N+1-Queries via gezielte `JOIN FETCH`-Abfragen).
- `Security/`: `SecurityUser`, `StaffUserProvider`, `StaffUserChecker`, `PermissionVoter`, `SessionIntegritySubscriber`.
- `Avatar/`: `AvatarStorageService` (GD-Validierung, Center-Crop, Neukodierung als WebP/PNG in `var/uploads/avatars/`).
- `Console/`: `BootstrapSuperadminCommand` (`app:identity:bootstrap-superadmin`).
- `Http/Controller/`: `LoginController`, `LogoutController`, `DashboardController`, `ProfileController`, `UserController`, `RoleController`, `AvatarController`.

## System-Slice & Cross-Slice-Audit-Port (Phase 2B)

### Cross-Slice-Port (`src/Contracts/Audit/`)

Damit Fach-Slices (z. B. `Identity`, `Permit`, `Voucher`, `Finance`) Sicherheits- und Verwaltungsereignisse protokollieren koennen, ohne `src/System/` direkt zu referenzieren, definiert `src/Contracts/Audit/` vier schlanke Vertragstypen:

- `AuditActorType`: Backed-Enum mit den kanonischen Akteur-Typen `superadmin`, `staff`, `applicant`, `system_cron` und `anonymous` sowie `label()` fuer deutsche UI-Bezeichnungen.
- `AuditActor`: Unveraenderliches `readonly`-Value-Object mit Factory-Methoden (`staff()`, `anonymous()`, `systemCron()`) und Momentaufnahme von `userId`, `username`, `roleId`, `roleName` und `isSuperadmin`.
- `AuditEntry`: Unveraenderliches `readonly`-Datenobjekt (`action`, `actor`, `targetType`, `targetId`, `context`, `ipAddress`, `isSuperadminEvent`) mit `isSuperadminScoped()`.
- `AuditLoggerInterface`: Einzelne Methode `log(AuditEntry $entry): void`, per DI-Alias in `config/services.yaml` auf `App\System\Infrastructure\Audit\DoctrineAuditLogger` gebunden (in `when@test` `public: true`).

### Reine Domain (`src/System/Domain/`)

- `AuditContextRedactor`: Rekursive, case-insensitive Secret-Redaktion (`[REDACTED]`) sowie Tiefen-, Laengen- und Element-Grenzen ohne Framework-Abhaengigkeit.
- `AuditVisibilityPolicy`: Fail-closed Sichtbarkeits- und Einblendregeln fuer das Audit-Log und Superadmin-Eintraege.
- `AuditLogFilter`: Normalisierung, Datumsvalidierung (`YYYY-MM-DD`, automatischer Tausch bei `dateFrom > dateTo`), Paginierung und Query-Parameter-Serialisierung.

### Infrastructure (`src/System/Infrastructure/`)

- `Audit/DoctrineAuditLogger`: Direkter DBAL-`insert()` in `audit_logs` (isoliert von laufender Doctrine-`UnitOfWork` und fehlgeschlagenen Auth-Flows).
- `Persistence/Entity/AuditLogEntity` & `Persistence/Repository/AuditLogRepository`: Paginierte Filterabfragen (`findPaginated()`) sowie `findDistinctRoles()` und `findDistinctActions()` via `SELECT DISTINCT` auf `audit_logs`.
- **Entkopplungs-Entscheidung fuer `findDistinctRoles()`:** Das Rollen-Dropdown auf `/system/audit-log` liest bewusst die historischen Rollen-Momentaufnahmen (`actor_role_id`, `actor_role_name`) per `SELECT DISTINCT` direkt aus `audit_logs` statt auf `Identity`-Repositories zuzugreifen. Dadurch bleibt `System` zu 100 % frei von `Identity`-Kopplungen, und spaeter umbenannte oder geloeschte Rollen bleiben in historischen Filtern erhalten.
- `Http/Controller/AuditLogController`: `GET /system/audit-log` (`app_system_audit_log`, `#[IsGranted('system.audit.view')]`).
- `Console/RotateEncryptionKeyCommand`: Protokolliert ausgefuehrte Schluesselrotationen (`--execute`) als `system_cron`-Ereignis (`system.encryption.key_rotated`).

## Reporting-Port & `@ReportingPdf`-Namespace (Phase 3B)

Um `Permit` und `Reporting` gemaess `deptrac.yaml` strikt zu entkoppeln (**0 direkte Querverweise**), kommuniziert die PDF-Erzeugung ausschliesslich ueber den Cross-Slice-Port in `src/Contracts/Reporting/`:

- `PermitPdfDataDto` (`src/Contracts/Reporting/PermitPdfDataDto.php`): Unveraenderliches `readonly`-DTO mit allen druckbaren Genehmigungsdaten (u. a. `permitCode`, `checkUrl`, `templateLabel`, `vehicleTypeLabel`, `validFrom`/`validUntil`, `plotNumberDisplay`, `licensePlateDisplay`, `applicantName`, `company`, `priceFormatted`, `paymentStatusLabel`, `openingHoursSummary`, `holidays`, `issuedAt`, `isAnonymized`, `isPermanent`, `quarters`, `purpose`, `associationName`, `baseUrl`, `calendarUrl`, `barrierRoutes`, `accentColorHex`).
- `PermitPdfRendererInterface` (`src/Contracts/Reporting/PermitPdfRendererInterface.php`): Definiert `render(PermitPdfDataDto $data): string` (liefert rohe PDF-Bytes). In `config/services.yaml` auf `App\Reporting\Infrastructure\Pdf\PermitPdfRenderer` gebunden.
- **`PermitPdfDataBuilder` (`src/Permit/Application/`):** Erzeugt das DTO innerhalb des `Permit`-Slices aus `PermitEntity`, `PermitTemplateCatalog`, `OpeningHoursAndHolidayResolver` und `OpeningHoursDisplayFormatter`, ohne `Reporting` zu kennen.
- **Isolierter Twig-Namespace `@ReportingPdf` (`config/packages/twig.yaml`):** Zeigt explizit auf `%kernel.project_dir%/src/Reporting/Infrastructure/Pdf` (bewusst **ausserhalb** von `templates/`). Dadurch bleiben Dompdf-Templates (`permit-a4.html.twig`) und das reine CSS-2.1-Stylesheet (`pdf-document.css`) raeumlich und konzeptionell strikt von den strikten CSP-Web-Templates getrennt.

## Cross-Slice-Ports fuer Admin-Genehmigungsverwaltung & Dashboard (Phase 3C)

Um `Permit` und `Identity` trotz Admin-Workflows, Audit-Akteur-Aufloesung, Dashboard-Kennzahlen und Step-Up-Pflicht weiter bei **0 Deptrac-Verstoessen** vollstaendig zu entkoppeln, wurden drei neue schlanke Ports/Implementierungen ergaenzt (`config/services.yaml`):

- **`CurrentAuditActorProviderInterface` (`src/Contracts/Audit/CurrentAuditActorProviderInterface.php`):** Definiert `currentActor(): AuditActor`. Implementiert durch `SecurityAuditActorProvider` (`src/Identity/Infrastructure/Security/SecurityAuditActorProvider.php`), das den aktuellen `SecurityUser` auf `AuditActor` (oder `AuditActor::anonymous()`) abbildet.
- **`PermitDashboardStatsDto` & `PermitDashboardStatsProviderInterface` (`src/Contracts/Permit/`):** Unveraenderliches DTO (`activeToday`, `unpaidCount`, `suspendedCount`, `totalActive`) und Provider-Interface (`getSummary(): PermitDashboardStatsDto`). Implementiert durch `PermitDashboardStatsProvider` (`src/Permit/Infrastructure/Persistence/PermitDashboardStatsProvider.php`) auf Basis einer einzigen SQL-Aggregatabfrage (`PermitRepository::getDashboardSummary()`). `DashboardController` ruft den Provider ausschliesslich bei `isGranted(PermissionCatalog::PERMITS_VIEW)` auf.
- **`StepUpGuardInterface` (`src/SharedKernel/Infrastructure/Security/StepUpGuardInterface.php`):** Definiert `isVerified(Request): bool` und `requireOrRedirect(Request, string $returnTo): ?RedirectResponse`. `StepUpService` (`src/Identity/Infrastructure/Security/StepUpService.php`) implementiert dieses Interface, sodass `AdminPermitController` Step-Up ohne direkte Abhaengigkeit auf `Identity` erzwingen kann.

## Cross-Slice-Ports fuer Gutschein-Checkout & Vorlagenoptionen (Phase 4A)

Damit `Permit` und `Voucher` vollstaendig ohne direkte Slice-Abhaengigkeiten kooperieren (**0 Deptrac-Verstoesse**), definiert `src/Contracts/` zwei bidirektionale, schlanke Ports (`config/services.yaml`):

- **Gutschein-Port (`src/Contracts/Voucher/`):**
  - `VoucherQuoteRequest`: Unveraenderliches `readonly`-DTO (`code`, `templateKey`, `basePriceCents`, `referenceDate`).
  - `VoucherQuoteResult`: Unveraenderliches `readonly`-DTO (`isValid`, `normalizedCode`, `discountCents`, `finalPriceCents`, `discountLabel`, `errorMessage`, `voucherId`, `errorCode`) mit Factory-Methoden `valid()` und `invalid()`.
  - `VoucherRedemptionException`: Fachliche Runtime-Exception mit maschinenlesbarem `errorCode` (z. B. `invalid_format`, `not_found`, `atomic_claim_failed`, `duplicate_permit_redemption`).
  - `VoucherCheckoutPortInterface`: Definiert `previewQuote(VoucherQuoteRequest): VoucherQuoteResult` und `redeemAtomically(VoucherQuoteRequest, string $permitId): VoucherQuoteResult` (muss innerhalb einer aktiven DBAL-Transaktion laufen). Implementiert durch `App\Voucher\Infrastructure\Persistence\VoucherCheckoutAdapter`.
- **Vorlagenoptionen-Port (`src/Contracts/Permit/`):**
  - `PermitTemplateOption`: Unveraenderliches `readonly`-DTO (`key`, `label`, `isPublic`).
  - `PermitTemplateOptionsProviderInterface`: Definiert `allOptions(): list<PermitTemplateOption>` und `hasKey(string $key): bool`. Implementiert durch `App\Permit\Application\PermitTemplateOptionsProvider` auf Basis von `PermitTemplateCatalog`.
  - Dadurch kann `AdminVoucherController` Vorlagenbeschraenkungen validieren und im Dropdown anzeigen, ohne `src/Permit/Domain/` direkt zu referenzieren.
- **Routen & DI (`config/routes.yaml`, `config/services.yaml`):** Neue Ressourcen-Gruppe `controllers_voucher` fuer `src/Voucher/Infrastructure/Http/Controller/`. Die reinen Domain-Services `VoucherDiscountCalculator` und `VoucherCodeGenerator` werden explizit fuer DI registriert.

## Cross-Slice-Ports fuer Finanzen, Auswertungen & `ReportingDomain` (Phase 5A)

Um `Finance`, `Permit` und `Reporting` ohne direkte Slice-Querverweise (**0 Deptrac-Verstoesse**) zusammenzufuehren, wurden ein reiner Domain-Layer, ein neuer Finance-Port sowie ein CSV-Export-Port eingefuehrt:

- **Neuer reiner Domain-Layer `ReportingDomain` (`src/Reporting/Domain/.*`):**
  - Vollstaendig frei von Symfony- und Doctrine-Abhaengigkeiten (`config/services.yaml` schliesst `../src/Reporting/Domain/` vom Autowiring aus und registriert `RevenueAnalyticsCalculator`, `RevenueChartViewBuilder` und `CsvFormulaSanitizer` explizit).
  - `Reporting` schliesst `src/Reporting/Domain/.*` per `must_not` explizit aus und darf auf `ReportingDomain` zugreifen.
  - `Finance` darf neben `FinanceDomain` explizit auf `ReportingDomain` zugreifen (fuer `RevenueAnalyticsCalculator`, `RevenueChartViewBuilder` und `EmailMasker`).
- **Finance-Port (`src/Contracts/Finance/`):**
  - `FinancePermitPortInterface`: Definiert `findListPage()`, `findRevenueRowsForYears()`, `findOpenReceivablesSummary()`, `findByIdForFinance()`, `findDueForReminder()`, `findForCsvExport()`, `markAsPaid()` und `recordReminderSent()`. In `config/services.yaml` an `App\Permit\Infrastructure\Finance\PermitFinanceAdapter` gebunden.
  - `FinanceListFilterDto`: Normalisiert Strukturfilter (`year`, `status`: `unpaid|overdue|paid|waived|all`, `page`, `perPage` `1..100`, Default `25`).
  - `FinanceListPageDto`: Paginiertes Ergebnis (`items`, `total`, `page`, `perPage`, `totalPages`).
  - `FinancePermitRecordDto`: Unveraenderliches `readonly`-DTO fuer Tabellenzeilen, Erinnerungsmails, Dialoge und CSV-Exporte (inkl. `sepaReference`, `overdueLevel`, `canSendReminder`, `isAnonymized`, `plotNumberDisplay`, `licensePlateDisplay`, `isSuspended`).
  - `FinanceRevenueRowDto`: Schlankes, nicht-PII-Projektions-DTO (`paidAt`, `createdAt`, `priceCents`, `discountCents`, `paymentStatus`, `lifecycleState`, `templateKey`, `templateLabel`, `vehicleType`, `vehicleTypeLabel`) fuer zeitzonensichere Umsatzaggregationen ohne Entschluesselung.
  - `FinanceOperationException`: Fachliche Runtime-Exception fuer abgelehnte Buchungs- oder Erinnerungsaktionen.
- **CSV-Export-Port (`src/Contracts/Reporting/FinanceCsvExporterInterface.php`):** Definiert `SCOPE_PAID` (`paid`), `SCOPE_UNPAID` (`unpaid`), `SCOPE_ALL` (`all`), `ALLOWED_SCOPES`, `export(array $records, int $year, string $scope, bool $canViewEmails): string` und `buildFilename(int $year, string $scope): string`. In `config/services.yaml` an `App\Reporting\Infrastructure\Export\FinanceCsvExporter` gebunden.
- **Finance-Slice (`src/Finance/`):**
  - `FinancePaymentService` (`src/Finance/Application/`): Orchestriert `markPaid()` (optionales `Europe/Berlin`-Buchungsdatum + optionale Bestaetigungsmail), `sendSingleReminder()` (7-Tage-Cooldown, optional `forceManual`), `previewBatchDueReminders()` (Phase 5B `--dry-run`) und `sendBatchDueReminders()` (`FinanceBatchReminderResult`) inkl. nicht-PII `finance.*`-Audit-Logging.
  - `FinanceController` (`src/Finance/Infrastructure/Http/Controller/`): In `config/routes.yaml` ueber die neue Ressourcen-Gruppe `controllers_finance` registriert.
  - `PaymentRemindersCronController` (`src/Finance/Infrastructure/Http/Controller/`, Phase 5B) & `SendPaymentRemindersCommand` (`src/Finance/Infrastructure/Console/`, Phase 5B): Automatisierter Versand faelliger Zahlungserinnerungen via `POST /api/cron/payment-reminders` bzw. CLI `app:finance:send-payment-reminders` (`--dry-run`).

## Cross-Slice-Mail-Port & DB-gestuetzte E-Mail-Vorlagen (Phase 5B)

Um `Permit`, `Finance` und `System` beim Rendern transaktionaler E-Mails vollstaendig ohne direkte Slice-Querverweise (**0 Deptrac-Verstoesse**) zu entkoppeln, definiert `src/Contracts/Mail/` einen schlanken Cross-Slice-Port:

- **`EmailTemplateRendererInterface` (`src/Contracts/Mail/EmailTemplateRendererInterface.php`):** Definiert `render(string $templateKey, array $placeholders): RenderedEmailDto`. In `config/services.yaml` per DI-Alias auf `App\System\Infrastructure\Mail\DatabaseEmailTemplateRenderer` gebunden.
- **`RenderedEmailDto` (`src/Contracts/Mail/RenderedEmailDto.php`):** Unveraenderliches `readonly`-DTO (`subject`, `textBody`, `paragraphs`).
- **Implementierung (`src/System/Infrastructure/Mail/DatabaseEmailTemplateRenderer.php`):** Laedt die Katalogdefinition aus `EmailTemplateCatalog`, prueft auf einen optionalen DB-Override in `EmailTemplateRepository` (`email_templates`), rendert ueber den reinen Domain-Service `EmailTemplateRenderer` und gibt `RenderedEmailDto` zurueck.
- **Verdrahtete Konsumenten:** `PublicPermitVerificationService` (`permit_verification`), `PermitHistoryService` (`history_magic_link`) und `FinancePaymentService` (`payment_confirmed`, `payment_reminder`) injizieren ausschliesslich `EmailTemplateRendererInterface` und rendern das gemeinsame Auto-Escaped-Wrapper-Template `templates/emails/rendered_template.html.twig`.
- **Reine Domain & DI (`config/services.yaml`):** `EmailTemplateCatalog` und `EmailTemplateRenderer` liegen in `src/System/Domain/` (`SystemDomain`, 0 Symfony-/Doctrine-Abhaengigkeiten) und sind explizit fuer DI registriert.
- **Admin-Verwaltung (`src/System/`):** `EmailTemplateAdminService`, `EmailTemplateSummaryDto`, `EmailTemplateEditorViewDto` (`src/System/Application/`) sowie `EmailTemplateController` (`src/System/Infrastructure/Http/Controller/`).

## Architektur-Grenzen (`deptrac.yaml`)

`deptrac.yaml` erzwingt die Schichtung automatisch in `composer check-fast`, `composer check-all` und `composer verify-phase` (**0 Verstoesse**):

- **Pure Domain Layers** (`SharedKernelDomain`, `IdentityDomain`, `PermitDomain`, `VoucherDomain`, `FinanceDomain`, **`ReportingDomain`**, **`SystemDomain`**):
  - `SharedKernelDomain` darf nur auf `Vendor` (ausgenommen `Symfony\*` und `Doctrine\*`) zugreifen.
  - Fach-Domain-Layer (inkl. `ReportingDomain` fuer `src/Reporting/Domain/.*` und `SystemDomain` fuer `src/System/Domain/.*` mit **0 Symfony-/Doctrine-Abhaengigkeiten**) duerfen nur auf `SharedKernelDomain`, `Contracts` und frameworkfreies `Vendor` zugreifen.
  - Die Layer `Reporting` und `System` schliessen ihre jeweiligen `Domain`-Unterordner per `must_not` explizit aus.
- **Global Layers:**
  - `Contracts` darf nur auf `SharedKernelDomain` und frameworkfreies `Vendor` zugreifen.
  - `SharedKernel` darf auf `SharedKernelDomain`, `Contracts`, `FrameworkAndOrm` und `Vendor` zugreifen.
- **Bounded Contexts** (`Identity`, `Permit`, `Voucher`, `Finance`, `Reporting`, `System`):
  - Ein Slice darf nur auf seinen eigenen `Domain`-Layer (sofern vorhanden), `SharedKernelDomain`, `SharedKernel`, `Contracts`, `FrameworkAndOrm` und `Vendor` zugreifen.
  - **Bewusste Ausnahme (Phase 5A):** `Finance` darf neben `FinanceDomain` auch auf den reinen, frameworkfreien Layer `ReportingDomain` zugreifen.
  - Direkte Querverweise zwischen zwei Fach-Slices (z. B. `Permit` -> `Identity` Infrastruktur) sind verboten.
- **Bootstrap (`App\Kernel`):** Darf nur auf `FrameworkAndOrm` und `Vendor` zugreifen.
