# Benutzerhandbuch: KGA Einfahrgenehmigung

Dieses Verzeichnis enthaelt die lebende Benutzerdokumentation fuer Paechter, Vorstand, Finanzen, Sachbearbeitung und Pruefer vor Ort.

## Verfuegbare Kapitel

- [01 - Erste Schritte und Anmeldung](./01-erste-schritte-und-login.md) - Login (inkl. transparenter Passwort-Aktualisierung und 2FA-Schritt `/login/2fa`), Inaktivitaets-Dialog, Seitenleiste, Hell-/Dunkel-/Auto-Umschalter, `/dashboard` und `/profile`
- [02 - Benutzer, Rollen und Berechtigungen](./02-benutzer-rollen-und-berechtigungen.md) - Benutzerverwaltung (`/users`), Rollenverwaltung (`/roles`), Step-Up-Pflicht fuer sensible Aktionen, Direktrechte, Systemrollen, `(i)`-Hilfen und Anti-Lockout-Regeln
- [03 - Kontosicherheit, Zwei-Faktor-Anmeldung (2FA) und Sitzungen](./03-kontosicherheit-mfa-und-sitzungen.md) - Authenticator-App (`/account/security`), Notfall-Codes, Pflicht- vs. freiwillige 2FA, Ersteinrichtung ohne Aussperrung, Passwort-Bestaetigung (`/account/step-up`) und Multi-Tab-Abmeldung
- [04 - Protokoll und Nachvollziehbarkeit (Audit-Log)](./04-protokoll-und-nachvollziehbarkeit.md) - System -> Protokoll (`/system/audit-log`), automatisch protokollierte Sicherheits- und Verwaltungsereignisse, Filter nach Aktion/Akteur-Typ/Rollen-Momentaufnahme/Zeitraum, JSON-Details und gezieltes Einblenden von Superadmin-Eintraegen
- [05 - Oeffentlicher Antrag, Pruefung und PDF-Download](./05-oeffentlicher-antrag-pruefung-und-pdf.md) - Oeffentliches Antragsformular (`/`) und Website-Einbettung (`/embed`), Fahrzeugtypen (`PKW`/`LKW`/`Carsharing`), Live-Preisvorschau, Double-Opt-In-Bestaetigung (`/verify` -> `/permit/confirmation`), A4-PDF-Download (`/permit/pdf`) und QR-Pruefung vor Ort (`/check?code=...`)
- [06 - Genehmigungsverwaltung und Schnellsuche](./06-genehmigungsverwaltung-und-schnellsuche.md) - Admin-Verwaltung (`/permits`), bidirektionale `POST`-Schnellsuche **Kennzeichen <-> Parzelle** ohne PII in der URL (`/dashboard` und `/permits/lookup`), Sitzungssuche (`/permits/search`), manuelle Anlage (`/permits/create`), Detailansicht (`/permits/{id}`), Zahlungen, Sperren, PDF-Ausweis sowie Step-Up-geschuetztes Stornieren und DSGVO-Anonymisieren
- [07 - Gutscheine verwalten und einloesen](./07-gutscheine-verwalten-und-einloesen.md) - Einloesung im oeffentlichen Formular (`/` und `/embed`) mit Live-Rabattvorschau und automatischer Befreiung bei `0,00 EUR`, Admin-Verwaltung (`/vouchers`, `/vouchers/create`, `/vouchers/{id}/edit`), Stapel-Erstellung (`1..50`), Aktivieren/Deaktivieren und Step-Up-geschuetztes Loeschen
- [08 - Meine Genehmigungen und Verlauf (`/history`)](./08-meine-genehmigungen-und-verlauf.md) - Passwortloser Einmal-Link per E-Mail (30 min gueltig, tokenfreie Weiterleitung auf `/history/overview`), Uebersicht eigener Genehmigungen inkl. Live-Status und SEPA-Verwendungszweck, erneuter A4-PDF-Download und sicheres Abmelden
- [09 - Finanzen, Mahnwesen und Auswertungen](./09-finanzen-mahnwesen-und-auswertungen.md) - Finanzuebersicht (`/finance`), KPI-Karten, zeitzonensichere Monats-/Jahresumsatzdiagramme mit Begleittabellen, Zahlungsverbuchung, Einzel- und Sammel-Zahlungserinnerungen (7-Tage-Cooldown) sowie geschuetzter Excel-/DATEV-CSV-Export
- [10 - E-Mail-Vorlagen verwalten](./10-e-mail-vorlagen-verwalten.md) - System -> E-Mail-Vorlagen (`/system/email-templates`), Status (`Standard` / `Angepasst`), sichere Vorschau mit erlaubten `{{platzhalter}}`-Werten, Schutz vor Template-Code und Zuruecksetzen auf Standard
- [Rollen- und Berechtigungsmatrix (Referenz)](../rollen-und-berechtigungsgruppen.md) - Vollstaendiges Verzeichnis aller 49 Berechtigungsschluessel und Standardrollen

## Geplante Kapitel (folgende Phasen)

1. Zahlung (Ueberweisung mit Bank-Import, optional PayPal, optional Mollie)
2. Erweiterte Verwaltung (Exporte, Backups, Wartung & Updates)
3. Optionales separates Paechter-Konto mit Passwort/2FA (Phase 6)

Die Kapitel werden mit dem Abschluss jeder Fachphase im Doku-Sync-Schritt detailliert ausgebaut.
