# 05 - Oeffentlicher Antrag, Pruefung und PDF-Download

Dieses Kapitel beschreibt, wie Paechter, Gaeste, Handwerker und Lieferanten eine Einfahrgenehmigung ueber das oeffentliche Webformular oder die eingebettete Variante auf der Vereinswebsite beantragen, per E-Mail bestaetigen, als A4-PDF herunterladen und vor Ort ueber den QR-Code oder den Genehmigungscode pruefen lassen.

## 1. Einfahrgenehmigung beantragen (`/` und `/embed`)

Das oeffentliche Antragsformular ist direkt ueber die Startseite `/` erreichbar. Alternativ kann der Verein dasselbe Formular ohne Kopf- und Fusszeile als schlankes Iframe unter `/embed` in die bestehende Vereinswebsite einbinden.

### Einbettung auf der Vereinswebsite (`/embed`)

Aus Sicherheitsgruenden erlaubt `/embed` die Darstellung in einem Iframe standardmaessig **nicht** (fail-closed: `frame-ancestors 'none'`). Erst wenn der Betreiber in der Serverkonfiguration (`APP_EMBED_FRAME_ANCESTORS`) ausdruecklich eine oder mehrere vertrauenswuerdige `https://`-Domains der eigenen Vereinswebsite freigibt, laesst sich `/embed` dort einbetten. Alle anderen Seiten (insbesondere Verwaltung, Anmeldung und Pruefung) verbieten Iframes grundsaetzlich.

### Fahrzeugtypen, Pflichtfelder und Progressive Disclosure

Im ersten Formularbereich waehlen Antragsteller die **Genehmigungsart** (z. B. `Ausnahmegenehmigung 7 Tage`), den **Fahrzeugtyp**, den **Zweck** sowie das gewuenschte **Startdatum** (`Gueltig ab`; bei Vorlagen mit freier Laufzeit erscheint zusaetzlich `Gueltig bis (einschl.)`).

Das Formular blendet Felder abhaengig vom Fahrzeugtyp automatisch ein oder aus:

| Fahrzeugtyp                                          | Kennzeichen                         | Feld "Firma / Dienstleister" | Hinweis                                                                                    |
| ---------------------------------------------------- | ----------------------------------- | ---------------------------- | ------------------------------------------------------------------------------------------ |
| **PKW** (`pkw`)                                      | **Pflichtfeld** (z. B. `B-AB 1234`) | Ausgeblendet und deaktiviert | Fuer private Fahrzeuge muss ein gueltiges Kfz-Kennzeichen angegeben werden.                |
| **LKW** (`lkw`)                                      | Optional                            | Eingeblendet und aktiv       | Geeignet fuer Lieferanten, Handwerker oder Speditionen; das Kennzeichen kann frei bleiben. |
| **Carsharing / Ohne festes Kennzeichen** (`sharing`) | Optional                            | Eingeblendet und aktiv       | Ideal fuer Wechsel- oder Carsharing-Fahrzeuge ohne vorab bekanntes Kennzeichen.            |

Ausgeblendete Felder werden technisch deaktiviert (`disabled`), sodass versehentlich zuvor eingegebene Werte nicht mitgesendet werden.

### Live-Preisvorschau, Oeffnungszeiten und Ruhezeiten

Neben bzw. unterhalb des Formulars zeigt die Vorschaukarte sofort und ohne Neuladen der Seite:

- die berechnete **Gebuehr** in EUR (abhaengig von Vorlage und Fahrzeugtyp),
- den inklusiven **Gueltigkeitszeitraum** (z. B. `01.05.2027 - 07.05.2027` bei 7 Tagen),
- die gueltigen **Einfahr- und Ruhezeiten** fuer den gewaehlten Zeitraum (Sommer mit Mittagsruhe `13:00 - 15:00 Uhr`, Winter durchgehend `07:00 - 20:00 Uhr`, Sonntage geschlossen),
- sowie eventuelle **Feiertage im Zeitraum**, an denen keine Einfahrt erlaubt ist (inkl. gesetzlicher Feiertage in Berlin und `Heiligabend`).

Alle Aenderungen an Vorlage, Fahrzeugtyp oder Datum werden sicher per `POST` im Hintergrund neu berechnet (ohne persoenliche Angaben in der URL).

### Schutz vor automatisierten Spam-Antraegen

Um den Verein vor Fake- und Werbeantraegen zu schuetzen, prueft das Formular automatisch und ohne Drittanbieter-Tracker:

- eine kurze automatische Sicherheitspruefung im Browser (falls aktiviert; der Absenden-Button ist waehrend der kurzen Berechnung gesperrt und zeigt den Status direkt an),
- eine realistische Mindestzeit zwischen Seitenaufruf und Absenden,
- das Blockieren von Links, Webadressen und HTML-Code in Namens- oder Firmenfeldern,
- sowie die Pruefung gegen bekannte Wegwerf-E-Mail-Domains und auf einen erreichbaren Mailserver der angegebenen E-Mail-Domain.

### Gutscheincode (optional)

Im Abschnitt **4. Gutscheincode (optional)** koennen Antragsteller einen vom Verein ausgegebenen Rabatt- oder Freigutschein eingeben und direkt ueber **Gutschein pruefen** testen. Die Vorschaukarte zeigt daraufhin regulaere Gebuehr, Rabatt und Endbetrag (bei `0,00 EUR` automatisch als **Kostenlos**). Eine ausfuehrliche Anleitung finden Sie in [07 - Gutscheine verwalten und einloesen](./07-gutscheine-verwalten-und-einloesen.md).

### Einwilligungen und Absenden

Vor dem Absenden muessen die drei Pflichthinweise (**AGB**, **Datenschutz** und **Gartenordnung**) bestaetigt werden. Ausserdem verhindert das System doppelte aktive Genehmigungen fuer dasselbe Kfz-Kennzeichen im ueberschneidenden Zeitraum.

Nach dem erfolgreichen Absenden ist die Genehmigung noch **nicht** endgueltig angelegt: Sie erhalten eine Bestaetigungs-E-Mail und werden automatisch auf `/verify` weitergeleitet.

## 2. E-Mail-Adresse bestaetigen (`/verify`) und Bestaetigung (`/permit/confirmation`)

Die E-Mail-Bestaetigung (Double-Opt-In) stellt sicher, dass nur echte Antragsteller mit erreichbarer E-Mail-Adresse eine Genehmigung erzeugen. Der Link und der 6-stellige Code sind **30 Minuten** gueltig.

Sie haben zwei gleichwertige Moeglichkeiten:

1. **Direktlink aus der E-Mail:** Ein Klick auf den Bestaetigungslink in der E-Mail schliesst die Pruefung automatisch ab.
2. **Manuelle Code-Eingabe:** Auf der Seite `/verify` geben Sie die im Antrag verwendete **E-Mail-Adresse** und den **6-stelligen Bestaetigungscode** (z. B. `123456`) ein und klicken auf **Bestaetigung abschliessen**.

### Sicherheit: Kein Token in der Browser-URL

Sobald Link oder Code erfolgreich geprueft wurden, leitet die Anwendung sofort per Weiterleitung (`303 See Other`) auf die saubere Uebersichtsseite **`/permit/confirmation`** um. Das geheime Bestaetigungstoken bleibt **niemals** in der Adresszeile des Browsers stehen und wird auch nicht an andere Seiten weitergegeben (`Referrer-Policy: no-referrer`, `Cache-Control: no-store, private`).

### Uebersicht, Verwendungszweck und A4-PDF-Download

Auf `/permit/confirmation` sehen Sie:

- Ihren eindeutigen **Genehmigungscode** (z. B. `ZM-ABCD2345`),
- Genehmigungsart, Fahrzeugtyp, Zeitraum, Parzelle, Kennzeichen und Gebuehr,
- bei noch offener Zahlung den **Zahlungshinweis** mit Faelligkeitsdatum und dem vorbereiteten **SEPA-Verwendungszweck** (`EFG-<CODE>-<NACHNAME>-<VORNAME>`, automatisch auf maximal 140 Zeichen begrenzt; bei kostenfreien bzw. vollstaendig durch einen Gutschein bezahlten Antraegen wird dieser Hinweis automatisch ausgeblendet),
- die geltenden Einfahr-, Ruhe- und Feiertage fuer den Zeitraum,
- sowie den Button **Als PDF speichern** (`/permit/pdf`).

Das A4-PDF enthaelt einen lokal erzeugten QR-Code zur direkten Vor-Ort-Pruefung, das Vereinslogo, alle Genehmigungsdaten, Einfahr- und Ruhezeiten, Feiertagshinweise sowie die Bedingungen fuer die Einfahrt (Auslage hinter der Windschutzscheibe, Schrittgeschwindigkeit max. 5 km/h, kein Dauerparken auf Gemeinschaftswegen).

**Hinweis zum PDF-Download:** Der direkte Download unter `/permit/pdf` ist an die aktuelle Browsersitzung der gerade bestaetigten Genehmigung gebunden (`Cache-Control: no-store, private`). Speichern oder drucken Sie das PDF daher am besten direkt im Anschluss an die Bestaetigung. Falls Sie eine bereits ausgestellte Genehmigung spaeter erneut ansehen oder als PDF herunterladen moechten, nutzen Sie den Bereich **Meine Genehmigungen** (`/history`) - siehe [08 - Meine Genehmigungen und Verlauf (`/history`)](./08-meine-genehmigungen-und-verlauf.md).

## 3. Genehmigung vor Ort pruefen (`/check`)

Die Pruefseite `/check` ist sowohl ueber den aufgedruckten **QR-Code** (`/check?code=<GENEHMIGUNGSCODE>`) als auch ueber die manuelle Code-Eingabe in der oeffentlichen Navigation erreichbar. Die Suche akzeptiert ausschliesslich den opaken Genehmigungscode - **keine** Kennzeichen oder Namen.

### Statusanzeigen

Das Pruefergebnis zeigt eine klare Ampel-Einordnung:

- **Gueltig** (`valid`, gruen): Die Einfahrt ist aktuell erlaubt.
- **Ruhezeit / Ausserhalb der Einfahrzeit** (`rest_time`, gelb): Die Genehmigung ist grundsaetzlich gueltig, derzeit gilt aber Mittagsruhe, Sonntag, Feiertag oder Nachtzeit. Wenn moeglich, wird der **naechste erlaubte Einfahrtszeitpunkt** angezeigt.
- **Noch nicht gueltig** (`future`, gelb), **Unbezahlt** (`unpaid`, gelb): Einfahrt derzeit noch nicht freigegeben.
- **Abgelaufen** (`expired`, rot), **Gesperrt** (`suspended`, rot), **Storniert** (`cancelled`, rot), **Nicht gefunden** (`not_found`, rot): Keine Einfahrt erlaubt.

### Was oeffentlich sichtbar ist vs. was nur Personal sieht

| Angabe                                      | Oeffentliche Ansicht (Besucher / QR-Scan) | Interne Ansicht (Personal mit `permits.view`) |
| ------------------------------------------- | ----------------------------------------- | --------------------------------------------- |
| Status und Einfahrtserlaubnis               | Ja                                        | Ja                                            |
| Genehmigungscode, Art, Fahrzeugtyp          | Ja                                        | Ja                                            |
| Gueltigkeitszeitraum, Parzelle, Kennzeichen | Ja (ohne festes Kennzeichen als Text)     | Ja                                            |
| Einfahr-, Ruhe- und Feiertage               | Ja                                        | Ja                                            |
| Naechster erlaubter Einfahrtszeitpunkt      | Ja                                        | Ja                                            |
| Name des Inhabers / Firma                   | Nein                                      | Ja                                            |
| Interne Lebenszyklus-/Zahlungsdetails       | Nein                                      | Ja                                            |
| Sperrgrund (`suspension_reason`)            | **Nein**                                  | Ja                                            |
| Interner Hinweis (`internal_comment`)       | **Nein**                                  | Ja                                            |

Fuer historische, bereits gedruckte Vorstands-Prueflinks kann der Betreiber voruebergehend den Kompatibilitaetsmodus aktivieren (`APP_LEGACY_COMPAT_BOARD_HMAC_ENABLED`). Diese Links werden im internen Detailbereich ausdruecklich als `Legacy-Vorstandslink` gekennzeichnet und koennen nach dem Uebergang vollstaendig abgeschaltet werden.
