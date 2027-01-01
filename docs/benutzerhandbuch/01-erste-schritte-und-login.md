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

Wenn eine verantwortliche Person fuer Ihr Konto einen Passwortwechsel vorgemerkt hat, werden Sie nach der Anmeldung automatisch zu **Mein Profil** (`/profile`) geleitet. Erst nach dem Setzen eines neuen Passworts (mindestens **12 Zeichen**) sind Dashboard und weitere Verwaltungsbereiche wieder erreichbar.

## Die neue Oberflaeche (Seitenleiste & Kopfbereich)

Der interne Verwaltungsbereich nutzt eine uebersichtliche Navigation mit **einklappbarer linker Seitenleiste** und kompaktem Kopfbereich.

### Desktop-Ansicht (Seitenleiste ein- und ausklappen)

- Links sehen Sie die Hauptnavigation mit den fuer Ihr Konto freigegebenen Bereichen (**Startseite**, **Benutzer**, **Rollen & Rechte**, **Mein Profil**).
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
- Kennzahlenkarten zu **Benutzerkonten** (gesamt und aktiv, nur mit Recht `system.users.manage`), **Rollen** (gesamt, nur mit Recht `system.roles.manage`) sowie der Anzahl Ihrer **wirksamen Berechtigungen**.
- Direkte Einstiegskarten zu den fuer Sie freigegebenen Bereichen (z. B. Benutzerverwaltung, Rollen & Rechte, Mein Profil).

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
