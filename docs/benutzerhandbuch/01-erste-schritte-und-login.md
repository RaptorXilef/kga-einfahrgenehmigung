# 01 - Erste Schritte und Anmeldung

Dieses Kapitel beschreibt die Anmeldung im internen Verwaltungsbereich der **KGA Einfahrgenehmigung**, die Orientierung in der neuen Oberflaeche sowie die Pflege des eigenen Benutzerprofils.

## Anmeldung (Login)

1. Oeffnen Sie die Anmeldeseite unter `/login` (oder die Startseite `/`, die nicht angemeldete Personen automatisch zu `/login` weiterleitet).
2. Geben Sie Ihren **Benutzernamen** oder Ihre **hinterlegte E-Mail-Adresse** in das Feld `Benutzername oder E-Mail` ein. Gross- und Kleinschreibung spielen dabei keine Rolle.
3. Geben Sie Ihr **Passwort** ein. Mit der Schaltflaeche **Anzeigen** / **Verbergen** rechts im Eingabefeld koennen Sie die Eingabe kurzzeitig sichtbar machen.
4. Klicken Sie auf **Anmelden**.

### Uebernahme bestehender Passwoerter

Bestehende Passwoerter aus dem Vorgaengersystem bleiben weiterhin gueltig. Sie muessen Ihr Passwort bei der ersten Anmeldung nicht zuruecksetzen. Nach einer erfolgreichen Anmeldung wird Ihr Passwort im Hintergrund automatisch und fuer Sie unsichtbar auf das aktuelle, noch staerkere Speicherverfahren aktualisiert.

### Schutz bei fehlgeschlagenen Versuchen & deaktivierten Konten

- Nach **5 fehlgeschlagenen Anmeldeversuchen** innerhalb von **15 Minuten** wird die Anmeldung voruebergehend gesperrt. Bitte warten Sie einige Minuten und versuchen Sie es erneut.
- Ist Ihr Benutzerkonto deaktiviert, erhalten Sie eine entsprechende Meldung und koennen sich erst wieder anmelden, sobald eine berechtigte Person Ihr Konto reaktiviert.
- Ist das Sicherheits-Token (CSRF) des Formulars abgelaufen (z. B. nach langem Offenlassen der Seite), laden Sie die Seite neu und melden sich erneut an.
- Nach einer Anmeldung koennen Sie sich jederzeit ueber **Abmelden** oben rechts sicher ausloggen. Der Abmeldevorgang beendet die aktuelle Sitzung vollstaendig.

### Erzwungener Passwortwechsel

Wenn eine verantwortliche Person fuer Ihr Konto einen Passwortwechsel vorgemerkt hat, werden Sie nach der Anmeldung automatisch zu **Mein Profil** (`/profile`) geleitet. Erst nach dem Setzen eines neuen Passworts (mindestens **12 Zeichen**) sind Dashboard und weitere Verwaltungsbereiche wieder erreichbar. Ist fuer Ihre Rolle zusaetzlich die Zwei-Faktor-Anmeldung verpflichtend, werden Sie **nach** dem Passwortwechsel ohne Aussperrung direkt zu **Sicherheit & 2FA** (`/account/security`) weitergefuehrt.

### Anmeldung mit Passkey (ohne Passwort und ohne zusaetzlichen Einmalcode)

Ist fuer Ihr Benutzerkonto bereits mindestens ein Passkey unter **Sicherheit & 2FA** (`/account/security`) hinterlegt, koennen Sie sich direkt und phishing-sicher ohne Passwort anmelden:

1. Oeffnen Sie `/login`.
2. Optional koennen Sie zuvor Ihren Benutzernamen oder Ihre E-Mail-Adresse in das Feld `Benutzername oder E-Mail` eintragen. Dies grenzt die Auswahl auf die zu Ihrem Konto gehoerenden Passkeys ein (aus Datenschutzgruenden verraet die Seite dabei nicht, ob ein Konto existiert oder Passkeys besitzt).
3. Klicken Sie auf **Mit Passkey anmelden** und bestaetigen Sie den Vorgang auf Ihrem Geraet (z. B. per Geraete-PIN, Fingerabdruck, Gesichtserkennung oder Sicherheitsschluessel).
4. Nach erfolgreicher Pruefung landen Sie direkt auf dem **Dashboard** (`/dashboard`) - **ohne** zusaetzliche Abfrage eines 6-stelligen Einmalcodes auf `/login/2fa`. Ist fuer Ihr Konto noch ein Passwortwechsel vorgemerkt, werden Sie stattdessen zu **Mein Profil** (`/profile`) geleitet.
5. Nach **10 Anmeldeversuchen innerhalb von 5 Minuten** wird die Passkey-Anmeldung voruebergehend gesperrt. Deaktivierte Konten bleiben auch bei der Anmeldung per Passkey gesperrt.

### Zwei-Schritt-Anmeldung (2FA) unter `/login/2fa`

Ist fuer Ihr Konto eine Authenticator-App oder ein Passkey aktiviert und Sie melden sich mit Benutzername/E-Mail und Passwort an, folgt ein zweiter Schritt auf `/login/2fa`:

1. **Mit Passkey bestaetigen (falls hinterlegt):** Klicken Sie auf **Mit Passkey bestaetigen** und geben Sie die Pruefung per Geraete-PIN, Biometrie oder Sicherheitsschluessel frei.
2. **Mit Authenticator-App (falls aktiviert):** Geben Sie den aktuellen **6-stelligen Code** aus Ihrer Authenticator-App in das Feld `6-stelliger Bestaetigungscode` ein und klicken Sie auf **Anmeldung bestaetigen**.
3. **Notfall-Code (bei aktiver Authenticator-App):** Falls Sie gerade keinen Zugriff auf Ihr Smartphone oder Ihre App haben, klappen Sie **Notfall-Code verwenden** auf, geben einen Ihrer einmaligen Notfall-Codes (z. B. `ABCD-EFGH-JKLM`) ein und klicken auf **Mit Notfall-Code anmelden**.
4. Nach der Verwendung eines Notfall-Codes erhalten Sie einen Hinweis, wie viele unbenutzte Codes noch verbleiben. Erzeugen Sie rechtzeitig neue Codes unter **Sicherheit & 2FA** (`/account/security`).
5. Nach **5 fehlgeschlagenen Versuchen innerhalb von 5 Minuten** wird die Pruefung voruebergehend gesperrt. Ueber **Abbrechen und abmelden** koennen Sie den Vorgang jederzeit sauber beenden.

Eine ausfuehrliche Anleitung zu Passkeys, zur Einrichtung der Authenticator-App, zu Pflicht- vs. freiwilliger 2FA, Notfall-Codes und zur Identitaetsbestaetigung (Step-Up) finden Sie im Kapitel [03 - Kontosicherheit, Zwei-Faktor-Anmeldung (2FA) und Sitzungen](./03-kontosicherheit-mfa-und-sitzungen.md).

### Automatische Abmeldung bei Inaktivitaet (Multi-Tab)

- Bleiben Sie laengere Zeit inaktiv (standardmaessig **30 Minuten**), oeffnet sich rechtzeitig vorher (standardmaessig **2 Minuten** vor Ablauf) ein Warndialog mit Countdown.
- Ueber **Sitzung verlaengern** bleibt Ihre Sitzung aktiv und alle weiteren offenen Browser-Tabs werden automatisch synchronisiert.
- Ueber **Jetzt abmelden** oder nach Ablauf der Zeit erfolgt eine automatische Abmeldung aller offenen Tabs derselben Sitzung. Bei Zeitablauf zeigt die Anmeldeseite unter `/login?reason=timeout` einen entsprechenden Hinweis an.

## Die neue Oberflaeche (Seitenleiste & Kopfbereich)

Der interne Verwaltungsbereich nutzt eine uebersichtliche Navigation mit **einklappbarer linker Seitenleiste** und kompaktem Kopfbereich.

### Desktop-Ansicht (Seitenleiste ein- und ausklappen)

- Links sehen Sie die Hauptnavigation mit den fuer Ihr Konto freigegebenen Bereichen (**Startseite**, **Benutzer**, **Rollen & Rechte**, **Sicherheit & 2FA**, **Mein Profil**).
- Bereiche, fuer die Sie keine Berechtigung besitzen, werden automatisch ausgeblendet. So erscheinen keine Schaltflaechen oder Links, die zu einer Zugriffsverweigerung fuehren.
- Ueber die Schaltflaeche zum **Ein- oder Ausklappen der Seitenleiste** oben links im Kopfbereich koennen Sie die Seitenleiste auf eine schmale Symbolleiste reduzieren, um mehr Platz fuer Tabellen zu schaffen. Ihre Auswahl wird im Browser gespeichert und bleibt bei spaeteren Seitenaufrufen erhalten.

### Mobilgeraete & Tablets (Menue-Schublade)

- Auf schmalen Bildschirmen (ab `360px` Breite) ist die Seitenleiste zunaechst eingeklappt.
- Ueber die Menue-Schaltflaeche oben links oeffnet sich die Navigation als seitliche Schublade mit abgedunkeltem Hintergrund.
- Sie schliessen die Schublade ueber die Schaltflaeche `X`, per Tipp auf den Hintergrund, mit der Taste `Esc` oder automatisch beim Aufruf eines Navigationslinks.

### Farbschema wechseln (Hell / Dunkel / Auto)

Oben rechts im Kopfbereich finden Sie den Umschalter fuer das Farbschema:

- **Hell:** Helle Darstellung mit hohem Kontrast fuer Tageslicht.
- **Dunkel:** Dunkle Darstellung zur Schonung der Augen in abgedunkelter Umgebung.
- **Auto:** Uebernimmt automatisch die Hell-/Dunkel-Einstellung Ihres Betriebssystems oder Browsers.

Die gewaehlte Einstellung wird sofort uebernommen und fuer kuenftige Besuche im Browser gespeichert.

## Startseite (`/dashboard`)

Nach der Anmeldung landen Sie auf der **Startseite** (`/dashboard`). Je nach Berechtigungen Ihrer Rolle erhalten Sie dort:

- Eine kompakte Begruessung mit Ihrem Benutzernamen und Ihrer aktuellen Rollenbezeichnung.
- Fuer Konten mit `permits.view`: die prominente **Schnellsuche: Kennzeichen <-> Parzelle** (per geschuetztem `POST` ohne Suchbegriffe in der Browser-URL) sowie drei tagesaktuelle Genehmigungs-Kennzahlenkarten (**Heute gueltig**, **Offene Zahlungen**, **Gesperrt**). Mit `finance.view` fuehrt der Link auf der Karte **Offene Zahlungen** direkt zu **Zur Finanzverwaltung** (`/finance?status=unpaid`); ohne `finance.view` oeffnet **Offene anzeigen** die gefilterte Liste unter `/permits`. Mit `permits.create` erscheint zusaetzlich die direkte Schaltflaeche **Neue Genehmigung**.
- Kennzahlenkarten zu **Benutzerkonten** (gesamt und aktiv, nur mit Recht `system.users.manage`), **Rollen** (gesamt, nur mit Recht `system.roles.manage`) sowie der Anzahl Ihrer **wirksamen Berechtigungen**.
- Direkte Einstiegskarten zu den fuer Sie freigegebenen Bereichen (z. B. Genehmigungsverwaltung, Benutzerverwaltung, Rollen & Rechte, Mein Profil). Details zur Genehmigungsverwaltung finden Sie im Kapitel [06 - Genehmigungsverwaltung und Schnellsuche](./06-genehmigungsverwaltung-und-schnellsuche.md).

## Mein Profil (`/profile`)

Ueber den Eintrag **Mein Profil** unten in der Seitenleiste oder per Klick auf Ihren Namen oben rechts erreichen Sie Ihre persoenliche Profilseite.

### Benutzername aendern

1. Tragen Sie im Bereich **Kontodaten** den gewuenschten neuen Benutzernamen ein (2 bis 80 Zeichen; erlaubt sind Buchstaben, Zahlen sowie `.`, `_`, `@` und `-`).
2. Klicken Sie auf **Benutzername speichern**.
3. Bereits vergebene Benutzernamen (unabhaengig von Gross-/Kleinschreibung) werden abgelehnt.

Ihre **E-Mail-Adresse** und Ihre **zugewiesene Rolle** werden in Ihrem Profil zur Kontrolle angezeigt. Aenderungen daran nimmt die Benutzerverwaltung vor.

### Passwort aendern

1. Geben Sie im Bereich **Passwort aendern** Ihr **aktuelles Passwort** ein.
2. Vergeben Sie ein **neues Passwort** mit mindestens **12 Zeichen** und wiederholen Sie es im Bestaetigungsfeld.
3. Klicken Sie auf **Passwort aendern**.

**Wichtiger Sicherheitshinweis:** Ihre aktuelle Sitzung bleibt dabei angemeldet, waehrend **alle anderen aktiven Sitzungen** auf anderen Geraeten oder Browser-Tabs automatisch abgemeldet werden.

### Profilbild (Avatar) hochladen oder entfernen

1. Waehlen Sie im Bereich **Profilbild** eine Rasterbilddatei im Format **PNG**, **JPG** oder **WebP** aus.
2. Beachten Sie die Grenzen:
   - Maximale Dateigroesse: **2 MB**
   - Maximale Aufloesung: **2048 x 2048 Pixel**
   - **SVG-Dateien** sind aus Sicherheitsgruenden nicht erlaubt.
3. Klicken Sie auf **Hochladen**. Das Bild wird automatisch quadratisch zugeschnitten, auf `256 x 256` Pixel skaliert, sauber neu kodiert und unter einem zufaelligen Dateinamen ausserhalb des oeffentlichen Web-Verzeichnisses gespeichert.
4. Ueber **Entfernen** koennen Sie ein vorhandenes Profilbild jederzeit loeschen. Danach wird wieder das Standardsymbol angezeigt.

### Aktive Berechtigungen einsehen

Am Ende der Profilseite sehen Sie eine schreibgeschuetzte, nach Bereichen gruppierte Uebersicht aller Berechtigungen, die fuer Ihr Konto aktuell wirksam sind (Summe aus Rollenrechten und eventuellen Direktrechten).

### Schutz vor ungespeicherten Aenderungen

Wenn Sie in den Formularen unter **Mein Profil** Werte veraendert haben und die Seite verlassen oder neu laden, ohne zu speichern, warnt Sie der Browser vor dem Verlust ungespeicherter Eingaben.

### Weiter zu Kontosicherheit & 2FA

Ueber die Karte **Sicherheit & 2FA** auf Ihrer Profilseite oder den gleichnamigen Eintrag in der Seitenleiste gelangen Sie zu `/account/security`. Dort verwalten Sie Passkeys, richten Ihre Authenticator-App ein, verwalten Notfall-Codes und pruefen den Status der Zwei-Faktor-Anmeldung. Details siehe [03 - Kontosicherheit, Zwei-Faktor-Anmeldung (2FA) und Sitzungen](./03-kontosicherheit-mfa-und-sitzungen.md).
