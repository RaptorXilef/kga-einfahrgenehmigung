# 03 - Kontosicherheit, Zwei-Faktor-Anmeldung (2FA) und Sitzungen

Dieses Kapitel erklaert verstaendlich fuer alle Mitarbeitenden der Kleingartenanlage (Vorstand, Finanzen, Sachbearbeitung, Pruefer vor Ort und Verwaltung), wie Sie Ihr Benutzerkonto unter **Sicherheit & 2FA** (`/account/security`) optimal schuetzen.

## Warum Zwei-Faktor-Anmeldung (2FA)?

Ein Passwort allein kann durch Phishing, schwache Kennwoerter oder wiederverwendete Zugangsdaten in falsche Haende geraten. Mit der **Zwei-Faktor-Anmeldung (2FA)** braucht jede Anmeldung zusaetzlich zu Ihrem Passwort einen **6-stelligen Einmalcode** aus einer Authenticator-App auf Ihrem Smartphone oder Computer. Dieser Code wechselt alle 30 Sekunden und ist nur einmal gueltig.

### Fuer wen ist 2FA Pflicht und fuer wen freiwillig?

| Kontoart / Rolle                                       | 2FA-Status     | Hinweis                                                                                                                                 |
| ------------------------------------------------------ | -------------- | --------------------------------------------------------------------------------------------------------------------------------------- |
| **Superadmin**                                         | **Pflicht**    | Ohne aktive Authenticator-App ist der Zugriff auf Verwaltungsbereiche gesperrt; die App kann nicht deaktiviert werden.                  |
| **Administrator** (`role_admin`)                       | **Pflicht**    | Ohne aktive Authenticator-App erfolgt eine automatische Weiterleitung zu `/account/security`; die App kann nicht deaktiviert werden.    |
| **Finanzen, Sachbearbeitung, Pruefer vor Ort, Eigene** | **Freiwillig** | Empfohlener Zusatzschutz (Opt-in). Kann jederzeit unter `/account/security` aktiviert und mit Passwort-Bestaetigung deaktiviert werden. |

## Erstanmeldung ohne Aussperrung (Passwortwechsel vor 2FA)

Wenn fuer ein neues Konto gleichzeitig ein **Passwortwechsel** und eine **Pflicht-2FA** ausstehen, fuehrt Sie das System schrittweise und ohne Sackgasse durch die Einrichtung:

1. Melden Sie sich mit Ihrem Startpasswort unter `/login` an.
2. Das System leitet Sie zuerst zu **Mein Profil** (`/profile`) bzw. zum Bereich **Passwort aendern** (`/account/security/password`). Legen Sie dort Ihr neues Passwort (mindestens **12 Zeichen**) fest.
3. Erst **nach** dem erfolgreichen Passwortwechsel fordert Sie das System auf, unter **Sicherheit & 2FA** (`/account/security`) Ihre Authenticator-App einzurichten.
4. Waehrend dieser Ersteinrichtung bleiben Profilseite, Kontosicherheit, Passwort-Bestaetigung, Sitzungsverlaengerung und Abmelden jederzeit erreichbar.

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

## Anmeldung mit 2FA und Notfall-Code (`/login/2fa`)

Sobald 2FA aktiv ist, erfolgt die Anmeldung in zwei Schritten:

1. Auf `/login` geben Sie Benutzername/E-Mail und Passwort ein.
2. Auf `/login/2fa` geben Sie den aktuellen **6-stelligen Code** Ihrer Authenticator-App ein und klicken auf **Anmeldung bestaetigen**.
3. **Kein Zugriff auf die App?** Klappen Sie den Bereich **Notfall-Code verwenden** auf, geben Sie einen unbenutzten Notfall-Code ein und klicken Sie auf **Mit Notfall-Code anmelden**.
4. Nach mehreren falschen Eingaben (**5 Versuche innerhalb von 5 Minuten**) pausiert die Pruefung kurzzeitig als Schutz gegen Missbrauch.

## Zusaetzliche Passwort-Bestaetigung (Step-Up, `/account/step-up`)

Fuer besonders sensible Aktionen verlangt das System eine kurze, erneute Bestaetigung Ihres aktuellen Passworts - auch wenn Sie bereits angemeldet sind. Diese Bestaetigung gilt fuer eine begrenzte Zeit (standardmaessig **10 Minuten**) innerhalb Ihrer laufenden Sitzung.

Eine Step-Up-Bestaetigung wird verlangt bei:

- **Kontosicherheit (`/account/security`):** Deaktivieren einer freiwilligen Authenticator-App sowie Erzeugen neuer Notfall-Codes.
- **Benutzerverwaltung (`/users`):** Anlegen von Administrator-/Superadmin-Konten, Aendern von Rolle, Superadmin-Status, Aktiv-Status oder Direktrechten bestehender Konten, Zuruecksetzen von Benutzerpasswoertern sowie Loeschen von Benutzerkonten.
- **Rollenverwaltung (`/roles`):** Aendern bestehender Rollen und Loeschen benutzerdefinierter Rollen.

Auf `/users` und `/roles` weist ein Informationsbanner oben auf der Seite darauf hin, wenn noch keine frische Passwort-Bestaetigung aktiv ist. Ueber **Identitaet bestaetigen** oder automatisch beim Ausloesen einer geschuetzten Aktion gelangen Sie zu `/account/step-up` und nach erfolgreicher Pruefung direkt zurueck zur Ausgangsseite. Auch hier greift ein Schutz gegen zu viele Fehlversuche (**5 Versuche innerhalb von 5 Minuten**).

## Automatische Abmeldung bei Inaktivitaet & mehrere Tabs

Zum Schutz offener Arbeitsplaetze (z. B. im Vereinsbuero oder auf gemeinsam genutzten Geraeten) meldet Sie das System nach laengerer Inaktivitaet automatisch ab (standardmaessig **30 Minuten**).

- **Vorwarnung:** Kurz vor Ablauf (standardmaessig **2 Minuten** vorher) oeffnet sich automatisch ein Dialog (**Ihre Sitzung laeuft bald ab**) mit sekundengenauem Countdown.
- **Sitzung verlaengern:** Ein Klick auf **Sitzung verlaengern** setzt den Timer auf dem Server sofort zurueck, schliesst den Dialog und informiert alle anderen offenen Browser-Tabs der Anwendung automatisch.
- **Jetzt abmelden / Ablauf:** Klicken Sie auf **Jetzt abmelden** oder laeuft die Zeit ab, werden Sie zur Anmeldeseite weitergeleitet (`/login?reason=timeout` zeigt einen passenden Hinweis). Ein Klick auf **Abmelden** meldet zugleich alle anderen offenen Browser-Tabs derselben Browser-Sitzung automatisch ab.
- **Passwortwechsel in Sicherheit & 2FA:** Auch unter `/account/security` koennen Sie Ihr Passwort direkt aendern. Ihre aktuelle Sitzung bleibt dabei bestehen, alle anderen aktiven Sitzungen werden sofort abgemeldet.
