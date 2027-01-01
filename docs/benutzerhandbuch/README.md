# Benutzerhandbuch: KGA Einfahrgenehmigung

Dieses Verzeichnis enthaelt die lebende Benutzerdokumentation fuer Paechter, Vorstand, Finanzen, Sachbearbeitung und Pruefer vor Ort.

## Verfuegbare Kapitel

- [01 - Erste Schritte und Anmeldung](./01-erste-schritte-und-login.md) - Login (inkl. transparenter Passwort-Aktualisierung und 2FA-Schritt `/login/2fa`), Inaktivitaets-Dialog, Seitenleiste, Hell-/Dunkel-/Auto-Umschalter, `/dashboard` und `/profile`
- [02 - Benutzer, Rollen und Berechtigungen](./02-benutzer-rollen-und-berechtigungen.md) - Benutzerverwaltung (`/users`), Rollenverwaltung (`/roles`), Step-Up-Pflicht fuer sensible Aktionen, Direktrechte, Systemrollen, `(i)`-Hilfen und Anti-Lockout-Regeln
- [03 - Kontosicherheit, Zwei-Faktor-Anmeldung (2FA) und Sitzungen](./03-kontosicherheit-mfa-und-sitzungen.md) - Authenticator-App (`/account/security`), Notfall-Codes, Pflicht- vs. freiwillige 2FA, Ersteinrichtung ohne Aussperrung, Passwort-Bestaetigung (`/account/step-up`) und Multi-Tab-Abmeldung
- [04 - Protokoll und Nachvollziehbarkeit (Audit-Log)](./04-protokoll-und-nachvollziehbarkeit.md) - System -> Protokoll (`/system/audit-log`), automatisch protokollierte Sicherheits- und Verwaltungsereignisse, Filter nach Aktion/Akteur-Typ/Rollen-Momentaufnahme/Zeitraum, JSON-Details und gezieltes Einblenden von Superadmin-Eintraegen
- [Rollen- und Berechtigungsmatrix (Referenz)](../rollen-und-berechtigungsgruppen.md) - Vollstaendiges Verzeichnis aller 49 Berechtigungsschluessel und Standardrollen

## Geplante Kapitel (folgende Phasen)

1. Einfahrgenehmigung beantragen (Standard-Website & eingebettetes Formular `/embed`)
2. E-Mail-Bestaetigung, Zahlung (Ueberweisung, optional PayPal, optional Mollie) und Gutscheine
3. QR-Pruefung vor Ort (`/check?code=...`) und Oeffnungs-/Ruhezeiten
4. Paechter-Verlauf per Magic-Link oder optionalem Paechter-Konto (`/history`)
5. Erweiterte Verwaltung (Bank-Import CAMT/CSV, Exporte, Audit-Log, Backups, Wartung & Updates)

Die Kapitel werden mit dem Abschluss jeder Fachphase im Doku-Sync-Schritt detailliert ausgebaut.
