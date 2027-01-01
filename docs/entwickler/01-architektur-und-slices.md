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
| `src/SharedKernel/` | Gemeinsame Value Objects (`PermitCode`), `ClockInterface` / `SystemClock`, globale HTTP-Security-Header (`SecurityHeadersSubscriber`)                                                                                                                                                       |
| `src/Contracts/`    | Schlanke Cross-Slice-Ports/Interfaces (einziger erlaubter Kopplungspunkt zwischen Slices)                                                                                                                                                                                                   |
| `src/Identity/`     | Benutzer (`users`), Rollen (`roles`), `PermissionCatalog` (49 Schluessel), `EffectivePermissions`, `AccessPolicy`, Symfony Security (`StaffUserProvider`, `StaffUserChecker`, `PermissionVoter`, `SessionIntegritySubscriber`), GD-Avatar-Speicherung, CLI-Bootstrap, spaeter MFA & Step-Up |
| `src/Permit/`       | Einfahrgenehmigungen, Tarife, Oeffnungs-/Ruhezeiten, Feiertagslogik, oeffentliches Formular, `/embed`, `/verify`, `/check`                                                                                                                                                                  |
| `src/Voucher/`      | Gutschein-Regeln, Rabattberechnung, pessimistisches Locking bei Einloesung, Archiv                                                                                                                                                                                                          |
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

## Architektur-Grenzen (`deptrac.yaml`)

`deptrac.yaml` erzwingt die Schichtung automatisch in `composer check-fast`, `composer check-all` und `composer verify-phase` (**0 Verstoesse**):

- **Pure Domain Layers** (`SharedKernelDomain`, `IdentityDomain`, `PermitDomain`, `VoucherDomain`, `FinanceDomain`):
  - `SharedKernelDomain` darf nur auf `Vendor` (ausgenommen `Symfony\*` und `Doctrine\*`) zugreifen.
  - Fach-Domain-Layer duerfen nur auf `SharedKernelDomain`, `Contracts` und frameworkfreies `Vendor` zugreifen.
- **Global Layers:**
  - `Contracts` darf nur auf `SharedKernelDomain` und frameworkfreies `Vendor` zugreifen.
  - `SharedKernel` darf auf `SharedKernelDomain`, `Contracts`, `FrameworkAndOrm` und `Vendor` zugreifen.
- **Bounded Contexts** (`Identity`, `Permit`, `Voucher`, `Finance`, `Reporting`, `System`):
  - Ein Slice darf nur auf seinen eigenen `Domain`-Layer (sofern vorhanden), `SharedKernelDomain`, `SharedKernel`, `Contracts`, `FrameworkAndOrm` und `Vendor` zugreifen.
  - Direkte Querverweise zwischen zwei Fach-Slices (z. B. `Permit` -> `Identity` Infrastruktur) sind verboten.
- **Bootstrap (`App\Kernel`):** Darf nur auf `FrameworkAndOrm` und `Vendor` zugreifen.
