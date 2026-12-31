# URL-Uebersicht: KGA Einfahrgenehmigung

Diese Tabelle dokumentiert alle aktiven Routen der Symfony-7.4-Anwendung sowie verbindliche Legacy-Kompatibilitaets-URLs.

## Aktive Routen (Phase 0B Bootstrap)

| Pfad      | Methode(n) | Zugriff     | Rahmen / Framing                                  | Zweck                                                                 |
| --------- | ---------- | ----------- | ------------------------------------------------- | --------------------------------------------------------------------- |
| `/login`  | `GET`      | Oeffentlich | `X-Frame-Options: DENY`, `frame-ancestors 'none'` | Starter-Anmeldeseite fuer Auth, E2E, Axe WCAG und Mobile-360px-Guards |
| `/health` | `GET`      | Oeffentlich | `X-Frame-Options: DENY`, `frame-ancestors 'none'` | Schlanker JSON-Gesundheitscheck (`200 OK`, `Cache-Control: no-store`) |

## Verbindliche Ziel- & Legacy-Kompatibilitaets-Routen (Phasen 1-7)

| Pfad                         | Geplante Phase | Kompatibilitaet / Hinweis                                                                                                          |
| ---------------------------- | -------------- | ---------------------------------------------------------------------------------------------------------------------------------- |
| `/`, `/embed`                | Phase 3        | Oeffentliches Antragsformular; `/embed` nutzt konfigurierbare `frame-ancestors`-Allowlist                                          |
| `/verify`                    | Phase 3        | E-Mail-Verifizierung (`?token=...`)                                                                                                |
| `/checkout`, `/success`      | Phase 3 / 5    | Gebuehren-Zusammenfassung, Gutschein-Einloesung, Zahlungsabschluss                                                                 |
| `/check`                     | Phase 3        | **100 % QR-kompatibel:** `GET /check?code={PERMIT_CODE}` (und optional entfernbare Legacy-Vorstands-HMAC-Links hinter Config-Flag) |
| `/history`, `/history/*`     | Phase 6        | Magic-Link-Verlauf fuer Paechter (einschliesslich Stornierung und Druck)                                                           |
| `/admin`, `/admin/*`         | Phase 1-6      | Verwaltungsbereich (strikt `frame-ancestors 'none'`, Pflicht-MFA fuer Admin/Superadmin, Step-Up fuer Wartung)                      |
| `/impressum`, `/datenschutz` | Phase 6        | Gesetzliche Pflichtseiten                                                                                                          |
