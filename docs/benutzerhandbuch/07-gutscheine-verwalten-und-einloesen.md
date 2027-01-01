# 07 - Gutscheine verwalten und einloesen

Dieses Kapitel beschreibt, wie Antragsteller im oeffentlichen Formular einen Gutscheincode einloesen und wie berechtigte Mitarbeiter (z. B. Vorstand, Finanzen oder Sachbearbeitung) Rabatt- und Freigutscheine unter **Gutscheine** (`/vouchers`) anlegen, pflegen und sicher loeschen.

## 1. Gutschein im oeffentlichen Antrag einloesen (`/` und `/embed`)

Im oeffentlichen Antragsformular (sowohl auf `/` als auch in der Website-Einbettung `/embed`) befindet sich im Abschnitt **4. Gutscheincode (optional)** ein optionales Eingabefeld fuer Gutscheincodes, die der Verein ausgegeben hat (z. B. `V-ABCD-1234`).

### Live-Rabattvorschau und automatische Befreiung

1. Geben Sie den Gutscheincode ein. Gross-/Kleinschreibung und fuehrende/nachfolgende Leerzeichen werden automatisch normalisiert.
2. Klicken Sie auf **Gutschein pruefen** (oder warten Sie kurz nach der Eingabe bzw. wechseln Sie das Feld).
3. Die Vorschaukarte aktualisiert sich sofort ohne Neuladen der Seite ueber `POST`:
   - Bei einem **gueltigen Gutschein** erscheinen zusaetzlich die Zeilen **Regulaere Gebuehr**, die Rabattbezeichnung (z. B. `50 % Rabatt`, `Festbetrag (-5,00 EUR)` oder `Kostenlos (100 %)`) mit abgezogenem Betrag sowie die neue **Gebuehr**.
   - Faellt der Endbetrag durch den Gutschein auf **`0,00 EUR`**, gilt die Genehmigung automatisch als **Kostenlos** (`free`).
   - Im Statusbereich unterhalb des Eingabefelds erscheint eine klare Rueckmeldung (z. B. `Gutschein angewendet: 50 % Rabatt`).

Alle Preis- und Gutscheinpruefungen laufen per `POST` im Hintergrund, sodass keine Antragsdaten in der Browser-URL auftauchen.

### Was passiert bei ungueltigen oder eingeschraenkten Gutscheinen?

Kann ein eingegebener Code nicht angewendet werden, zeigt das Formular eine verstaendliche Begruendung direkt unter dem Eingabefeld an und blockiert das Absenden mit diesem Code:

- **Unbekanntes Format oder nicht gefunden:** Der Code entspricht nicht dem erwarteten Format (3 bis 50 Zeichen, nur Buchstaben, Ziffern, Bindestrich oder Unterstrich) oder existiert nicht.
- **Deaktiviert:** Der Gutschein wurde durch die Verwaltung voruebergehend oder dauerhaft gesperrt.
- **Noch nicht gueltig / Abgelaufen:** Das heutige Datum liegt vor dem Startdatum (`Gueltig ab`) oder nach dem Enddatum (`Gueltig bis`) in der Vereinszeitzone (`Europe/Berlin`).
- **Aufgebraucht:** Die festgelegte maximale Anzahl an Einloesungen ist bereits erreicht.
- **Vorlagenbeschraenkung:** Der Gutschein gilt ausschliesslich fuer eine andere Genehmigungsart (z. B. nur fuer `Ausnahmegenehmigung 7 Tage`).

Wenn Sie keinen Gutschein nutzen moechten, lassen Sie das Feld einfach leer.

### Bestaetigung per E-Mail und Bestaetigungsseite (`/permit/confirmation`)

- In der Double-Opt-In-E-Mail werden der angewandte Gutscheincode, der Rabattbetrag und die regulaere Gebuehr zusaetzlich aufgefuehrt.
- Die **endgueltige Einloesung** erfolgt erst atomar in dem Moment, in dem Sie den Bestaetigungslink anklicken oder den 6-stelligen Code auf `/verify` bestaetigen. So wird verhindert, dass ein zwischenzeitlich aufgebrauchter oder deaktivierter Gutschein doppelt angerechnet wird.
- Auf der Bestaetigungsseite **`/permit/confirmation`** werden der Gutscheincode, der abgezogene Rabatt und die regulaere Gebuehr angezeigt.
- **Keine Ueberweisung bei `0,00 EUR`:** Wenn die Gebuehr durch den Gutschein vollstaendig erlassen wurde (`Kostenlos`), blendet `/permit/confirmation` den gelben **Zahlungshinweis mit SEPA-Verwendungszweck automatisch aus**. Sie koennen Ihr A4-PDF direkt herunterladen.

## 2. Gutscheine in der Verwaltung pflegen (`/vouchers`)

In der internen Seitenleiste erscheint die Gruppe **Gutscheine** mit den Eintraegen **Alle Gutscheine** (`/vouchers`) und **Neuer Gutschein** (`/vouchers/create`) nur dann, wenn Ihr Konto die jeweiligen Berechtigungen besitzt (`vouchers.view` bzw. `vouchers.create`). Es werden keine Schaltflaechen angezeigt, die auf HTTP `403` fuehren.

### Uebersicht und Filter (`/vouchers`)

Die Tabelle zeigt pro Gutschein:

- **Code & Notiz** (interne Beschreibung, z. B. Anlass oder Projekt),
- **Rabatt** (`Kostenlos (100 %)`, `X % Rabatt` oder `Festbetrag (-X,XX EUR)`),
- **Nutzung** (`eingeloest / maximal` oder `eingeloest / unbegrenzt`),
- **Gueltigkeitszeitraum** (`von - bis`, `ab`, `bis` oder `Unbefristet`),
- **Vorlage** (`Alle Vorlagen` oder die beschraenkte Genehmigungsart),
- **Status** (`Aktiv`, `Geplant`, `Deaktiviert`, `Abgelaufen` oder `Aufgebraucht`),
- sowie die fuer Ihr Konto freigegebenen **Aktionen** (`Bearbeiten`, `Aktivieren`/`Deaktivieren`, `Loeschen`).

Ueber die Filterleiste lassen sich Gutscheine nach **Status** und **Rabattart** eingrenzen.

### Neuen Gutschein oder Stapel anlegen (`/vouchers/create`)

Auf `/vouchers/create` richten Sie einzelne Codes oder ganze Serien ein:

1. **Einzel-Code oder Stapel-Erstellung (`1..50`):**
   - Bei **Anzahl = 1** koennen Sie optional einen eigenen Code angeben (3 bis 50 Zeichen) oder das Feld leer lassen, um automatisch einen eindeutigen Code mit dem angegebenen **Praefix** (Standard `V`, z. B. `V-ABCD-1234`) zu erzeugen.
   - Bei **Anzahl > 1 (bis maximal `50`)** wird das Feld fuer einen eigenen Code automatisch ausgeblendet und deaktiviert; das System erzeugt automatisch eindeutige Zufallscodes ohne verwechselbare Zeichen (`0`, `O`, `1`, `I`).
2. **Rabattart auswaehlen:**
   - **Kostenlos (100 %):** Erlasst die gesamte Gebuehr (Endbetrag `0,00 EUR`); das Wertfeld wird automatisch ausgeblendet und deaktiviert.
   - **Prozentrabatt:** Ganze Zahl zwischen `1` und `100` Prozent (z. B. `50`).
   - **Festbetrag (`-X,XX EUR`):** Euro-Betrag (z. B. `5,00`), der von der regulaeren Gebuehr abgezogen wird. Ist der Gutscheinbetrag hoeher als die Gebuehr, betraegt der Endpreis `0,00 EUR`.
3. **Einschraenkungen & Optionen:**
   - **Maximale Einloesungen:** Ganze Zahl `>= 1` oder leer lassen fuer unbegrenzte Nutzungen.
   - **Gueltig ab / Gueltig bis (einschliesslich):** Optionales Datumsfenster im Format `JJJJ-MM-TT` (das Enddatum darf nicht vor dem Startdatum liegen).
   - **Beschraenkung auf Vorlage:** Optional auf eine bestimmte Genehmigungsart einschraenken; leer lassen fuer alle Vorlagen.
   - **Interne Notiz & Aktiv-Schalter:** Optionale Notiz (max. `500` Zeichen) sowie sofortige Freigabe oder vorlaeufige Deaktivierung.

### Bestehenden Gutschein bearbeiten (`/vouchers/{id}/edit`)

Aus Gruenden einer lueckenlosen Abrechnung bleiben **Gutscheincode** und **Rabattart/-wert** nach dem Anlegen unveraenderlich. Anpassbar sind:

- **Aktiv-Status**,
- **Maximale Einloesungen** (darf nicht kleiner als die Zahl der bisherigen Einloesungen sein),
- **Gueltigkeitszeitraum** (`Gueltig ab` / `Gueltig bis`),
- **Vorlagenbeschraenkung**,
- sowie die **interne Notiz**.

### Aktivieren / Deaktivieren (`/vouchers/{id}/toggle`)

Mit der Berechtigung `vouchers.suspend` koennen Gutscheine direkt aus der Uebersicht per einem Klick gesperrt (**Deaktivieren**) oder wieder freigegeben (**Aktivieren**) werden. Deaktivierte Gutscheine lassen sich im oeffentlichen Formular nicht mehr pruefen oder einloesen; historische Einloesungen bleiben erhalten.

### Endgueltig loeschen mit Step-Up-Bestaetigung (`/vouchers/{id}/delete`)

Das endgueltige Entfernen eines Gutscheins setzt die Berechtigung `vouchers.delete` sowie eine **aktive Sicherheitsbestaetigung (Step-Up)** voraus:

1. Klicken Sie in der Tabellenzeile auf **Loeschen**.
2. Es oeffnet sich ein Bestaetigungsdialog, der den genauen Gutscheincode anzeigt und darauf hinweist, dass ggf. eine kurze Passwort- oder Passkey-Bestaetigung folgt.
3. Nach Bestaetigung wird der Gutschein (inkl. zugehoeriger technischer Einloese-Zuordnungen) endgueltig entfernt und im Audit-Log dokumentiert.
