# 08 - Meine Genehmigungen und Verlauf (/history)

Dieses Kapitel beschreibt, wie Antragsteller und Paechter ihre bisher ausgestellten Einfahrgenehmigungen ohne Benutzerkonto und ohne Passwort jederzeit selbst einsehen, offene Zahlungsdaten pruefen und die zugehoerigen A4-PDF-Ausweise erneut herunterladen koennen.

Der Bereich **Meine Genehmigungen** ist direkt ueber den gleichnamigen Link in der Kopf- und Fusszeile des oeffentlichen Bereichs sowie unter der Adresse `/history` erreichbar.

## 1. Persoenlichen Zugangslink anfordern (`/history`)

1. Oeffnen Sie **`/history`** (oder klicken Sie in der Navigation auf **Meine Genehmigungen**).
2. Geben Sie im Feld **E-Mail-Adresse** genau die Adresse ein, mit der Sie Ihre Einfahrgenehmigungen beantragt haben.
3. Klicken Sie auf **Zugangslink anfordern**.

Aus Gruenden des Datenschutzes zeigt die Seite nach dem Absenden **immer dieselbe neutrale Rueckmeldung** an:

> "Falls zu dieser E-Mail-Adresse Genehmigungen vorliegen, wurde ein persoenlicher Zugangslink versendet."

Dadurch kann niemand von aussen herausfinden, ob zu einer bestimmten E-Mail-Adresse bereits Antraege oder Genehmigungen gespeichert sind. Eine E-Mail wird ausschliesslich dann verschickt, wenn mindestens eine nicht anonymisierte Genehmigung zu dieser Adresse vorhanden ist.

Zum Schutz vor Missbrauch ist die Anforderung zeitlich begrenzt (maximal **5 Anfragen pro 15 Minuten** je IP-Adresse). Ausserdem schuetzt ein unsichtbares Sicherheitsverfahren gegen automatisierte Anfragen.

**Tipp:** Pruefen Sie bitte auch Ihren Spam- oder Junk-Ordner, falls die E-Mail nicht innerhalb weniger Minuten im Posteingang erscheint. Falls Sie bereits in derselben Browsersitzung angemeldet sind, zeigt `/history` oben zusaetzlich einen Hinweis mit dem Button **Zur Genehmigungsuebersicht**.

## 2. Einmal-Link oeffnen (30 Minuten gueltig)

Die E-Mail enthaelt einen persoenlichen Einmal-Link (`/history/access?token=...`). Fuer diesen Link gelten drei Sicherheitsregeln:

- **Einmalig verwendbar:** Sobald der Link einmal geoeffnet wurde, wird er sofort entwertet. Ein zweiter Klick (auch ein versehentlicher Doppelklick) wird aus Sicherheitsgruenden abgelehnt - fordern Sie bei Bedarf einfach einen neuen Link unter `/history` an.
- **30 Minuten gueltig:** Nicht genutzte Links verfallen automatisch nach **30 Minuten**.
- **Kein Token in der Browser-URL:** Beim Klick auf den Link prueft das System den Zugang und leitet Sie sofort automatisch auf die saubere Uebersichtsseite **`/history/overview`** weiter. Der geheime Zugangscode bleibt niemals in der Adresszeile Ihres Browsers stehen.

## 3. Eigene Genehmigungen einsehen (`/history/overview`)

Nach der Anmeldung sehen Sie eine uebersichtliche Liste aller nicht anonymisierten Einfahrgenehmigungen, die unter Ihrer E-Mail-Adresse gespeichert sind (neueste zuerst).

Fuer jede Genehmigung werden folgende Angaben angezeigt:

- **Genehmigungscode** und aktueller **Live-Status** als farbiger Hinweis (z. B. `Gueltig`, `Ruhezeit`, `Noch nicht gueltig`, `Unbezahlt`, `Abgelaufen`, `Gesperrt` oder `Storniert`).
- **Genehmigungsart und Fahrzeugtyp** (z. B. `PKW`, `LKW` oder `Carsharing`).
- **Gueltigkeitszeitraum** (`von` - `bis`).
- **Parzelle** und **Kennzeichen** (bei Fahrzeugen ohne festes Kennzeichen erscheint **`Wechselndes Fahrzeug`**).
- **Gutschein** (Code und abgezogener Rabattbetrag), falls bei der Antragstellung ein Gutschein eingeloest wurde.
- **Gebuehr / Zahlung** (Betrag in EUR und Zahlungsstatus, z. B. `Bezahlt`, `Offen` oder `Kostenlos`).
- **Erstellungsdatum** und Uhrzeit.

**Hinweis zum Datenschutz:** Interne Vermerke der Vereinsverwaltung (wie interne Kommentare oder interne Sperrgruende) werden in der Selbstauskunft niemals angezeigt.

### Offene Ueberweisung und SEPA-Verwendungszweck

Solange eine aktive Genehmigung noch **nicht bezahlt** ist, erscheint direkt in der jeweiligen Karte ein gelber **Zahlungshinweis** mit:

- dem offenen Betrag in EUR,
- dem Faelligkeitsdatum (falls zutreffend),
- und dem vorbereiteten **SEPA-Verwendungszweck** (`EFG-...`), den Sie unveraendert in Ihre Ueberweisung uebernehmen koennen.

Bei bezahlten, erlassenen oder kostenlosen Genehmigungen (z. B. durch einen 100-%-Gutschein) wird dieser Hinweis automatisch ausgeblendet.

## 4. A4-PDF erneut herunterladen (`/history/pdf/{id}`)

Unter jeder Genehmigungskarte finden Sie den Button **Als PDF speichern**.

- Das PDF wird immer frisch als A4-Ausweis mit aktuellem QR-Code, Vereinslogo, Einfahr- und Ruhezeiten sowie Feiertagshinweisen erzeugt und als Download gespeichert.
- Sie koennen ausschliesslich Ihre **eigenen** Genehmigungen herunterladen. Der Zugriff auf fremde oder bereits anonymisierte Genehmigungen wird strikt blockiert (HTTP `403`).
- Nach Ablauf der Sitzung oder nach dem Abmelden ist kein direkter PDF-Download mehr moeglich.

## 5. Sitzungsdauer und Abmelden (`POST /history/logout`)

Aus Sicherheitsgruenden ist Ihre persoenliche Sitzung in der Genehmigungsuebersicht zeitlich befristet (standardmaessig **30 Minuten**). Die genaue Uhrzeit des Ablaufs wird im Kopfbereich der Seite `/history/overview` angezeigt.

Wenn Sie fertig sind - insbesondere an gemeinsam genutzten Computern oder Tablets -, klicken Sie im oberen Bereich auf **Abmelden**. Dadurch wird Ihr temporaerer Zugang sofort beendet und Sie werden zurueck auf `/history` geleitet. Um spaeter erneut auf Ihre Genehmigungen zuzugreifen, fordern Sie einfach einen neuen Einmal-Link an.

## 6. Neuen Antrag stellen

Ueber den Button **Neuen Antrag stellen** auf `/history` oder `/history/overview` gelangen Sie jederzeit direkt zurueck zum oeffentlichen Antragsformular (`/`). Eine Beschreibung des gesamten Antrags- und Pruefvorgangs finden Sie in [05 - Oeffentlicher Antrag, Pruefung und PDF-Download](./05-oeffentlicher-antrag-pruefung-und-pdf.md).
