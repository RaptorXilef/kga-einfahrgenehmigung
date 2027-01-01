# Rollen und Berechtigungsgruppen (v2 Permission Registry)

Diese Referenz dokumentiert das vollstaendige Berechtigungssystem der **KGA Einfahrgenehmigung** auf Basis von `App\Identity\Domain\PermissionCatalog`, `App\Identity\Domain\EffectivePermissions` und `App\Identity\Domain\AccessPolicy`.

## Aufloesungsmodell (Additive Vereinigung)

Die effektiven Berechtigungen eines Mitarbeiterkontos werden deterministisch als **additive Vereinigung (Union)** berechnet:

```text
effektive_rechte = aufloesung(rolle.permissions U user.direct_permissions)
```

Regeln der Aufloesung (`EffectivePermissions::resolve()`):

1. **Superadmin (`is_superadmin = true`):** Erhaelt saemtliche bekannten Schluessel des Katalogs sowie die Attribute `SUPERADMIN` und `*`.
2. **Normaler Benutzer (`is_superadmin = false`):**
   - Alle gueltigen Schluessel aus `rolle.permissions` und `user.direct_permissions` werden vereinigt. Unbekannte Schluessel werden ignoriert (fail-closed).
   - Fuer jeden gewaehrten Schluessel werden alle zugehoerigen `impliedKeys` transitiv direkt aufgeloest und aktiviert.
   - **Wildcard (`*`) mit expliziter Ausnahme:** Enthaelt eine Rolle oder ein Benutzerkonto den Platzhalter `*`, werden alle Katalog-Schluessel gewaehrt, bei denen `assignableByNonSuperadmin === true` gilt. Das Recht `system.audit.view_superadmin` besitzt `assignableByNonSuperadmin: false` und ist **explizit vom Wildcard `*` und von `system.manage` ausgeschlossen**.
3. **Kontroll-Attribut:** `PermissionVoter` prueft sowohl alle 49 Katalog-Schluessel als auch `SUPERADMIN`. Inaktive Konten (`is_active = false`) werden grundsaetzlich abgewiesen.

## Vollstaendige Permission Registry (`PermissionCatalog`, 49 Schluessel)

Alle 49 kanonischen Berechtigungsschluessel sind thematisch in 9 Gruppen gegliedert:

### Basis-Zugriff (1 Schluessel)

| Schluessel     | Bezeichnung                                 | Beschreibung                                                                                     | Implizierte Rechte / Besonderheiten |
| -------------- | ------------------------------------------- | ------------------------------------------------------------------------------------------------ | ----------------------------------- |
| `admin.access` | Zugriff auf den internen Verwaltungsbereich | Grundrecht fuer den Zugang zum internen Dashboard und allen freigegebenen Verwaltungsfunktionen. | -                                   |

### Genehmigungen (10 Schluessel)

| Schluessel                     | Bezeichnung                                  | Beschreibung                                                                                 | Implizierte Rechte / Besonderheiten                                                                                                                                                                    |
| ------------------------------ | -------------------------------------------- | -------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| `permits.manage`               | Vollzugriff auf Genehmigungen (Sammelrecht)  | Umfasst alle Genehmigungsrechte inkl. Ansehen, Ausstellen, Sperren, Drucken und Exportieren. | `permits.view`, `permits.create`, `permits.suspend`, `permits.print`, `permits.export.active`, `permits.export.future`, `permits.export.active_future`, `permits.export.expired`, `permits.export.all` |
| `permits.view`                 | Alle Genehmigungen ansehen                   | Erlaubt die Suche und Einsicht bestehender Einfahrgenehmigungen.                             | -                                                                                                                                                                                                      |
| `permits.create`               | Genehmigungen manuell ausstellen             | Erlaubt das manuelle Anlegen neuer Genehmigungen fuer Parzellen und Besucher.                | -                                                                                                                                                                                                      |
| `permits.suspend`              | Genehmigungen sperren und entsperren         | Erlaubt das voruebergehende oder dauerhafte Sperren sowie Reaktivieren von Genehmigungen.    | -                                                                                                                                                                                                      |
| `permits.print`                | Genehmigungen drucken und als PDF speichern  | Erlaubt den Abruf druckfaehiger PDF-Ausweise mit QR-Code.                                    | -                                                                                                                                                                                                      |
| `permits.export.active`        | Export: Aktive Genehmigungen                 | Erlaubt den Export aktuell gueltiger Genehmigungen.                                          | -                                                                                                                                                                                                      |
| `permits.export.future`        | Export: Zukuenftige Genehmigungen            | Erlaubt den Export geplanter, zukuenftig gueltiger Genehmigungen.                            | -                                                                                                                                                                                                      |
| `permits.export.active_future` | Export: Aktive und zukuenftige Genehmigungen | Erlaubt den kombinierten Export aktueller und zukuenftiger Genehmigungen.                    | -                                                                                                                                                                                                      |
| `permits.export.expired`       | Export: Abgelaufene Genehmigungen            | Erlaubt den Export bereits abgelaufener Genehmigungen.                                       | -                                                                                                                                                                                                      |
| `permits.export.all`           | Export: Alle Genehmigungen (ohne Zeitfilter) | Erlaubt den vollstaendigen Export aller Genehmigungen unabhaengig vom Zeitraum.              | -                                                                                                                                                                                                      |

### Vorlagen (11 Schluessel)

| Schluessel             | Bezeichnung                                    | Beschreibung                                                                         | Implizierte Rechte / Besonderheiten                                                                                                                                                                       |
| ---------------------- | ---------------------------------------------- | ------------------------------------------------------------------------------------ | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `template.manage`      | Alle Ausstellungsvorlagen nutzen (Sammelrecht) | Schaltet alle Standard-, Dauerkarten- und Spezialvorlagen fuer die Ausstellung frei. | `template.std_7`, `template.std_14`, `template.std_30`, `template.perm_3`, `template.perm_6`, `template.perm_9`, `template.perm_12`, `template.custom_std`, `template.custom_perm`, `template.std_klause` |
| `template.std_7`       | Vorlage: Ausnahme 7 Tage                       | Erlaubt die Auswahl der 7-Tage-Ausnahmevorlage.                                      | -                                                                                                                                                                                                         |
| `template.std_14`      | Vorlage: Ausnahme 14 Tage                      | Erlaubt die Auswahl der 14-Tage-Ausnahmevorlage.                                     | -                                                                                                                                                                                                         |
| `template.std_30`      | Vorlage: Ausnahme 30 Tage                      | Erlaubt die Auswahl der 30-Tage-Ausnahmevorlage.                                     | -                                                                                                                                                                                                         |
| `template.perm_3`      | Vorlage: Dauerkarte 1 Quartal                  | Erlaubt die Auswahl der Dauerkarte fuer 1 Quartal (3 Monate).                        | -                                                                                                                                                                                                         |
| `template.perm_6`      | Vorlage: Dauerkarte 2 Quartale                 | Erlaubt die Auswahl der Dauerkarte fuer 2 Quartale (6 Monate).                       | -                                                                                                                                                                                                         |
| `template.perm_9`      | Vorlage: Dauerkarte 3 Quartale                 | Erlaubt die Auswahl der Dauerkarte fuer 3 Quartale (9 Monate).                       | -                                                                                                                                                                                                         |
| `template.perm_12`     | Vorlage: Dauerkarte 4 Quartale                 | Erlaubt die Auswahl der Dauerkarte fuer 4 Quartale (12 Monate).                      | -                                                                                                                                                                                                         |
| `template.custom_std`  | Vorlage: Spezialzeitraum Standard              | Erlaubt frei definierbare Zeitraeume fuer Standard-Genehmigungen.                    | -                                                                                                                                                                                                         |
| `template.custom_perm` | Vorlage: Spezialzeitraum Dauerkarte            | Erlaubt frei definierbare Zeitraeume fuer Dauerkarten.                               | -                                                                                                                                                                                                         |
| `template.std_klause`  | Vorlage: Spezialzeitraum Klause                | Erlaubt die Ausstellung spezieller Genehmigungen fuer die Klause.                    | -                                                                                                                                                                                                         |

### Gutscheine (5 Schluessel)

| Schluessel         | Bezeichnung                              | Beschreibung                                                                          | Implizierte Rechte / Besonderheiten                                       |
| ------------------ | ---------------------------------------- | ------------------------------------------------------------------------------------- | ------------------------------------------------------------------------- |
| `vouchers.manage`  | Vollzugriff auf Gutscheine (Sammelrecht) | Umfasst das Ansehen, Erstellen, Aktivieren/Deaktivieren und Loeschen von Gutscheinen. | `vouchers.view`, `vouchers.create`, `vouchers.suspend`, `vouchers.delete` |
| `vouchers.view`    | Gutschein-Uebersicht ansehen             | Erlaubt die Einsicht aller vorhandenen Gutscheincodes und Einloesungen.               | -                                                                         |
| `vouchers.create`  | Neue Gutscheine erzeugen                 | Erlaubt das Anlegen neuer Wert- oder Einmalgutscheine.                                | -                                                                         |
| `vouchers.suspend` | Gutscheine aktivieren und deaktivieren   | Erlaubt das Sperren oder Freigeben bestehender Gutscheine.                            | -                                                                         |
| `vouchers.delete`  | Gutscheine unwiderruflich loeschen       | Erlaubt das endgueltige Entfernen nicht benoetigter Gutscheine.                       | -                                                                         |

### Finanzen (7 Schluessel)

| Schluessel              | Bezeichnung                                          | Beschreibung                                                                                 | Implizierte Rechte / Besonderheiten                                                                                          |
| ----------------------- | ---------------------------------------------------- | -------------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------- |
| `finance.manage`        | Vollzugriff auf Finanzen (Sammelrecht)               | Umfasst Zahlungsuebersicht, Bestaetigungen, Kontoauszugs-Importe, Mollie und Kassen-Exporte. | `finance.view`, `finance.mark_paid`, `finance.bank_import`, `finance.camt_import`, `finance.mollie.manage`, `finance.export` |
| `finance.view`          | Zahlungsuebersicht ansehen                           | Erlaubt die Einsicht offener und bezahlter Gebuehren.                                        | -                                                                                                                            |
| `finance.mark_paid`     | Zahlungen manuell bestaetigen                        | Erlaubt das manuelle Verbuchen eingegangener Bar- oder Ueberweisungszahlungen.               | -                                                                                                                            |
| `finance.bank_import`   | Kontoauszuege importieren (CSV)                      | Erlaubt den CSV-Import von Bankumsaetzen zum automatischen Zahlungsabgleich.                 | -                                                                                                                            |
| `finance.camt_import`   | Bankumsaetze importieren (CAMT / Berliner Sparkasse) | Erlaubt den strukturierten CAMT-XML-Import von Kontoauszuegen.                               | -                                                                                                                            |
| `finance.mollie.manage` | Online-Zahlungen (Mollie) verwalten                  | Erlaubt die Verwaltung von Mollie-Zahlungsstatus, Rueckerstattungen und Abgleichen.          | -                                                                                                                            |
| `finance.export`        | Finanzdaten fuer die Kasse exportieren               | Erlaubt den Export von Einnahmen- und Zahlungslisten fuer die Buchhaltung.                   | -                                                                                                                            |

### Statistiken (3 Schluessel)

| Schluessel      | Bezeichnung                            | Beschreibung                                                              | Implizierte Rechte / Besonderheiten |
| --------------- | -------------------------------------- | ------------------------------------------------------------------------- | ----------------------------------- |
| `stats.view`    | Statistiken ansehen                    | Erlaubt den Zugriff auf allgemeine Kennzahlen und Auswertungen.           | -                                   |
| `stats.charts`  | Wachstums-Diagramme ansehen            | Zeigt zeitliche Verlaeufe und Diagramme (schliesst `stats.view` mit ein). | `stats.view`                        |
| `stats.ranking` | Parzellen-Auswertung (Ranking) ansehen | Zeigt Auswertungen pro Parzelle (schliesst `stats.view` mit ein).         | `stats.view`                        |

### Datenschutz (2 Schluessel)

| Schluessel             | Bezeichnung                                   | Beschreibung                                                                      | Implizierte Rechte / Besonderheiten |
| ---------------------- | --------------------------------------------- | --------------------------------------------------------------------------------- | ----------------------------------- |
| `privacy.finance.view` | Betraege und Umsaetze unverschleiert anzeigen | Ohne dieses Recht werden sensible Finanzsummen in Uebersichten maskiert.          | -                                   |
| `privacy.emails.view`  | E-Mail-Adressen im Klartext anzeigen          | Ohne dieses Recht werden E-Mail-Adressen von Antragstellern gekuerzt dargestellt. | -                                   |

### Verwaltung (2 Schluessel)

| Schluessel            | Bezeichnung                                   | Beschreibung                                                                                  | Implizierte Rechte / Besonderheiten |
| --------------------- | --------------------------------------------- | --------------------------------------------------------------------------------------------- | ----------------------------------- |
| `system.users.manage` | Benutzerkonten verwalten (inkl. Direktrechte) | Erlaubt das Anlegen, Bearbeiten und Deaktivieren von Konten sowie Zuweisen von Direktrechten. | `admin.access`                      |
| `system.roles.manage` | Rollen und Rechte verwalten                   | Erlaubt das Erstellen und Bearbeiten von Rollen innerhalb der eigenen Berechtigungen.         | `admin.access`                      |

### System (8 Schluessel)

| Schluessel                     | Bezeichnung                                       | Beschreibung                                                                                           | Implizierte Rechte / Besonderheiten                                                                                                                                                                            |
| ------------------------------ | ------------------------------------------------- | ------------------------------------------------------------------------------------------------------ | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `system.manage`                | Vollzugriff auf Systemfunktionen (Sammelrecht)    | Umfasst alle Systemrechte ausser der Einsicht in Superadmin-Audit-Eintraege.                           | `admin.access`, `system.users.manage`, `system.roles.manage`, `system.settings.manage`, `system.logs.view`, `system.audit.view`, `system.backup.manage`, `system.maintenance.execute`, `system.update.execute` |
| `system.settings.manage`       | Vereinseinstellungen und Fristen bearbeiten       | Erlaubt Aenderungen an Vereinsdaten, Gebuehren, Fristen und E-Mail-Vorlagen.                           | -                                                                                                                                                                                                              |
| `system.logs.view`             | E-Mail- und Systemprotokolle ansehen              | Erlaubt die Einsicht in technische Versand- und Systemprotokolle.                                      | -                                                                                                                                                                                                              |
| `system.audit.view`            | Aenderungsprotokoll (Audit-Log) ansehen           | Erlaubt die Einsicht nachvollziehbarer Aenderungen an Daten und Rechten.                               | -                                                                                                                                                                                                              |
| `system.audit.view_superadmin` | Superadmin-Eintraege im Audit-Log sichtbar machen | Wird weder durch `system.manage` noch durch den Platzhalter `*` vererbt. Vergabe nur durch Superadmin. | **`assignableByNonSuperadmin: false`**; explizit von `*` und `system.manage` ausgeschlossen                                                                                                                    |
| `system.backup.manage`         | Sicherungen erstellen und wiederherstellen        | Erlaubt das Erzeugen, Herunterladen und Einspielen von Datenbanksicherungen.                           | -                                                                                                                                                                                                              |
| `system.maintenance.execute`   | Wartungsarbeiten und Aufgaben ausfuehren          | Erlaubt Wartungslaeufe wie Cache-Bereinigung oder Bereinigungsaufgaben.                                | -                                                                                                                                                                                                              |
| `system.update.execute`        | System-Aktualisierungen durchfuehren              | Erlaubt das Anwenden von System- und Datenbank-Aktualisierungen.                                       | -                                                                                                                                                                                                              |

## Die 4 geseedeten Systemrollen (`PermissionCatalog::defaultRoles()`)

Alle vier Systemrollen werden durch `php bin/console app:identity:bootstrap-superadmin` (auch mit `--roles-only`) idempotent mit `is_system = true` angelegt.

| Rollen-ID        | Name            | Beschreibung                                                                                           | Zugewiesene Schluessel                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        |
| ---------------- | --------------- | ------------------------------------------------------------------------------------------------------ | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `role_admin`     | Administrator   | Vollzugriff auf alle Verwaltungsfunktionen (ohne automatische Einsicht in Superadmin-Audit-Eintraege). | `*` (gilt fuer alle Schluessel mit `assignableByNonSuperadmin = true`; schliesst `system.audit.view_superadmin` **aus**)                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                      |
| `role_finance`   | Finanzen        | Zahlungspruefung, Kassen-Exporte, Gutscheine, Statistiken und Genehmigungsverwaltung.                  | `admin.access`, `finance.export`, `finance.mark_paid`, `finance.view`, `permits.create`, `permits.print`, `permits.suspend`, `permits.view`, `privacy.emails.view`, `privacy.finance.view`, `stats.charts`, `stats.ranking`, `stats.view`, `template.custom_perm`, `template.custom_std`, `template.manage`, `template.perm_12`, `template.perm_3`, `template.perm_6`, `template.perm_9`, `template.std_14`, `template.std_30`, `template.std_7`, `vouchers.create`, `vouchers.delete`, `vouchers.suspend`, `vouchers.view`, `permits.export.active`, `permits.export.future`, `permits.export.expired`, `permits.export.active_future`, `permits.export.all` |
| `role_support`   | Sachbearbeitung | Ausstellung und Druck von Genehmigungen, Gutscheinpflege sowie Einsicht in Zahlungen und Protokolle.   | `admin.access`, `finance.view`, `permits.create`, `permits.print`, `permits.view`, `privacy.emails.view`, `system.logs.view`, `template.custom_perm`, `template.custom_std`, `template.manage`, `template.perm_12`, `template.perm_3`, `template.perm_6`, `template.perm_9`, `template.std_14`, `template.std_30`, `template.std_7`, `vouchers.create`, `vouchers.suspend`, `vouchers.view`, `permits.export.active`, `permits.export.future`, `permits.export.active_future`                                                                                                                                                                                 |
| `role_inspector` | Pruefer vor Ort | Lesezugriff auf Genehmigungen zur Kontrolle auf dem Vereinsgelaende.                                   | `admin.access`, `permits.view`                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                |

_Hinweis:_ `role_finance` und `role_support` enthalten `template.manage` sowie die zugehoerigen Einzelvorlagen explizit (ausser `template.std_klause`, das in `template.manage` aber bereits implizit mit aufgeloest wird). Erweiterte Import-Rechte wie `finance.bank_import`, `finance.camt_import` und `finance.mollie.manage` sind standardmaessig nicht vorab in `role_finance` enthalten und koennen bei Bedarf durch einen Superadmin bzw. ueber `role_admin` zugewiesen werden.

## Anti-Lockout- und Anti-Privilege-Escalation-Invarianten (`AccessPolicy`)

Die reine Domain-Klasse `App\Identity\Domain\AccessPolicy` erzwingt saemtliche Schutzregeln sowohl bei HTTP-Aktionen als auch fuer die UI-Sichtbarkeit (`canEdit*` / `canDelete*`, damit keine 403-Buttons angezeigt werden):

1. **Passwort-Mindestlaenge:** `MIN_PASSWORD_LENGTH = 12` (UTF-8-Zeichen, getrimmt nicht leer).
2. **Schutz vor Selbst-Aussperrung:**
   - Ein Benutzer darf das eigene Konto nicht loeschen (`assertCanDeleteUser`).
   - Ein Benutzer darf das eigene Konto nicht deaktivieren (`assertCanSaveUser`).
   - Ein Superadmin darf sich den Superadmin-Status nicht selbst entziehen.
   - Ein Benutzer darf sich selbst das Recht `system.users.manage` nicht entziehen (geprueft gegen die resultierenden effektiven Rechte aus neuer Rolle + neuen Direktrechten).
3. **Schutz des letzten aktiven Superadmins:**
   - Ist `activeSuperadminCount <= 1`, darf der letzte aktive Superadmin weder deaktiviert noch herabgestuft noch geloescht werden.
4. **Anti-Privilege-Escalation (Benutzer & Direktrechte):**
   - Ohne Superadmin-Status darf niemand den Superadmin-Status vergeben oder bestehende Superadmin-Konten bearbeiten, deren Passwort zuruecksetzen, deren Avatar aendern oder sie loeschen.
   - Ohne Superadmin-Status duerfen nur Berechtigungen zugewiesen werden, die `EffectivePermissions::canGrant()` bestehen (`assignableByNonSuperadmin === true` und selbst vorhanden). Wildcard `*` darf nur ein Superadmin vergeben.
   - Controller-seitig prueft `UserController` zusaetzlich, dass ein Nicht-Superadmin kein fremdes Konto bearbeiten, dessen Passwort/Avatar aendern oder es loeschen kann, wenn dessen aktuelle Gesamtmenge (Rolle + Direktrechte) weitergehende Rechte als die eigenen umfasst.
   - `direct_permissions` werden beim Speichern immer mit `allowWildcard: false` gefiltert.
5. **Anti-Privilege-Escalation & Schutzregeln (Rollen):**
   - `role_admin` darf ausschliesslich von einem Superadmin bearbeitet werden.
   - Ohne Superadmin-Status darf niemand Rollen bearbeiten, loeschen oder erstellen, die Rechte enthalten, die der Akteur nicht selbst vergeben darf.
   - Systemrollen (`is_system = true` oder `id === 'role_admin'`) koennen niemals geloescht werden.
   - Rollen mit zugewiesenen Benutzern (`assignedUserCount > 0`) koennen nicht geloescht werden (zusaetzlich durch Datenbank-FK `ON DELETE RESTRICT` abgesichert).
6. **Wildcard-Ausschluss fuer Superadmin-Audit:**
   - `system.audit.view_superadmin` hat `assignableByNonSuperadmin: false`.
   - Ein Nicht-Superadmin (selbst mit Rolle `role_admin` und Wildcard `*`) kann dieses Recht weder automatisch erhalten noch weitervergeben.
   - Superadmin-Audit-Eintraege bleiben damit standardmaessig verborgen, sofern nicht ein Superadmin explizit zugreift oder das Recht einem Konto direkt zuweist.
