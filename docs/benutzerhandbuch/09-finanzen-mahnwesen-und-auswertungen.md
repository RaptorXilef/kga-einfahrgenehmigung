# 09 - Finanzen, Mahnwesen und Auswertungen

Dieses Kapitel beschreibt den internen Bereich **Finanzen** (`/finance`) fuer Vorstand, Kassenfuehrung und berechtigte Sachbearbeitung. Alle Funktionen sind ueber die Seitenleiste unter **Finanzen -> Finanzen** erreichbar und stehen ausschliesslich Konten mit entsprechender Berechtigung zur Verfuegung.

## Kennzahlen-Uebersicht (KPI-Karten)

Oben auf der Seite `/finance` sehen Sie vier tagesaktuelle Kennzahlenkarten:

1. **Jahresumsatz (gewaehltes Jahr):** Gesamtsumme und Anzahl aller bezahlten, nicht stornierten Einfahrgenehmigungen, deren Zahlungsdatum (`Europe/Berlin`) im ausgewaehlten Kalenderjahr liegt.
2. **Aktueller Monat:** Bezahlte Einnahmen im laufenden Kalendermonat (ebenfalls nach Berliner Zahlungsdatum).
3. **Offene Forderungen:** Gesamtsumme und Anzahl aller unbezahlten, nicht stornierten Genehmigungen ueber alle Jahre hinweg.
4. **Ueberfaellig:** Anzahl und Gesamtsumme aller ueberfaelligen Genehmigungen, aufgeteilt in **Stufe 1** (kurz nach Faelligkeit) und **Stufe 2** (weiterhin ueberfaellig).

**Datenschutzhinweis:** Besitzt Ihr Konto das Recht `privacy.finance.view` nicht, werden Betraege automatisch als `***` maskiert, und Diagramme sowie der CSV-Export bleiben ausgeblendet.

## Monats- und Jahresumsatz-Diagramme (zeitzonensicher)

Berechtigte Konten (`stats.view` oder `stats.charts` zusammen mit `privacy.finance.view`) sehen zwei uebersichtliche Balkendiagramme mit zugehoerigen, barrierefreien Begleittabellen:

- **Monatsumsaetze (Jan bis Dez):** Zeigt fuer alle 12 Monate des ausgewaehlten Kalenderjahres die Anzahl der Zahlungen, den Umsatz sowie gewaehrte Rabatte. Monate ohne Zahlungen erscheinen lueckenlos mit `0,00 EUR`.
- **Jahresvergleich:** Stellt die jaehrlichen Gesamtumsaetze, Zahlungsanzahlen und Durchschnittsbetraege ueber alle verfuegbaren Jahre gegenueber.
- **Aufschluesselung nach Vorlage und Fahrzeugtyp:** Zwei kompakte Tabellen darunter fassen die bezahlten Umsaetze des gewaehlten Jahres nach Genehmigungsvorlage (z. B. 7 Tage, 14 Tage, Dauerkarte) und Fahrzeugtyp (PKW, LKW, Carsharing) zusammen.

### Warum Jahreswechsel-Ueberweisungen exakt zugeordnet werden

Alle Zahlungseingaenge werden nach dem **deutschen Zahlungsdatum (`Europe/Berlin`)** ausgewertet:

- Eine Ueberweisung, die in Deutschland am **31.12. um 23:30 Uhr** (22:30 UTC) verbucht wird, zaehlt exakt zum **Dezember des alten Jahres**.
- Eine Buchung am **01.01. um 00:15 Uhr** (31.12. 23:15 UTC) zaehlt sauber zum **Januar des neuen Jahres**.
- **DSGVO-anonymisierte Genehmigungen** bleiben in den Finanz- und Umsatzsummen vollstaendig enthalten. In der Zahlungsliste werden Name und E-Mail jedoch als `Anonymisiert` angezeigt.
- **Stornierte Genehmigungen** werden in den Umsatzsummen nicht mitgezaehlt.

## Zahlungsliste filtern

Ueber die Filterleiste unterhalb der Kennzahlenkarten waehlen Sie:

- **Kalenderjahr:** Beschraenkt Diagramme, Jahresauswertungen und (bei `Bezahlt`, `Erlassen` und `Alle`) die Zahlungsliste auf das gewaehlte Jahr.
- **Zahlungsliste (`status`):**
  - `Offene Zahlungen` (Standard)
  - `Nur ueberfaellige`
  - `Bezahlt (<Jahr>)`
  - `Erlassen (<Jahr>)`
  - `Alle (<Jahr>)`
- Bei mehr als 25 Eintraegen erscheint am Ende der Tabelle eine Seitennavigation (`Zurueck` / `Weiter`).

Die Filter enthalten keine personenbezogenen Daten in der Browser-URL. E-Mail-Adressen von Antragstellern werden ohne das Recht `privacy.emails.view` automatisch gekuerzt dargestellt (z. B. `a***@example.test`).

## Zahlung als bezahlt verbuchen

Mit dem Recht `finance.mark_paid` erscheint bei offenen, nicht stornierten und nicht anonymisierten Genehmigungen die Schaltflaeche **Bezahlt**:

1. Klicken Sie in der Zeile auf **Bezahlt**. Es oeffnet sich der Dialog **Zahlung verbuchen**.
2. Pruefen oder aendern Sie das optionale **Zahlungsdatum (Europe/Berlin)**. Ohne Aenderung wird das heutige Datum verwendet.
3. Lassen Sie **Zahlungsbestaetigung per E-Mail senden** aktiviert, wenn die Antragstellerin oder der Antragsteller automatisch eine Bestaetigungsmail erhalten soll (oder entfernen Sie den Haken fuer eine stille Nachbuchung).
4. Klicken Sie auf **Als bezahlt verbuchen**.

Die Genehmigung wird sofort dem passenden Monat und Jahr im Umsatzdiagramm zugeordnet, und der Vorgang wird im Protokoll (`finance.payment_marked_paid`) festgehalten.

## Zahlungserinnerungen senden (einzeln und im Sammelversand)

### Einzelne Zahlungserinnerung

Bei offenen, nicht stornierten und nicht anonymisierten Genehmigungen mit hinterlegter E-Mail-Adresse steht die Schaltflaeche **Erinnern** bereit:

1. Klicken Sie auf **Erinnern**. Der Dialog **Zahlungserinnerung senden** zeigt Genehmigungscode, SEPA-Verwendungszweck und den Status der **7-Tage-Sperrfrist (Cooldown)**.
2. Wurde innerhalb der letzten 7 Tage bereits eine Erinnerung versendet, erscheint ein Hinweis. Nur bei bewusstem Bedarf kann eine berechtigte Person das Haekchen **7-Tage-Sperrfrist manuell ueberschreiben** setzen.
3. Klicken Sie auf **Erinnerung senden**.

### Sammelversand fuer alle faelligen Genehmigungen

Oben rechts auf `/finance` finden berechtigte Personen (`finance.mark_paid`) die Schaltflaeche **Faellige erinnern (<Anzahl>)**:

1. Klicken Sie auf die Schaltflaeche, um den Bestaetigungsdialog **Alle faelligen Genehmigungen erinnern** zu oeffnen.
2. Bestaetigen Sie mit **Jetzt versenden**.
3. Es werden ausschliesslich **ueberfaellige, aktive, nicht gesperrte und nicht anonymisierte** Genehmigungen angeschrieben, deren letzte Erinnerung mindestens 7 Tage zurueckliegt. Bereits kuerzlich erinnerte Faelle werden automatisch uebersprungen.

Nach dem Versand informiert ein Hinweisbanner ueber die genaue Anzahl versendeter und uebersprungener Erinnerungen.

**Automatischer Versand & anpassbare Texte:** Faellige Zahlungserinnerungen koennen zusaetzlich automatisch per zeitgesteuertem Cronjob (HTTP `POST /api/cron/payment-reminders` mit `X-Cron-Token` oder CLI `app:finance:send-payment-reminders`) ausgefuehrt werden. Die Texte von Zahlungsbestaetigungen (`payment_confirmed`) und Zahlungserinnerungen (`payment_reminder`) lassen sich unter **System -> E-Mail-Vorlagen** individuell anpassen; Details finden Sie in [10 - E-Mail-Vorlagen verwalten](./10-e-mail-vorlagen-verwalten.md).

## CSV- und DATEV-Export fuer Excel und Buchhaltung

Konten mit `finance.export` und `privacy.finance.view` sehen rechts in der Filterleiste den Bereich **CSV / DATEV Export**:

1. Waehlen Sie den gewuenschten Export-Umfang:
   - `Bezahlt (<Jahr>)`: Alle im gewaehlten Kalenderjahr (`Europe/Berlin`) bezahlten, nicht stornierten Buchungen.
   - `Alle offenen Forderungen`: Alle aktuell unbezahlten, nicht stornierten Genehmigungen.
   - `Alle Buchungen (<Jahr>)`: Alle Buchungen des gewaehlten Jahres (nach Zahlungsdatum bzw. Erstelldatum bei offenen Eintraegen).
2. Klicken Sie auf **CSV herunterladen**.

### Technische Export-Eigenschaften

- **Excel-/DATEV-kompatibel:** UTF-8 mit BOM, Semikolon (`;`) als Trennzeichen, deutsches Komma als Dezimaltrennzeichen (z. B. `12,50`) und Datumsformat `TT.MM.JJJJ` (`Europe/Berlin`).
- **Dateiname:** `kga-finanzen-<JAHR>-<scope>.csv` (z. B. `kga-finanzen-2026-paid.csv`).
- **Schutz vor Tabellen-Formeln:** Zellinhalte, die in Tabellenkalkulationen als Formel ausgefuehrt werden koennten (z. B. Beginn mit `=`, `+`, `-`, `@` oder vorangestellten Leerzeichen), werden automatisch entschaerft.
- **Datenschutz im Export:** Ohne `privacy.emails.view` werden E-Mail-Adressen auch in der CSV-Datei maskiert exportiert (z. B. `a***@example.test`). Anonymisierte Genehmigungen enthalten in Name und E-Mail den Wert `Anonymisiert`.
- Jeder Export wird ohne personenbezogene Daten im Audit-Log (`finance.csv_exported`) protokolliert.
