# Dokumentation: KGA Einfahrgenehmigung (v1.0.0)

Zentrale Dokumentationsuebersicht fuer den Clean-Room-Neubau der **KGA Einfahrgenehmigung** auf Basis von Symfony 7.4 LTS, Twig, striktem TypeScript, nativem CSS (Variante A, WCAG 2.1 AA) und Vite 8.

## Struktur

- [URL-Uebersicht](./url-uebersicht.md) - Alle aktiven Routen (abgeglichen mit `debug:router`) sowie Ziel- und Legacy-Kompatibilitaetsrouten (`/check?code=...`)
- [Rollen- und Berechtigungsgruppen](./rollen-und-berechtigungsgruppen.md) - Vollstaendige Permission Registry (`PermissionCatalog`, 49 Schluessel), 4 Systemrollen und Anti-Lockout-Invarianten
- [Benutzerhandbuch](./benutzerhandbuch/README.md) - Leitfaeden fuer Verwaltung, Vorstand, Finanzen, Sachbearbeitung, Pruefer vor Ort und Paechter
  - [01 - Erste Schritte und Anmeldung](./benutzerhandbuch/01-erste-schritte-und-login.md)
  - [02 - Benutzer, Rollen und Berechtigungen](./benutzerhandbuch/02-benutzer-rollen-und-berechtigungen.md)
  - [03 - Kontosicherheit, Zwei-Faktor-Anmeldung (2FA) und Sitzungen](./benutzerhandbuch/03-kontosicherheit-mfa-und-sitzungen.md)
  - [04 - Protokoll und Nachvollziehbarkeit (Audit-Log)](./benutzerhandbuch/04-protokoll-und-nachvollziehbarkeit.md)
  - [05 - Oeffentlicher Antrag, Pruefung und PDF-Download](./benutzerhandbuch/05-oeffentlicher-antrag-pruefung-und-pdf.md)
  - [06 - Genehmigungsverwaltung und Schnellsuche](./benutzerhandbuch/06-genehmigungsverwaltung-und-schnellsuche.md)
  - [07 - Gutscheine verwalten und einloesen](./benutzerhandbuch/07-gutscheine-verwalten-und-einloesen.md)
  - [08 - Meine Genehmigungen und Verlauf (`/history`)](./benutzerhandbuch/08-meine-genehmigungen-und-verlauf.md)
  - [09 - Finanzen, Mahnwesen und Auswertungen](./benutzerhandbuch/09-finanzen-mahnwesen-und-auswertungen.md)
  - [10 - E-Mail-Vorlagen verwalten](./benutzerhandbuch/10-e-mail-vorlagen-verwalten.md)
- [Entwickler-Dokumentation](./entwickler/README.md) - Architektur, Sicherheit, Frontend/CSP, Quality-Gates, Migrationen und Shared-Webhosting-/VServer-Deployment
  - [01 - Architektur und Vertical Slices](./entwickler/01-architektur-und-slices.md)
  - [02 - Domain-Rechenkern und Datenmodell](./entwickler/02-domain-rechenkern-und-datenmodell.md)
  - [03 - Sicherheit, Authentifizierung und Verschluesselung](./entwickler/03-sicherheit-authentifizierung-und-verschluesselung.md)
  - [04 - Frontend, Styling, Barrierefreiheit und CSP](./entwickler/04-frontend-styling-und-csp.md)
  - [05 - Entwicklung, Tests, Migrationen und Deployment](./entwickler/05-entwicklung-tests-migrationen-und-deployment.md)
- [Projekt-Ueberblick & Architektur](./todo/00-projekt-ueberblick.md) - Single-Association-Architektur, Zahlungsarten, Audit-Log, Backups, Paechter-Zugang und Cutover-Ziele
- [Roadmap & 3-Teile-Workflow](./todo/04-roadmap-und-workflow.md) - Phasenplan `0A` bis `8` inkl. Split `1A`/`1B` und `2A`/`2B`
- [Phasenprotokoll Phase 1](./todo/phasen/phase-01.md) - Fortschritt und append-only Umsetzungsprotokoll fuer Phase 1A / 1B
- [Phasenprotokoll Phase 2](./todo/phasen/phase-02.md) - Fortschritt und append-only Umsetzungsprotokoll fuer Phase 2A / 2B
- [Phasenprotokoll Phase 3](./todo/phasen/phase-03.md) - Fortschritt und append-only Umsetzungsprotokoll fuer Phase 3A / 3B / 3C
- [Phasenprotokoll Phase 4](./todo/phasen/phase-04.md) - Fortschritt und append-only Umsetzungsprotokoll fuer Phase 4A / 4B
- [Phasenprotokoll Phase 5](./todo/phasen/phase-05.md) - Fortschritt und append-only Umsetzungsprotokoll fuer Phase 5A / 5B
- [Terminal-Regeln](./antigravity-terminal-rules.md) - Allow-/Deny-Regeln fuer lokale und Agent-Terminals
