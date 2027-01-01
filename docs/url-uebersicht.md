# URL-Uebersicht: KGA Einfahrgenehmigung

Diese Tabelle dokumentiert alle aktiven Routen der Symfony-7.4-Anwendung (abgeglichen mit `php bin/console debug:router`) sowie verbindliche Ziel- und Legacy-Kompatibilitaets-URLs.

## Aktive Anwendungsrouten (Stand Phase 1A)

Alle aktiven Routen setzen `X-Frame-Options: DENY` und `frame-ancestors 'none'`. Die mit `no-store` markierten Routen senden zusaetzlich `Cache-Control: no-store, private` und `Pragma: no-cache`.

| Routenname             | Methode(n)  | Pfad                    | Zugriff / Berechtigung                                | Cache      | Zweck                                                                                   |
| ---------------------- | ----------- | ----------------------- | ----------------------------------------------------- | ---------- | --------------------------------------------------------------------------------------- |
| `app_home`             | `GET`       | `/`                     | `ROLE_USER` (Firewall; unauthentifiziert -> `/login`) | Standard   | Leitet angemeldete Benutzer zu `/dashboard` weiter                                      |
| `app_login`            | `GET\|POST` | `/login`                | `PUBLIC_ACCESS`                                       | `no-store` | Anmeldeseite (Benutzername/E-Mail + Passwort, CSRF `authenticate`, Throttling 5/15 min) |
| `app_logout`           | `POST`      | `/logout`               | `ROLE_USER` (CSRF `logout`)                           | `no-store` | Beendet und invalidiert die aktuelle Sitzung, leitet zu `/login` um                     |
| `app_dashboard`        | `GET`       | `/dashboard`            | `ROLE_USER`                                           | `no-store` | Interne Startseite mit Kennzahlen und berechtigungsabhaengigen Schnellzugriffen         |
| `app_profile`          | `GET`       | `/profile`              | `ROLE_USER`                                           | `no-store` | Eigenes Profil (Benutzername, Passwortwechsel, Profilbild, wirksame Rechte)             |
| `app_profile_username` | `POST`      | `/profile/username`     | `ROLE_USER` (CSRF `profile_username`)                 | `no-store` | Eigenen Benutzernamen aendern                                                           |
| `app_profile_password` | `POST`      | `/profile/password`     | `ROLE_USER` (CSRF `profile_password`)                 | `no-store` | Eigenes Passwort aendern (haelt aktuelle Sitzung, beendet alle anderen)                 |
| `app_profile_avatar`   | `POST`      | `/profile/avatar`       | `ROLE_USER` (CSRF `profile_avatar`)                   | `no-store` | Eigenes Raster-Profilbild hochladen oder entfernen (`var/uploads/avatars/user/`)        |
| `app_users_index`      | `GET`       | `/users`                | `system.users.manage`                                 | `no-store` | Benutzerliste mit Suche, Rollen- und Statusfilter                                       |
| `app_users_save`       | `POST`      | `/users/save`           | `system.users.manage` (CSRF `user_save`)              | `no-store` | Benutzerkonto anlegen oder aktualisieren (inkl. Direktrechte)                           |
| `app_users_password`   | `POST`      | `/users/{id}/password`  | `system.users.manage` (CSRF `user_password_{id}`)     | `no-store` | Passwort eines Benutzerkontos zuruecksetzen                                             |
| `app_users_avatar`     | `POST`      | `/users/{id}/avatar`    | `system.users.manage` (CSRF `user_avatar_{id}`)       | `no-store` | Avatar eines Benutzerkontos hochladen oder entfernen                                    |
| `app_users_delete`     | `POST`      | `/users/{id}/delete`    | `system.users.manage` (CSRF `user_delete_{id}`)       | `no-store` | Benutzerkonto inkl. Avatar loeschen (Anti-Lockout-gesichert)                            |
| `app_roles_index`      | `GET`       | `/roles`                | `system.roles.manage`                                 | `no-store` | Rollenuebersicht mit Benutzerzaehler und Rechtestatus                                   |
| `app_roles_save`       | `POST`      | `/roles/save`           | `system.roles.manage` (CSRF `role_save`)              | `no-store` | Rolle anlegen oder aktualisieren (inkl. Berechtigungsauswahl)                           |
| `app_roles_avatar`     | `POST`      | `/roles/{id}/avatar`    | `system.roles.manage` (CSRF `role_avatar_{id}`)       | `no-store` | Rollensymbol hochladen oder entfernen (`var/uploads/avatars/role/`)                     |
| `app_roles_delete`     | `POST`      | `/roles/{id}/delete`    | `system.roles.manage` (CSRF `role_delete_{id}`)       | `no-store` | Unbelegte benutzerdefinierte Rolle loeschen (Systemrollen geschuetzt)                   |
| `app_avatar_show`      | `GET`       | `/avatars/{scope}/{id}` | `ROLE_USER` (`scope`: `user\|role`)                   | `no-store` | Liefert GD-neu-kodierte Avatare/Rollensymbole (`nosniff`, `inline`)                     |
| `app_health`           | `GET`       | `/health`               | `PUBLIC_ACCESS`                                       | `no-store` | Schlanker JSON-Gesundheitscheck (`200 OK`)                                              |

_Hinweis zu Symfony-Entwicklungsrouten (`dev`):_ In `dev` registriert `debug:router` zusaetzlich die internen Framework-Routen `_preview_error` (`/_error/{code}.{_format}`), `_wdt_stylesheet` (`/_wdt/styles`), `_wdt` (`/_wdt/{token}`) sowie `_profiler*` (`/_profiler/...`). Diese sind in Produktion nicht aktiv.

## Verbindliche Ziel- & Legacy-Kompatibilitaets-Routen (Phasen 1B-7)

| Pfad                         | Geplante Phase | Kompatibilitaet / Hinweis                                                                                                                     |
| ---------------------------- | -------------- | --------------------------------------------------------------------------------------------------------------------------------------------- |
| `/`, `/embed`                | Phase 3        | Oeffentliches Antragsformular (ersetzt die vorlaeufige Redirect-Route `app_home`); `/embed` nutzt konfigurierbare `frame-ancestors`-Allowlist |
| `/verify`                    | Phase 3        | E-Mail-Verifizierung (`?token=...`)                                                                                                           |
| `/checkout`, `/success`      | Phase 3 / 5    | Gebuehren-Zusammenfassung, Gutschein-Einloesung, Zahlungsabschluss (Ueberweisung, PayPal REST v2, optional Mollie)                            |
| `/check`                     | Phase 3        | **100 % QR-kompatibel:** `GET /check?code={PERMIT_CODE}` (und optional entfernbare Legacy-Vorstands-HMAC-Links hinter Config-Flag)            |
| `/history`, `/history/*`     | Phase 6        | Paechter-Zugang per passwortlosem Magic-Link oder optionalem separatem Paechter-Konto (strikt isoliert von Mitarbeiter-`users`)               |
| `/admin`, `/admin/*`         | Phase 1B-6     | Weitere Verwaltungsmodule (MFA, Step-Up, Einstellungen, Bank-Import, Audit-Log, Backups, Updates)                                             |
| `/impressum`, `/datenschutz` | Phase 6        | Gesetzliche Pflichtseiten                                                                                                                     |
