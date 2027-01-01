# 03 - Kontosicherheit, Zwei-Faktor-Anmeldung (2FA) und Sitzungen

Dieses Kapitel erklaert verstaendlich fuer alle Mitarbeitenden der Kleingartenanlage (Vorstand, Finanzen, Sachbearbeitung, Pruefer vor Ort und Verwaltung), wie Sie Ihr Benutzerkonto unter **Sicherheit & 2FA** (`/account/security`) optimal schuetzen.

## Warum Zwei-Faktor-Anmeldung (2FA)?

Ein Passwort allein kann durch Phishing, schwache Kennwoerter oder wiederverwendete Zugangsdaten in falsche Haende geraten. Mit der **Zwei-Faktor-Anmeldung (2FA)** schuetzen Sie Ihr Konto mit einem zweiten starken Faktor: entweder mit einem **Passkey** (Geraete-PIN, Fingerabdruck, Gesichtserkennung oder Sicherheitsschluessel) **oder** mit einer **Authenticator-App (TOTP)**, die alle 30 Sekunden einen einmaligen 6-stelligen Code erzeugt. Am besten hinterlegen Sie beides als gegenseitige Reserve.

### Fuer wen ist 2FA Pflicht und fuer wen freiwillig?

| Kontoart / Rolle                                       | 2FA-Status     | Hinweis                                                                                                                                                                                                                                            |
| ------------------------------------------------------ | -------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Superadmin**                                         | **Pflicht**    | Benoetigt immer mindestens **einen** aktiven starken Faktor (**Passkey oder Authenticator-App**). Ohne aktiven Faktor bleibt der Zugriff auf Verwaltungsbereiche gesperrt; der jeweils letzte aktive Faktor kann nicht entfernt werden.            |
| **Administrator** (`role_admin`)                       | **Pflicht**    | Benoetigt immer mindestens **einen** aktiven starken Faktor (**Passkey oder Authenticator-App**). Ohne aktiven Faktor erfolgt eine automatische Weiterleitung zu `/account/security`; der jeweils letzte aktive Faktor kann nicht entfernt werden. |
| **Finanzen, Sachbearbeitung, Pruefer vor Ort, Eigene** | **Freiwillig** | Empfohlener Zusatzschutz (Opt-in). Passkeys und/oder Authenticator-App koennen jederzeit unter `/account/security` aktiviert und mit Identitaetsbestaetigung (Step-Up) wieder entfernt bzw. deaktiviert werden.                                    |

### Wichtige Faktor-Regel fuer Superadmin und Administrator

Fuer Konten mit den Rollen **Superadmin** und **Administrator** muss jederzeit mindestens **ein aktiver starker Faktor** eingerichtet bleiben:

- **Authenticator-App deaktivieren:** Ist nur moeglich, wenn bereits **mindestens ein Passkey** in Ihrem Konto registriert ist (und eine frische Identitaetsbestaetigung vorliegt).
- **Letzten Passkey entfernen:** Ist nur moeglich, wenn entweder ein **weiterer Passkey** hinterlegt **oder** die **Authenticator-App** aktiv ist (und eine frische Identitaetsbestaetigung vorliegt).
- Ist ein Faktor der letzte verbleibende Pflichtfaktor, blendet die Oberflaeche die Loesch- bzw. Deaktivierungsschaltflaeche aus (in der Passkey-Tabelle steht dann der Hinweis `Letzter Pflichtfaktor`). So ist eine versehentliche Selbst-Aussperrung ausgeschlossen.

## Erstanmeldung ohne Aussperrung (Passwortwechsel vor 2FA)

Wenn fuer ein neues Konto gleichzeitig ein **Passwortwechsel** und eine **Pflicht-2FA** ausstehen, fuehrt Sie das System schrittweise und ohne Sackgasse durch die Einrichtung:

1. Melden Sie sich mit Ihrem Startpasswort unter `/login` an.
2. Das System leitet Sie zuerst zu **Mein Profil** (`/profile`) bzw. zum Bereich **Passwort aendern** (`/account/security/password`). Legen Sie dort Ihr neues Passwort (mindestens **12 Zeichen**) fest.
3. Erst **nach** dem erfolgreichen Passwortwechsel fordert Sie das System auf, unter **Sicherheit & 2FA** (`/account/security`) eine **Authenticator-App oder einen Passkey** einzurichten.
4. Waehrend dieser Ersteinrichtung bleiben Profilseite, Kontosicherheit, Passkey-Registrierung, Identitaetsbestaetigung (Step-Up), Sitzungsverlaengerung und Abmelden jederzeit erreichbar.

## Passkeys einrichten und verwalten (`/account/security`)

Im Abschnitt **Passkeys** unter **Sicherheit & 2FA** (`/account/security`) hinterlegen Sie vertrauenswuerdige Geraete oder Sicherheitsschluessel fuer die schnelle, phishing-sichere Anmeldung ohne Passwort und ohne zusaetzlichen Einmalcode.

### Neuen Passkey hinzufuegen

1. Falls fuer Ihr Konto bereits ein starker Faktor aktiv ist (also keine Pflicht-Ersteinrichtung laeuft), klicken Sie zunaechst auf **Identitaet bestaetigen, um Passkey hinzuzufuegen** und bestaetigen Sie Ihre Identitaet auf `/account/step-up` (per Passkey oder Passwort).
2. Geben Sie im Formular **Bezeichnung fuer neuen Passkey** einen eindeutigen Namen ein (z. B. `Arbeits-Laptop` oder `Smartphone`, maximal 100 Zeichen).
3. Klicken Sie auf **Passkey hinzufuegen** und folgen Sie der Aufforderung Ihres Browsers bzw. Betriebssystems (Geraete-PIN, Fingerabdruck, Gesichtserkennung oder Sicherheitsschluessel).
4. Nach der erfolgreichen Registrierung erscheint der Passkey sofort in der Tabelle **Registrierte Passkeys** (mit den Spalten **Bezeichnung**, **Erstellt am**, **Zuletzt verwendet** und **Aktion**).
5. Pro IP-Adresse und Konto gilt ein Schutzlimit von **10 Passkey-Registrierungsanfragen innerhalb von 5 Minuten**. Falls Ihr Browser oder eine unsichere Verbindung (ohne HTTPS bzw. ausserhalb von `localhost`) keine Passkeys unterstuetzt, blendet die Seite einen entsprechenden Hinweis ein.

### Registrierten Passkey entfernen

1. Klicken Sie in der Tabelle **Registrierte Passkeys** in der gewuenschten Zeile auf **Entfernen**.
2. Pruefen Sie die Bezeichnung im Bestaetigungsdialog **Passkey entfernen** und bestaetigen Sie mit **Passkey entfernen**.
3. Falls noch keine aktuelle Identitaetsbestaetigung (Step-Up) aktiv ist, leitet Sie das System vor dem Loeschen automatisch zu `/account/step-up` weiter.
4. Bei **Superadmin** und **Administrator** bleibt die Schaltflaeche **Entfernen** gesperrt (`Letzter Pflichtfaktor`), solange kein weiterer Passkey und keine aktive Authenticator-App vorhanden sind.

## Authenticator-App einrichten (`/account/security`)

Sie erreichen die Seite ueber **Sicherheit & 2FA** unten in der linken Seitenleiste oder direkt ueber die Karte **Sicherheit & 2FA** unter **Mein Profil** (`/profile`).

1. Klicken Sie im Bereich **Authenticator-App (TOTP)** auf **Einrichtung starten**.
2. Oeffnen Sie eine gaengige Authenticator-App auf Ihrem Smartphone oder Tablet (z. B. FreeOTP, Aegis, Bitwarden, KeePassXC oder eine andere TOTP-kompatible App).
3. **Variante A - QR-Code scannen:** Scannen Sie den angezeigten QR-Code mit der Kamera Ihrer Authenticator-App.
4. **Variante B - Schluessel manuell eingeben:** Falls Ihr Geraet keinen QR-Code scannen kann, tippen Sie den darunter angezeigten, in 4er-Gruppen formatierten Schluessel manuell in Ihre App ein.
5. Geben Sie den aktuellen **6-stelligen Code** aus der App in das Bestaetigungsfeld ein und klicken Sie auf **Aktivieren**.
6. Stimmt der Code nicht, pruefen Sie bitte, ob Datum und Uhrzeit Ihres Smartphones auf **automatisch** eingestellt sind, und geben Sie den naechsten angezeigten Code ein.

## Notfall-Codes (Recovery Codes) sicher aufbewahren

Direkt nach der Aktivierung zeigt Ihnen das System **8 einmalige Notfall-Codes** (Format z. B. `ABCD-EFGH-JKLM`). Diese Codes erscheinen **nur ein einziges Mal** im Klartext.

- **Sicher speichern:** Drucken Sie die Codes aus und bewahren Sie sie an einem sicheren, verschlossenen Ort auf, oder speichern Sie sie in einem verschluesselten Passwort-Manager - idealerweise getrennt von Ihrem Smartphone.
- **Einmalige Nutzung:** Jeder Notfall-Code funktioniert genau **einmal**. Nach der Verwendung wird er sofort entwertet.
- **Verbleibende Anzahl pruefen:** Auf `/account/security` sehen Sie jederzeit, wie viele unbenutzte Notfall-Codes noch vorhanden sind.
- **Neue Codes erzeugen:** Falls Sie Codes verbraucht haben oder einen Verlust vermuten, klicken Sie auf **Neue Notfall-Codes erzeugen**. Dazu muessen Sie zuvor Ihr Passwort bestaetigen (Step-Up). Alle bisherigen Codes werden dabei sofort ungueltig.

## Anmeldung mit Passkey, 2FA und Notfall-Code (`/login` und `/login/2fa`)

- **Direkte Anmeldung per Passkey (`/login`):** Klicken Sie auf **Mit Passkey anmelden** (optional nach Eingabe von Benutzername/E-Mail zur Eingrenzung). Nach der Geraete-Freigabe landen Sie ohne Umweg ueber `/login/2fa` direkt auf `/dashboard`.
- **Anmeldung mit Passwort und zweitem Faktor (`/login/2fa`):**
  1. Auf `/login` geben Sie Benutzername/E-Mail und Passwort ein.
  2. Auf `/login/2fa` bestaetigen Sie die Anmeldung entweder per Klick auf **Mit Passkey bestaetigen** (falls ein Passkey hinterlegt ist) oder mit dem aktuellen **6-stelligen Code** Ihrer Authenticator-App und **Anmeldung bestaetigen**.
  3. **Kein Zugriff auf die App?** Klappen Sie den Bereich **Notfall-Code verwenden** auf, geben Sie einen unbenutzten Notfall-Code ein und klicken Sie auf **Mit Notfall-Code anmelden**.
  4. Nach mehreren falschen Eingaben (**5 Versuche innerhalb von 5 Minuten** bei `/login/2fa` bzw. **10 Versuche innerhalb von 5 Minuten** bei `/login/passkey/*`) pausiert die Pruefung kurzzeitig als Schutz gegen Missbrauch.

## Zusaetzliche Identitaetsbestaetigung (Step-Up, `/account/step-up`)

Fuer besonders sensible Aktionen verlangt das System eine kurze, erneute Bestaetigung Ihrer Identitaet - auch wenn Sie bereits angemeldet sind. Diese Bestaetigung gilt fuer eine begrenzte Zeit (standardmaessig **10 Minuten**) innerhalb Ihrer laufenden Sitzung.

Sie koennen die Bestaetigung auf `/account/step-up` wahlweise durchfuehren per:

- **Passkey (empfohlen, sofern hinterlegt):** Klicken Sie auf **Mit Passkey bestaetigen** und geben Sie die Pruefung auf Ihrem Geraet frei.
- **Aktuelles Passwort:** Geben Sie Ihr aktuelles Passwort ein und klicken Sie auf **Mit Passwort bestaetigen** (bzw. ohne Passkey als einzige Methode).

Eine Step-Up-Bestaetigung wird verlangt bei:

- **Kontosicherheit (`/account/security`):** Hinzufuegen eines weiteren Passkeys (ausser waehrend der Pflicht-Ersteinrichtung ohne aktiven Faktor), Entfernen eines Passkeys, Deaktivieren der Authenticator-App (bei Pflichtrollen nur mit mindestens einem aktiven Passkey) sowie Erzeugen neuer Notfall-Codes.
- **Benutzerverwaltung (`/users`):** Anlegen von Administrator-/Superadmin-Konten, Aendern von Rolle, Superadmin-Status, Aktiv-Status oder Direktrechten bestehender Konten, Zuruecksetzen von Benutzerpasswoertern sowie Loeschen von Benutzerkonten.
- **Rollenverwaltung (`/roles`):** Aendern bestehender Rollen und Loeschen benutzerdefinierter Rollen.

Auf `/users` und `/roles` weist ein Informationsbanner oben auf der Seite darauf hin, wenn noch keine frische Identitaetsbestaetigung aktiv ist. Ueber **Identitaet bestaetigen** oder automatisch beim Ausloesen einer geschuetzten Aktion gelangen Sie zu `/account/step-up` und nach erfolgreicher Pruefung direkt zurueck zur Ausgangsseite. Auch hier greift ein Schutz gegen zu viele Fehlversuche (**5 Versuche innerhalb von 5 Minuten**).

## Automatische Abmeldung bei Inaktivitaet & mehrere Tabs

Zum Schutz offener Arbeitsplaetze (z. B. im Vereinsbuero oder auf gemeinsam genutzten Geraeten) meldet Sie das System nach laengerer Inaktivitaet automatisch ab (standardmaessig **30 Minuten**).

- **Vorwarnung:** Kurz vor Ablauf (standardmaessig **2 Minuten** vorher) oeffnet sich automatisch ein Dialog (**Ihre Sitzung laeuft bald ab**) mit sekundengenauem Countdown.
- **Sitzung verlaengern:** Ein Klick auf **Sitzung verlaengern** setzt den Timer auf dem Server sofort zurueck, schliesst den Dialog und informiert alle anderen offenen Browser-Tabs der Anwendung automatisch.
- **Jetzt abmelden / Ablauf:** Klicken Sie auf **Jetzt abmelden** oder laeuft die Zeit ab, werden Sie zur Anmeldeseite weitergeleitet (`/login?reason=timeout` zeigt einen passenden Hinweis). Ein Klick auf **Abmelden** meldet zugleich alle anderen offenen Browser-Tabs derselben Browser-Sitzung automatisch ab.
- **Passwortwechsel in Sicherheit & 2FA:** Auch unter `/account/security` koennen Sie Ihr Passwort direkt aendern. Ihre aktuelle Sitzung bleibt dabei bestehen, alle anderen aktiven Sitzungen werden sofort abgemeldet.
