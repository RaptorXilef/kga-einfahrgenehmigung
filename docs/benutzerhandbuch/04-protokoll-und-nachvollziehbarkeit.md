# 04 - Protokoll und Nachvollziehbarkeit (Audit-Log)

Dieses Kapitel erklaert fuer Verwaltung, Vorstand und berechtigte Mitarbeitende, wie sicherheits- und verwaltungsrelevante Vorgaenge unter **System -> Protokoll** (`/system/audit-log`) automatisch aufgezeichnet, gefiltert und geprueft werden.

## Wo finde ich das Protokoll?

Nach der Anmeldung erscheint in der linken Seitenleiste der Bereich **System** mit dem Eintrag **Protokoll**.

- Dieser Menuepunkt ist **nur sichtbar**, wenn Ihr Konto das Recht `system.audit.view` besitzt (oder als Superadmin eingerichtet ist).
- Ohne diese Berechtigung wird der Menuepunkt ausgeblendet; ein direkter Aufruf von `/system/audit-log` wird sicher verweigert.

## Welche Ereignisse werden automatisch protokolliert?

Die Anwendung zeichnet wichtige Sicherheits- und Verwaltungsschritte automatisch mit Zeitstempel, Aktion, Akteur, Rollen-Momentaufnahme, Ziel und IP-Adresse auf:

- **An- und Abmeldung:** Erfolgreiche Anmeldungen (`auth.login.success`), fehlgeschlagene Anmeldeversuche (`auth.login.failed`) sowie Abmeldungen (`auth.logout`).
- **Zwei-Faktor-Anmeldung (2FA) und Notfall-Codes:** Erfolgreiche 2FA-Pruefungen (`auth.2fa.success`), Fehlversuche (`auth.2fa.failed`), verwendete Einmal-Notfall-Codes (`auth.2fa.recovery_used`), Aktivierung/Deaktivierung der Authenticator-App (`account.totp.enabled`, `account.totp.disabled`) und Neu-Erzeugung von Notfall-Codes (`account.recovery_codes.regenerated`).
- **Passkeys (WebAuthn):** Registrierung (`auth.passkey.registered`), Loeschung (`auth.passkey.deleted`), erfolgreiche und fehlgeschlagene Passkey-Anmeldungen (`auth.passkey.login_success`, `auth.passkey.login_failed`), Passkey-2FA (`auth.passkey.2fa_success`) sowie Passkey-Step-Up (`auth.passkey.step_up_success`).
- **Identitaets-Bestaetigung (Step-Up):** Erfolgreiche und fehlgeschlagene Passwort-Bestaetigungen vor sensiblen Aktionen (`auth.step_up.success`, `auth.step_up.failed`).
- **Profil- und Passwortaenderungen:** Eigene Passwortwechsel (`profile.password.changed`, `account.password.changed`), Aenderungen des Benutzernamens (`profile.username.changed`) sowie Hochladen oder Entfernen des Profilbilds (`profile.avatar.updated`, `profile.avatar.removed`).
- **Benutzer- und Rollenverwaltung:** Erstellen, Aktualisieren, Aktivieren, Deaktivieren, Passwort-Zuruecksetzen und Loeschen von Benutzerkonten (`user.created`, `user.updated`, `user.activated`, `user.deactivated`, `user.password_reset`, `user.deleted`) sowie Erstellen, Aktualisieren und Loeschen von Rollen (`role.created`, `role.updated`, `role.deleted`).
- **Systemwartung:** Ausgefuehrte Verschluesselungs-Schluesselrotationen (`system.encryption.key_rotated`).

**Wichtig fuer Datenschutz und Sicherheit:** Passwoerter, geheime Schluessel, Tokens, Notfall-Codes, Cookies und andere vertrauliche Angaben werden **niemals** im Klartext gespeichert. Sensible Felder in Zusatzdetails werden automatisch unkenntlich gemacht (`[REDACTED]`).

## So nutzen Sie die Filter

Oberhalb der Protokolltabelle koennen Sie die Anzeige gezielt einschraenken und ueber **Filtern** anwenden. Sobald mindestens ein Filter aktiv ist, erscheint der Link **Zuruecksetzen**.

1. **Aktion:** Zeigt nur eine bestimmte Ereignisart (z. B. `auth.login.failed` oder `role.updated`). Die Auswahlliste enthaelt nur Aktionen, die fuer Ihr Konto sichtbar sein duerfen.
2. **Akteur-Typ:** Filtert nach der Art des Ausloesers:
   - **Superadmin** (`superadmin`) - nur in der Auswahl sichtbar, wenn Sie Superadmin-Eintraege einsehen duerfen
   - **Mitarbeitende** (`staff`) - regulaere Verwaltungskonten
   - **Antragstellende** (`applicant`) - fuer zukuenftige oeffentliche Antragsablaeufe
   - **System / Cron** (`system_cron`) - automatische Aufgaben und Konsolenbefehle (z. B. Schluesselrotation)
   - **Anonym** (`anonymous`) - nicht angemeldete Zugriffe (z. B. fehlgeschlagener Anmeldeversuch)
3. **Rolle:** Filtert nach der **historischen Rollen-Momentaufnahme** zum Zeitpunkt der Aktion. Auch wenn eine Rolle spaeter umbenannt oder geloescht wurde, bleibt sie fuer aeltere Eintraege sauber zuordenbar und filterbar.
4. **Datum von / Datum bis:** Einschraenkung auf Kalendertage in der Vereinszeitzone (`Europe/Berlin`). Beide Grenzen sind inklusive. Falls versehentlich das Enddatum vor dem Startdatum liegt, tauscht das System den Zeitraum automatisch sinnvoll aus.
5. **Suche:** Durchsucht Aktion, Benutzernamen, Rollennamen und Ziel-ID unabhaengig von Gross- und Kleinschreibung (bis 100 Zeichen).

Die Ergebnisse werden in Seiten zu je **25 Eintraegen** (neueste zuerst) angezeigt. Ueber **Zurueck** und **Weiter** unterhalb der Tabelle blaettern Sie bei gesetzten Filtern weiter, ohne die Auswahl zu verlieren.

## Zusatzdetails pruefen (`Kontext anzeigen`)

In der Spalte **Details** koennen Sie bei Eintraegen mit Zusatzinformationen auf **Kontext anzeigen** klicken. Die technischen Details werden uebersichtlich und schreibgeschuetzt als formatiertes JSON aufgeklappt (z. B. `permissions_count`, `method` oder `remaining_codes`). Alle Werte sind sicher gegen Schadcode aufbereitet.

## Wie funktionieren Superadmin-Eintraege?

Aktionen von Superadmin-Konten werden aus Sicherheitsgruenden **immer vollstaendig protokolliert** - sie koennen nicht abgeschaltet oder umgangen werden.

- **Standardansicht:** In der normalen Ansicht sind Superadmin-Eintraege **standardmaessig ausgeblendet**, damit das regulaere Arbeitsprotokoll uebersichtlich bleibt und besonders schuetzenswerte Verwaltungsvorgaenge nicht versehentlich sichtbar sind.
- **Gezieltes Einblenden:** Nur wenn Ihr Konto **entweder** selbst Superadmin ist **oder** ausdruecklich die Sonderberechtigung **`system.audit.view_superadmin`** erhalten hat, erscheint im Filterbereich das Kontrollkaestchen **"Superadmin-Eintraege einblenden"** (mit kurzer `(i)`-Erklaerung).
- **Ohne diese Berechtigung:** Das Kontrollkaestchen und der Akteur-Typ `Superadmin` werden nicht angezeigt. Auch ein manuelles Anhaengen von `?include_superadmin=1` an die Browser-Adresse zeigt **keine** Superadmin-Eintraege an.
- **Hinweis zur Rolle "Administrator":** Die Sonderberechtigung `system.audit.view_superadmin` ist bewusst **nicht** im Sammelrecht `system.manage` und **nicht** im Platzhalter `*` enthalten. Nur ein Superadmin kann sie gezielt einzelnen Konten zuweisen.
