# Entwickler-Dokumentation: KGA Einfahrgenehmigung

Technische Dokumentation fuer Architektur, Vertical Slices, Sicherheit, Frontend/CSP, Qualitaetssicherung, Datenbank-Migrationen und Betrieb auf Shared Webhosting / VServer.

## Inhalte

- [01 - Architektur und Vertical Slices](./01-architektur-und-slices.md) - Single-Association VSA, reine Domain-Schichten, Identity-Slice und `deptrac.yaml`-Grenzen
- [02 - Domain-Rechenkern und Datenmodell](./02-domain-rechenkern-und-datenmodell.md) - Clean-Room-Value-Objects (`PermitCode`, `LicensePlate`, `PlotNumber`, `MoneyCents`, `EmailAddress`, `VoucherCode`), No-Placeholder-Regel und `#[EncryptedField]`
- [03 - Sicherheit, Authentifizierung und Verschluesselung](./03-sicherheit-authentifizierung-und-verschluesselung.md) - Symfony Security (`auto` Argon2id + bcrypt-Upgrade), Throttling, `SessionIntegritySubscriber`, `PermissionVoter`, Key-Ring-AES-256-GCM, Blind-Index, Key-Rotation, Audit-Log, CSP/Headers und GD-Avatare
- [04 - Frontend, Styling, Barrierefreiheit und CSP](./04-frontend-styling-und-csp.md) - Variante-A-Shell, `/system/audit-log`, Light/Dark WCAG 2.1 AA, `360px` Zero Overflow, `label-content-name-mismatch` und TypeScript-Module
- [05 - Entwicklung, Tests, Migrationen und Deployment](./05-entwicklung-tests-migrationen-und-deployment.md) - Migrationen (`roles`/`users`, MFA, `user_passkeys`, `audit_logs`), `app:identity:bootstrap-superadmin`, Infection/OPcache-Fix, Quality-Gates und FTPS-Deployment
- [Rollen- und Berechtigungsgruppen](../rollen-und-berechtigungsgruppen.md) - Vollstaendige Permission Registry (49 Schluessel) und Systemrollen
- [Projekt-Ueberblick & Architektur](../todo/00-projekt-ueberblick.md)
- [Roadmap & 3-Teile-Workflow](../todo/04-roadmap-und-workflow.md)
- [URL-Uebersicht](../url-uebersicht.md)
