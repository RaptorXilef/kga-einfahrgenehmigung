# 02 - Benutzer, Rollen und Berechtigungen

Dieses Kapitel erklaert fuer Vorstand und Verwaltung, wie interne Mitarbeiterkonten unter `/users` sowie Funktionsrollen und Berechtigungen unter `/roles` gepflegt werden.

## Wie Berechtigungen funktionieren (Rolle + Direktrechte)

In der **KGA Einfahrgenehmigung** erhaelt jedes Mitarbeiterkonto seine Rechte aus zwei Bausteinen, die **additiv zusammengefuehrt** werden:

1. **Rollenrechte:** Jedes Konto ist genau einer Rolle zugewiesen (z. B. _Finanzen_, _Sachbearbeitung_, _Pruefer vor Ort_ oder einer selbst angelegten Rolle). Alle Rechte dieser Rolle gelten automatisch fuer das Konto.
2. **Direktrechte (pro Benutzer):** Zusaetzlich koennen Sie einem einzelnen Konto gezielt einzelne Rechte direkt zuweisen - ohne dafuer extra eine neue Rolle anlegen zu muessen.

**Einfache Faustregel:** Ein Benutzer darf immer alles, was **entweder seine Rolle ODER seine Direktrechte** erlauben. Rechte werden niemals durch eine andere Auswahl automatisch wieder weggenommen.

### Sammelrechte und automatische Mitnahme

Einige Berechtigungen sind **Sammelrechte** (z. B. _Vollzugriff auf Genehmigungen_ oder _Vollzugriff auf Finanzen_). Wenn ein Konto oder eine Rolle ein Sammelrecht besitzt, schliesst es alle zugehoerigen Einzelrechte automatisch ein. Auch manche Statistikrechte schliessen die allgemeine Statistikansicht direkt mit ein.

### Erklaerungen direkt im Formular: `(i)`-Hilfen

Neben den einzelnen Berechtigungen in den Dialogen finden Sie kleine **`(i)`-Schaltflaechen**. Per Klick oder Tastatur (`Enter`/`Leertaste`) oeffnet sich ein verstaendlicher Hilfetext, der genau erklaert, was die jeweilige Berechtigung freischaltet. Sie schliessen die Hilfe mit einem weiteren Klick, einem Klick daneben oder mit `Esc`.

## Benutzerverwaltung (`/users`)

Voraussetzung: Das Recht **Benutzerkonten verwalten** (`system.users.manage`).

### Uebersicht und Filter

In der Benutzerliste sehen Sie fuer jedes Konto:

- **Benutzer:** Profilbild, Benutzername, Kennzeichnungen (`Ich`, `Superadmin`) und optionale E-Mail-Adresse.
- **Rolle:** Die aktuell zugewiesene Funktionsrolle.
- **Direktrechte:** Anzahl der zusaetzlich direkt vergebenen Einzelrechte.
- **Status:** `Aktiv`, `Deaktiviert` sowie ggf. der Hinweis auf einen ausstehenden Passwortwechsel.
- **Aktionen:** Nur die Schaltflaechen, die Sie fuer dieses Konto tatsaechlich ausfuehren duerfen.

Ueber die Filterleiste oben koennen Sie nach **Benutzername oder E-Mail**, **Rolle** und **Status** (`Alle`, `Aktiv`, `Deaktiviert`) filtern. Mit **Zuruecksetzen** zeigen Sie wieder alle Konten an.

### Neuen Benutzer anlegen

1. Klicken Sie oben rechts auf **Neuer Benutzer**.
2. Fuellen Sie die Pflichtfelder im Dialog aus:
   - **Benutzername** (2 bis 80 Zeichen, eindeutig unabhaengig von Gross-/Kleinschreibung).
   - **E-Mail-Adresse** (optional, muss bei Eingabe gueltig und eindeutig sein).
   - **Rolle** (zur Auswahl stehen nur Rollen, deren Rechte Sie selbst vollstaendig besitzen).
   - **Initiales Passwort** (mindestens **12 Zeichen**; mit **Anzeigen** pruefbar).
3. Waehlen Sie nach Bedarf:
   - **Konto ist aktiv** (standardmaessig aktiviert).
   - **Passwortwechsel beim naechsten Login erzwingen** (empfohlen fuer neu vergebene Startpasswoerter).
   - **Superadmin-Status** (nur fuer bestehende Superadmins sichtbar).
4. Optional: Klappen Sie den Bereich **Zusaetzliche Direktrechte** auf und haken Sie einzelne Sonderrechte an.
5. Klicken Sie auf **Benutzer anlegen**.

### Benutzer bearbeiten, Passwort zuruecksetzen, Avatar und Loeschen

- **Bearbeiten:** Aendert Benutzername, E-Mail, Rolle, Aktiv-Status, Passwortwechsel-Hinweis und Direktrechte. Das Passwort bleibt dabei unveraendert.
- **Passwort:** Setzt ein neues Passwort (mindestens 12 Zeichen) fuer das Konto. Wenn Sie Ihr eigenes Passwort hier aendern, bleibt Ihre laufende Sitzung erhalten; alle anderen Sitzungen werden beendet.
- **Avatar:** Laedt ein neues Profilbild (PNG, JPG oder WebP, max. 2 MB, max. 2048 x 2048 Pixel, kein SVG) hoch oder entfernt es.
- **Loeschen:** Oeffnet einen Bestaetigungsdialog und entfernt das Konto dauerhaft inkl. zugehoerigem Avatar-Bild.

### Zusaetzliche Passwort-Bestaetigung (Step-Up) bei sensiblen Aenderungen

Fuer sicherheitskritische Eingriffe in der Benutzerverwaltung verlangt das System eine frische Passwort-Bestaetigung unter `/account/step-up` (standardmaessig **10 Minuten** gueltig):

- **Benutzer anlegen:** wenn das neue Konto den Status **Superadmin** oder die Rolle **Administrator** erhaelt.
- **Benutzer bearbeiten:** wenn sich Rolle, Superadmin-Status, Aktiv-Status oder Direktrechte aendern.
- **Benutzerpasswort zuruecksetzen** (`/users/{id}/password`).
- **Benutzerkonto loeschen** (`/users/{id}/delete`).

Ein Hinweisbanner oben auf `/users` zeigt an, wenn aktuell keine frische Bestaetigung vorliegt, und bietet den direkten Link **Identitaet bestaetigen**. Details zum Ablauf finden Sie in [03 - Kontosicherheit, Zwei-Faktor-Anmeldung (2FA) und Sitzungen](./03-kontosicherheit-mfa-und-sitzungen.md).

## Rollenverwaltung (`/roles`)

Voraussetzung: Das Recht **Rollen und Rechte verwalten** (`system.roles.manage`).

### Die vier geschuetzten Systemrollen

Nach der Ersteinrichtung stehen vier vorbefuellte Systemrollen bereit:

| Rolle               | Zweck                                                                                                     |
| ------------------- | --------------------------------------------------------------------------------------------------------- |
| **Administrator**   | Vollzugriff auf alle Verwaltungsfunktionen (ausser automatischer Einsicht in Superadmin-Audit-Eintraege). |
| **Finanzen**        | Zahlungspruefung, Kassen-Exporte, Gutscheine, Statistiken und Genehmigungsverwaltung.                     |
| **Sachbearbeitung** | Ausstellung und Druck von Genehmigungen, Gutscheinpflege sowie Einsicht in Zahlungen und Protokolle.      |
| **Pruefer vor Ort** | Reiner Lesezugriff auf Genehmigungen zur Kontrolle auf dem Vereinsgelaende.                               |

Systemrollen sind mit dem Hinweis **Systemrolle** gekennzeichnet und **koennen nicht geloescht werden**.

### Eigene Rolle anlegen oder bearbeiten

1. Klicken Sie auf **Neue Rolle** (oder bei einer vorhandenen Rolle auf **Bearbeiten**).
2. Vergeben Sie einen eindeutigen **Rollennamen** (1 bis 100 Zeichen) und optional eine kurze **Beschreibung** (bis 255 Zeichen).
3. Waehlen Sie aus den thematisch gruppierten Bereichen die gewuenschten Berechtigungen aus. Nutzen Sie bei Bedarf die **`(i)`-Hilfen** neben den Rechten.
4. Speichern Sie die Rolle mit **Rolle anlegen** bzw. **Aenderungen speichern**.

### Rollensymbol (Avatar) und Loeschen

- Ueber **Symbol** koennen Sie jeder bearbeitbaren Rolle ein eigenes Rasterbild (PNG, JPG oder WebP, max. 2 MB) zuweisen oder es entfernen.
- Ueber **Loeschen** lassen sich **nur benutzerdefinierte Rollen** entfernen, denen **aktuell kein Benutzerkonto** mehr zugewiesen ist. Ist eine Rolle noch in Benutzung, weisen Sie den betroffenen Konten zuerst eine andere Rolle zu.
- **Passwort-Bestaetigung (Step-Up):** Sowohl das **Bearbeiten bestehender Rollen** als auch das **Loeschen von Rollen** erfordert eine frische Passwort-Bestaetigung unter `/account/step-up` (standardmaessig **10 Minuten** gueltig). Ein Hinweisbanner oben auf `/roles` informiert darueber und verlinkt direkt auf **Identitaet bestaetigen**.

## Eingebaute Sicherheits- und Anti-Lockout-Regeln

Das System verhindert automatisch typische Fehler und unbeabsichtigte Selbst-Aussperrungen:

- **Kein Selbst-Ausschluss:** Sie koennen Ihr eigenes Konto weder loeschen noch deaktivieren und sich weder den Superadmin-Status noch das Recht zur Benutzerverwaltung (`system.users.manage`) selbst entziehen.
- **Letzter aktiver Superadmin geschuetzt:** Der letzte verbleibende aktive Superadmin kann weder deaktiviert noch herabgestuft oder geloescht werden.
- **Kein Rechte-Ausbau ueber das eigene Niveau hinaus:** Personen ohne Superadmin-Status koennen nur Rollen, Direktrechte und Konten verwalten bzw. vergeben, deren Berechtigungen sie **selbst vollstaendig besitzen**. Superadmin-Konten und die Systemrolle **Administrator** duerfen nur von einem Superadmin bearbeitet werden.
- **Superadmin-Audit-Eintraege standardmaessig verborgen:** Das Recht **Superadmin-Eintraege im Audit-Log sichtbar machen** (`system.audit.view_superadmin`) wird weder durch Sammelrechte noch durch den Vollzugriff-Platzhalter `*` automatisch vererbt. Nur ein Superadmin kann es explizit einem Konto zuweisen.
- **Systemrollen & belegte Rollen geschuetzt:** Systemrollen sind unloeschbar; selbst erstellte Rollen lassen sich erst loeschen, wenn keine Benutzerkonten mehr darauf verweisen.
- **Passwort-Mindestlaenge:** Jedes neue oder zurueckgesetzte Passwort muss mindestens **12 Zeichen** lang sein.
