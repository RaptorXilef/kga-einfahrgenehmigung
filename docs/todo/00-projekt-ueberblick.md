# 00 - Projekt-Ueberblick: KGA Einfahrgenehmigung (v1.0.0)

## Zielbild & Scope

Die **KGA Einfahrgenehmigung v1.0.0** loest die bestehende Legacy-Anwendung (v0.83.4) als sauber strukturierter Clean-Room-Neubau auf Basis von **Symfony 7.4 LTS**, **PHP 8.3+**, **Twig**, **striktem TypeScript**, **nativem CSS (Variante A)** und **Vite 8** ab.

### Bestaetigte Architektur-Entscheidungen

1. **Single-Association-Architektur (Single-Tenant):**
   - Kein Multi-Tenancy, kein `tenant_id`, kein Multi-Domain-Tenant-Routing.
   - Jeder Verein betreibt seine eigene dedizierte Instanz auf eigener Domain (Shared Webhosting / VServer).
2. **Einbettbares oeffentliches Formular (`/embed`):**
   - Dedizierte `/embed`-Route mit konfigurierbarer `frame-ancestors`-Allowlist fuer die Vereinswebsite.
   - Alle Admin-, Login- und Kontorouten behalten hart `X-Frame-Options: DENY` und `Content-Security-Policy: frame-ancestors 'none'`.
3. **Entfernbare Legacy-Cutover-Kompatibilitaet:**
   - Gedruckte QR-Codes (`GET /check?code=...`) und bestehende Admin-Passworthashes (`$2y$12$`) bleiben ab Tag 1 ohne Zwangs-Reset kompatibel.
   - Temporaere Cutover-Shims (z. B. Legacy-Vorstands-HMAC-Links mit altem `geheimnis`, 6-Zeichen-CSV-Suffix-Matching) werden hinter expliziten Konfigurations-Flags gekapselt und koennen nach ca. einem Jahr rueckstandsfrei entfernt werden.

## Sicherheit, Datenschutz & Missbrauchsschutz

- **MFA & Step-Up:** Verpflichtende Zwei-Faktor-Authentifizierung (TOTP / Passkeys via `web-auth/webauthn-lib`) fuer Admin/Superadmin (optional fuer Vorstand/Sachbearbeitung); frische Step-Up-Bestaetigung vor destruktiven Aktionen und Wartungs-Operationen.
- **Feldverschluesselung & Blind Index:** AES-256-GCM-Feldverschluesselung ohne Praefix-Bypass (bedingungslose Verschluesselung im Doctrine-Flush, strikte Base64-/IV-/Tag-Pruefung) kombiniert mit HMAC-Blind-Index fuer schnelle `Kennzeichen <-> Parzelle`-Abfragen.
- **Gestaffelter DSGVO-konformer Anti-Bot- / Anti-Spam- / Anti-Fakemail-Schutz:**
  - Honeypot-Feld, signiertes Min-Time-Token, Symfony RateLimiter, optional selbst gehostete Proof-of-Work-Challenge (ohne externe Tracker/CDNs), regelmaessig synchronisierte Wegwerf-Mail-Sperrliste sowie DNS-MX-Pruefung.
- **Strikte CSP & UX:**
  - 0 Inline-`<script>`, 0 `on*=`, 0 Inline-`style=`, 0 `|raw`, 0 `innerHTML`, 0 `<dialog>` innerhalb von Tabellen.
  - Variante-A-Designsystem mit WCAG 2.1 AA in Light & Dark Mode und 0 horizontalem Overflow bei `360px`.
