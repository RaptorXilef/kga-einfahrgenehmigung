# 06 - Genehmigungsverwaltung und Schnellsuche

Dieses Kapitel beschreibt die interne Verwaltung aller Einfahrgenehmigungen unter `/permits`, die prominente bidirektionale Schnellsuche **Kennzeichen <-> Parzelle** auf dem Dashboard (`/dashboard`) und unter `/permits/lookup`, das manuelle Ausstellen und Bearbeiten sowie Zahlungs-, Sperr- und Datenschutz-Aktionen.

Alle Funktionen richten sich strikt nach den Berechtigungen Ihrer Rolle. Schaltflaechen, Formulare oder Links fuer nicht freigegebene Aktionen werden automatisch ausgeblendet.

## Schnellsuche: Kennzeichen <-> Parzelle (`/dashboard` und `/permits/lookup`)

Fuer Konten mit dem Recht `permits.view` steht die Schnellsuche an zwei Stellen sofort bereit:

1. **Direkt auf dem Dashboard (`/dashboard`):** Im hervorgehobenen Bereich **Schnellsuche: Kennzeichen <-> Parzelle** direkt oberhalb der Kennzahlenkarten.
2. **Vollansicht (`/permits/lookup`):** Ueber den Seitenleisten-Eintrag **Genehmigungen -> Kennzeichen & Parzelle** oder den Link **Zur Vollsuche**.

### Suchrichtungen und Eingabeformate

Ueber das Auswahlfeld **Suchrichtung** koennen Sie die Suche gezielt eingrenzen oder automatisch erkennen lassen:

- **Automatisch erkennen (Standard):**
  - Reine Parzellennummern (auch mit fuehrenden Nullen, Buchstabenzusatz oder Unterparzelle wie `42`, `0042`, `42a`, `12/2`) suchen automatisch in Richtung **Parzelle -> Kennzeichen**.
  - Kennzeichen und Genehmigungscodes werden ueber den sicheren Kennzeichen-Suchindex bzw. exakt nach Code aufgeloest.
- **Kennzeichen -> Parzelle:** Findet die zugeordnete(n) Parzelle(n) unabhaengig von Bindestrichen, Leerzeichen oder Gross-/Kleinschreibung (z. B. `bab1234`, `B-AB 1234` oder `BAR-XY 99`). Die gefundenen Parzellen erscheinen kompakt als Uebersichts-Badges.
- **Parzelle -> Kennzeichen:** Listet alle Fahrzeuge und Genehmigungen einer Parzelle auf. Genehmigungen ohne festes Kennzeichen (z. B. Carsharing oder LKW mit wechselnden Fahrzeugen) werden deutlich als **`Wechselndes Fahrzeug`** ausgewiesen.
- **Genehmigungscode:** Exakte Suche nach dem aufgedruckten oder per E-Mail versendeten Code (z. B. `ZM-...` oder `E2E3C001`).

### Datenschutz: Keine Suchbegriffe in der Browser-URL

Die Schnellsuche uebertraegt Kennzeichen, Parzellennummern und Genehmigungscodes **ausschliesslich per geschuetztem `POST`-Formular** (mit CSRF-Schutz). Dadurch erscheinen **niemals** personenbezogene Daten oder Parzellennummern in der Browser-Adresszeile, im Verlauf oder in Webserver-Zugriffsprotokollen.

Treffer werden nach aktueller Relevanz sortiert (`Gueltig` vor `Ruhezeit`, `Unbezahlt`, `Zukuenftig`, `Gesperrt`, `Abgelaufen` und `Storniert`). Ueber **Leeren** setzen Sie die Vollsuche sauber zurueck.

## Live-Kennzahlenkarten auf dem Dashboard (`/dashboard`)

Sobald Ihr Konto das Recht `permits.view` besitzt, zeigt das Dashboard zusaetzlich drei tagesaktuelle Kennzahlenkarten:

- **Heute gueltig:** Aktive, nicht gesperrte Genehmigungen fuer den heutigen Tag (inkl. Gesamtzahl aktiver Genehmigungen). Der Link oeffnet direkt die vorfilterte Uebersicht.
- **Offene Zahlungen:** Aktive Genehmigungen mit offenem Zahlungsstatus.
- **Gesperrt:** Aktive, derzeit gesperrte Genehmigungen.

## Alle Genehmigungen (`/permits`)

Die Hauptuebersicht **Genehmigungen -> Alle Genehmigungen** (`/permits`) bietet eine ruhige, tabellarische Darstellung (auf Mobilgeraeten ab `360px` automatisch als Kartenansicht) mit **zwei bewusst getrennten Filterbereichen**:

### 1. Datenschutz-Suche per `POST` (Sitzungssuche)

Im oberen Suchfeld koennen Sie nach **Kennzeichen**, **Parzelle**, **E-Mail-Adresse** oder **Genehmigungscode** suchen.

- Die Suche wird per `POST /permits/search` ausschliesslich in Ihrer aktuellen Sitzung gespeichert und per `303`-Weiterleitung auf die saubere Adresse `/permits` zurueckgefuehrt.
- Es erscheinen **keine** personenbezogenen Daten in der URL.
- Ein Banner zeigt den aktiven Suchbegriff an. Ueber **Suche zuruecksetzen** entfernen Sie ihn mit einem Klick.

### 2. Nicht-personenbezogene Strukturfilter (`GET`)

Unterhalb der Trennlinie stehen rein strukturelle Filter zur Verfuegung, die sich auch als Lesezeichen speichern lassen:

- **Status (`lifecycle_state`):** Alle Status, Aktiv, Archiviert oder Storniert.
- **Zahlung (`payment_status`):** Alle Zahlungsstatus, Offen, Bezahlt, Kostenfrei oder Erlassen.
- **Fahrzeugtyp (`vehicle_type`):** Alle Fahrzeuge, PKW, LKW oder Carsharing.
- **Zeitraum (`validity`):** Alle Zeitraeume, Aktuell gueltig, Zukuenftig oder Abgelaufen.

Ohne `privacy.emails.view` werden E-Mail-Adressen gekuerzt dargestellt; ohne `privacy.finance.view` erscheinen Betraege maskiert als `***`.

## Genehmigung manuell anlegen (`/permits/create`)

Mitarbeitende mit dem Recht `permits.create` erreichen das Formular ueber **Genehmigungen -> Neu anlegen** (oder die Schaltflaeche auf dem Dashboard bzw. in der Uebersicht).

- **Alle 10 Vorlagen verfuegbar:** Neben der oeffentlichen 7-Tage-Vorlage stehen auch interne Vorlagen wie `std_14`, `std_30`, Dauerkarten (`perm_3` bis `perm_12`) sowie Spezialzeitraeume (`custom_std`, `custom_perm`, `std_klause`) zur Verfuegung.
- **Keine oeffentlichen Huerden:** Bei der internen Anlage entfallen Anti-Bot-Pruefung, Proof-of-Work und Double-Opt-In per E-Mail.
- **Fahrzeugtyp-Logik:** Bei `PKW` ist ein Kennzeichen Pflicht; bei `LKW` und `Carsharing` ist es optional (leer = `Wechselndes Fahrzeug`) und das Feld **Firma / Anbieter** wird eingeblendet.
- **Freier Preis & Zahlungsstatus:** Der Betrag kann leer bleiben (Standardtarif) oder als Euro-Wert ueberschrieben werden; zusaetzlich laesst sich der initiale Zahlungsstatus waehlen.

Nach erfolgreichem Speichern oeffnet sich automatisch die Detailansicht der neu angelegten Genehmigung.

## Detailansicht & Verwaltungsaktionen (`/permits/{id}`)

Die Detailansicht buendelt alle Angaben zu Zeitraum, Oeffnungszeiten, Feiertagen, Zahlung, SEPA-Verwendungszweck (`EFG-...`), Fahrzeug, Antragsteller und internem Hinweis. Je nach Berechtigung und aktuellem Status stehen folgende Aktionen zur Verfuegung:

| Aktion                                                 | Erforderliches Recht                      | Hinweise & Schutzmechanismen                                                                                                                            |
| ------------------------------------------------------ | ----------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Bearbeiten** (`/permits/{id}/edit`)                  | `permits.create`                          | Nur bei aktiven, nicht anonymisierten Genehmigungen; verschluesselte Suchindizes (Kennzeichen, E-Mail) werden beim Speichern automatisch neu berechnet. |
| **PDF-Ausweis** (`/permits/{id}/pdf`)                  | `permits.print`                           | Oeffnet das druckfaehige A4-PDF direkt im Browser (ohne Cache, mit `nosniff`).                                                                          |
| **Zahlung aktualisieren** (Bezahlt / Offen / Erlassen) | `finance.mark_paid` oder `permits.manage` | Nicht bei stornierten oder anonymisierten Genehmigungen; setzt bzw. leert den Zahlungszeitstempel automatisch.                                          |
| **Sperren**                                            | `permits.suspend`                         | Oeffnet einen Bestaetigungsdialog mit **Pflichtfeld fuer den internen Sperrgrund** (max. 500 Zeichen).                                                  |
| **Sperre aufheben**                                    | `permits.suspend`                         | Reaktiviert eine gesperrte aktive Genehmigung sofort.                                                                                                   |
| **Archivieren**                                        | `permits.suspend`                         | Ueberfuehrt eine aktive Genehmigung in den Status `Archiviert`.                                                                                         |
| **Stornieren**                                         | `permits.suspend` + **Step-Up**           | Oeffnet einen Bestaetigungsdialog; erfordert eine aktuelle Identitaetsbestaetigung (`/account/step-up`).                                                |
| **DSGVO anonymisieren**                                | `permits.manage` + **Step-Up**            | Oeffnet einen Warn-Dialog; loescht unwiderruflich alle personenbezogenen Daten, Kennzeichen, Suchindizes und die Parzellennummer.                       |

### Wichtige Hinweise zu Sperren, Stornieren & Anonymisierung

- **Sicherheitsdialoge statt Browser-Popups:** Kritische Aktionen (**Sperren**, **Stornieren**, **DSGVO anonymisieren**) oeffnen zugaengliche, tastaturbedienbare Dialogfenster mit klarer Warnung und Abbrechen-Schaltflaeche.
- **Step-Up-Schutz fuer destruktive Aktionen:** Beim **Stornieren** und **DSGVO-Anonymisieren** prueft das System, ob Ihre Identitaet kuerzlich bestaetigt wurde. Ist die Bestaetigung abgelaufen, werden Sie automatisch zu `/account/step-up` weitergeleitet und kehren danach sicher zur Genehmigung zurueck.
- **Unwiderrufliche Anonymisierung:** Nach der DSGVO-Anonymisierung enthaelt der Datensatz keinerlei Rueckschluesse mehr auf Person, Fahrzeug, E-Mail-Adresse oder Parzelle. Eine anonymisierte Genehmigung kann weder bearbeitet noch entsperrt, archiviert oder erneut anonymisiert werden.
- **Lueckenlose Nachvollziehbarkeit:** Alle Anlage-, Aenderungs-, Zahlungs-, Sperr-, Archiv-, Storno- und Anonymisierungsvorgaenge werden ohne Klartext-PII im Audit-Log (`/system/audit-log`) protokolliert.
