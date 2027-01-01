# 00 - Projekt-Ueberblick: KGA Einfahrgenehmigung (v1.0.0)

## Zielbild & Scope

Die **KGA Einfahrgenehmigung v1.0.0** loest die bestehende Legacy-Anwendung (v0.83.4) als sauber strukturierter Clean-Room-Neubau auf Basis von **Symfony 7.4 LTS**, **PHP 8.3+**, **Twig**, **striktem TypeScript**, **nativem CSS (Variante A)** und **Vite 8** ab.

### Bestaetigte Architektur-Entscheidungen

1. **Single-Association-Architektur (Single-Tenant):**
   - Kein Multi-Tenancy, kein `tenant_id`, kein Multi-Domain-Tenant-Routing.
   - Jeder Verein betreibt seine eigene dedizierte Instanz auf eigener Domain (Shared Webhosting / VServer).
2. **Aufteilung Phase 1 (`1A` / `1B`):**
   - **Phase 1A (abgeschlossen):** Identity Core (`roles`, `users`, 49 Berechtigungsschluessel + Direktrechte), Symfony Security (`auto` Argon2id + transparentes `$2y$12$`-bcrypt-Upgrade), `PermissionVoter`, `SessionIntegritySubscriber`, Variante-A-App-Shell, GD-Avatare sowie Windows-OPcache-/Infection-Fix.
   - **Phase 1B (offen):** AES-256-GCM-Secret-Verschluesselung, Pflicht-MFA (TOTP/Passkeys fuer Superadmin/Admin, optional fuer uebrige Mitarbeiter), Step-Up-Bestaetigung sowie Idle-Timeout mit Multi-Tab-Logout.
3. **Einbettbares oeffentliches Formular (`/embed`):**
   - Dedizierte `/embed`-Route mit konfigurierbarer `frame-ancestors`-Allowlist fuer die Vereinswebsite.
   - Alle Admin-, Login- und Kontorouten behalten hart `X-Frame-Options: DENY` und `Content-Security-Policy: frame-ancestors 'none'`.
4. **Zahlungsarten & Bankabgleich (Phase 5):**
   - **Ueberweisung** mit Kontoauszugs-Import: **Berliner Sparkasse `CAMT.052/053 XML`**, **`CSV-CAMT V8`** sowie generischer **CSV-Fallback** (inkl. optionalem Legacy-6-Zeichen-Suffix-Matching hinter Config-Flag).
   - **PayPal REST v2** als optionale Online-Zahlungsart.
   - **Mollie** als weiterer Zahlungsdienstleister (SEPA-Lastschrift standardmaessig deaktiviert; eigenes Mollie-Dokument ist fuer Phase 5 geplant).
5. **Vereinheitlichtes Audit-Log (Phase 6):**
   - Einheitliches Protokoll mit Akteur- und Rollen-Filterflags (`actor_type`, `actor_role_id/name`, `is_superadmin_event`).
   - Superadmin-Eintraege bleiben standardmaessig verborgen, sofern kein Superadmin zugreift oder das explizite Recht `system.audit.view_superadmin` (vom Wildcard `*` und `system.manage` ausgeschlossen) vergeben wurde.
6. **Automatisierte Sicherungen (Phase 6):**
   - Cron-gesteuerte **AES-256-ZIP-Backups** mit Uebertragung per **FTPS (empfohlen)** sowie optionalem unverschluesseltem **FTP** (z. B. fuer lokales NAS im internen Netz).
7. **Paechter-Zugang (Phase 6):**
   - Passwortloser **Magic-Link** als Standardweg sowie optionales **separates Paechter-Konto** mit Passwort/2FA.
   - Strikt isoliert von der internen Mitarbeiter-Tabelle `users`.
8. **Clean-Room-Rebuild & Cutover (`app:legacy:import`):**
   - Idempotenter Import (`--dry-run` / `--execute`) aus dem Vorgaengersystem v0.83.4.
   - Gedruckte QR-Codes (`GET /check?code=...`) und bestehende Admin-Passworthashes (`$2y$12$`) bleiben ab Tag 1 ohne Zwangs-Reset kompatibel (transparenter Upgrade `$2y$12$` -> Argon2id beim Login).
   - Temporaere Cutover-Shims (z. B. Legacy-Vorstands-HMAC-Links mit altem `geheimnis`, 6-Zeichen-CSV-Suffix-Matching) sind hinter expliziten Konfigurations-Flags gekapselt und koennen spaeter rueckstandsfrei entfernt werden.

## Sicherheit, Datenschutz & Missbrauchsschutz

- **MFA & Step-Up:** Verpflichtende Zwei-Faktor-Authentifizierung (TOTP / Passkeys via `web-auth/webauthn-lib`) fuer Admin/Superadmin (optional fuer Vorstand/Sachbearbeitung); frische Step-Up-Bestaetigung vor destruktiven Aktionen und Wartungs-Operationen.
- **Feldverschluesselung & Blind Index:** AES-256-GCM-Feldverschluesselung ohne Praefix-Bypass (bedingungslose Verschluesselung im Doctrine-Flush, strikte Base64-/IV-/Tag-Pruefung) kombiniert mit HMAC-Blind-Index fuer schnelle `Kennzeichen <-> Parzelle`-Abfragen.
- **Gestaffelter DSGVO-konformer Anti-Bot- / Anti-Spam- / Anti-Fakemail-Schutz:**
  - Honeypot-Feld, signiertes Min-Time-Token, Symfony RateLimiter, optional selbst gehostete Proof-of-Work-Challenge (ohne externe Tracker/CDNs), regelmaessig synchronisierte Wegwerf-Mail-Sperrliste sowie DNS-MX-Pruefung.
- **Strikte CSP & UX:**
  - 0 Inline-`<script>`, 0 `on*=`, 0 Inline-`style=`, 0 `|raw`, 0 `innerHTML`, 0 `<dialog>` innerhalb von Tabellen.
  - Variante-A-Designsystem mit WCAG 2.1 AA in Light & Dark Mode und 0 horizontalem Overflow bei `360px`.
