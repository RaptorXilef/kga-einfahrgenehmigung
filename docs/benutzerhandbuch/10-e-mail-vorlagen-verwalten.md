# 10 - E-Mail-Vorlagen verwalten

Dieses Kapitel beschreibt die Verwaltung der automatischen System-E-Mails unter **System -> E-Mail-Vorlagen** (`/system/email-templates`). Der Bereich steht ausschliesslich berechtigten Konten mit dem Recht `system.settings.manage` (z. B. Administrator oder Superadmin) zur Verfuegung. Fuer alle anderen Konten bleibt der Menuepunkt ausgeblendet.

## Welche automatischen E-Mails koennen angepasst werden?

Die Anwendung verwaltet vier vordefinierte Textvorlagen. Ohne eigene Aenderung wird automatisch der werkseitige Standardtext verwendet:

| Vorlagen-Schluessel   | Bezeichnung im Bereich                  | Wann wird diese E-Mail versendet?                                                            |
| --------------------- | --------------------------------------- | -------------------------------------------------------------------------------------------- |
| `permit_verification` | **Antragsbestaetigung (Double-Opt-In)** | Nach einem oeffentlichen Antrag mit Bestaetigungslink und 6-stelligem Kurzcode.              |
| `history_magic_link`  | **Zugangslink Verlauf (Self-Service)**  | Wenn ein Paechter einen Einmal-Link fuer **Meine Genehmigungen** (`/history`) anfordert.     |
| `payment_confirmed`   | **Zahlungsbestaetigung**                | Optional, sobald eine Genehmigung im Finanzbereich als bezahlt verbucht wird.                |
| `payment_reminder`    | **Zahlungserinnerung**                  | Bei Einzel-, Sammel- oder automatischen Cron-Zahlungserinnerungen fuer offene Genehmigungen. |

## Uebersichtsseite (`/system/email-templates`)

In der Uebersicht sehen Sie fuer jede der vier Vorlagen:

- **Vorlage:** Bezeichnung und kurze Beschreibung des Verwendungszwecks.
- **Aktueller Betreff:** Die aktuell wirksame Betreffzeile (entweder Standard oder Ihre angepasste Fassung).
- **Status-Badge:**
  - `Standard`: Es gilt der unveraenderte Werkstext aus dem Systemkatalog.
  - `Angepasst`: Es liegt eine gespeicherte benutzerdefinierte Fassung vor.
- **Zuletzt geaendert:** Datum und Uhrzeit der letzten Speicherung in Berliner Zeit (`Europe/Berlin`) bzw. `-`, solange der Standardtext aktiv ist.
- **Aktion:** Schaltflaeche **Bearbeiten**, die zur Bearbeitungsansicht `/system/email-templates/{key}/edit` fuehrt.

## Vorlage bearbeiten und vorab pruefen (`/system/email-templates/{key}/edit`)

1. Klicken Sie in der Uebersicht bei der gewuenschten Vorlage auf **Bearbeiten**.
2. Passen Sie im Formular den **Betreff** (einzeilig, maximal 200 Zeichen) und den **Nachrichtentext** (Klartext mit Absaetzen, maximal 10.000 Zeichen) an. Leerzeilen trennen Absaetze in der automatisch formatierten HTML- und Text-E-Mail.
3. Nutzen Sie die erlaubten **Platzhalter** in der Form `{{platzhalter}}`, die unterhalb des Editors in der Tabelle **Erlaubte Platzhalter** inklusive Bedeutung und Beispielwert aufgelistet sind.
4. Klicken Sie auf **Vorschau aktualisieren**, um Ihren Entwurf serverseitig mit realistischen Beispieldaten zu pruefen, **ohne** ihn bereits zu speichern. Die Vorschau wird unterhalb des Formulars angezeigt; ein Hinweisbanner bestaetigt, dass der Entwurf noch nicht gespeichert ist.
5. Wenn Betreff, Absaetze und Platzhalter passen, klicken Sie auf **Vorlage speichern**. Der Status wechselt sofort auf `Angepasst`, und alle ab diesem Zeitpunkt versendeten E-Mails nutzen den neuen Text.

### Erlaubte Platzhalter nach Vorlage

| Vorlage (`key`)       | Erlaubte Platzhalter                                                                                                                                                                                           |
| --------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `permit_verification` | `{{vereinsname}}`, `{{name}}`, `{{vorlage}}`, `{{gueltig_von}}`, `{{gueltig_bis}}`, `{{parzelle}}`, `{{betrag}}`, `{{rabatt_hinweis}}`, `{{link}}`, `{{kurzcode}}`, `{{ablauf_am}}`, `{{gueltigkeit_minuten}}` |
| `history_magic_link`  | `{{vereinsname}}`, `{{link}}`, `{{ablauf_am}}`, `{{gueltigkeit_minuten}}`                                                                                                                                      |
| `payment_confirmed`   | `{{vereinsname}}`, `{{name}}`, `{{code}}`, `{{vorlage}}`, `{{parzelle}}`, `{{gueltig_von}}`, `{{gueltig_bis}}`, `{{betrag}}`, `{{bezahlt_am}}`                                                                 |
| `payment_reminder`    | `{{vereinsname}}`, `{{name}}`, `{{code}}`, `{{vorlage}}`, `{{parzelle}}`, `{{gueltig_von}}`, `{{gueltig_bis}}`, `{{betrag}}`, `{{faellig_am}}`, `{{verwendungszweck}}`                                         |

_Hinweis:_ Beim Platzhalter `{{rabatt_hinweis}}` wird die Gutscheinzeile automatisch leer gelassen, wenn bei einem Antrag kein Gutschein eingeloeset wurde.

## Warum bestimmte Eingaben aus Sicherheitsgruenden abgelehnt werden

Zum Schutz der Anwendung und der E-Mail-Empfaenger gelten beim Vorschau-Lauf und beim Speichern feste Pruefregeln:

- **Keine unbekannten Platzhalter:** Nur die fuer die jeweilige Vorlage aufgelisteten Namen sind erlaubt (exakt ohne zusaetzliche Leerzeichen, z. B. `{{name}}` statt `{{ name }}`). Unbekannte Namen wie `{{test}}` werden abgelehnt.
- **Kein Template-Code:** Steuerzeichen wie `{% ... %}` oder `{# ... #}` sowie verschachtelte oder unvollstaendige Klammern (`{{{`, `}}}`, offene `{{` oder `}}`) werden grundsaetzlich abgewiesen. Dadurch kann kein Programmcode in E-Mails eingeschleust werden.
- **Klartext statt HTML:** Eingegebener Text wird beim Versand automatisch geschuetzt (HTML-Tags werden als reiner Klartext dargestellt und nicht als Code ausgefuehrt).
- **Sauberer Betreff:** Der Betreff darf weder leer sein noch Zeilenumbrueche oder Steuerzeichen enthalten.
- **Zeichenlimits:** Maximal `200` Zeichen fuer den Betreff und maximal `10.000` Zeichen fuer den Nachrichtentext.

## Auf Werkseinstellungen zuruecksetzen

Sobald eine Vorlage angepasst ist (Status `Angepasst`), erscheint im Editor die Schaltflaeche **Auf Standard zuruecksetzen**:

1. Klicken Sie auf **Auf Standard zuruecksetzen**.
2. Im Bestaetigungsdialog **Vorlage zuruecksetzen** bestaetigen Sie den Vorgang mit einem Klick auf **Auf Standard zuruecksetzen** (oder brechen ueber **Abbrechen** ab).
3. Die gespeicherte Anpassung wird entfernt (`POST /system/email-templates/{key}/reset`), und ab sofort gilt wieder der unveraenderte Standardtext aus dem Katalog.

## Nachvollziehbarkeit im Protokoll

Sowohl das Speichern einer Anpassung (`system.email_template.updated`) als auch das Zuruecksetzen (`system.email_template.reset`) wird im Bereich **System -> Protokoll** (`/system/audit-log`) protokolliert. Es werden ausschliesslich technische Metadaten (`template_key`, `was_customized`) festgehalten - keinerlei personenbezogene Empfaengerdaten.

## Weiterfuehrende Hinweise

- Die Verwaltung von Zahlungsbestaetigungen, manuellen Einzel-/Sammelerinnerungen sowie dem optionalen automatischen Cron-Versand wird in [09 - Finanzen, Mahnwesen und Auswertungen](./09-finanzen-mahnwesen-und-auswertungen.md) beschrieben.
- Hinweise zur Auswertung des Aenderungsprotokolls finden Sie in [04 - Protokoll und Nachvollziehbarkeit (Audit-Log)](./04-protokoll-und-nachvollziehbarkeit.md).
