# 03 - Sicherheit, Authentifizierung und Verschluesselung

Dieses Dokument beschreibt die Sicherheitsarchitektur der **KGA Einfahrgenehmigung** mit Fokus auf den in Phase 1A umgesetzten Authentifizierungs-, Sitzungs-, RBAC-, Header- und Upload-Schutz sowie die geplanten Erweiterungen (Phase 1B / Phase 2).

## Passwort-Hashing & Legacy-bcrypt-Upgrade

- **Konfiguration (`config/packages/security.yaml`):**
  - `Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface: 'auto'` (verwendet in Produktion Argon2id bzw. das jeweils staerkste verfuegbare Verfahren; in `when@test` mit reduzierten Kosten `cost: 4`, `time_cost: 3`, `memory_cost: 10` fuer schnelle Testlaeufe).
- **Transparenter Legacy-Upgrade (`$2y$12$` -> Argon2id):**
  - Bestehende Admin-Passworthashes (`$2y$12$`) aus dem Vorgaengersystem bleiben ohne Zwangs-Reset verifizierbar.
  - `StaffUserProvider` implementiert `PasswordUpgraderInterface`. Nach einer erfolgreichen Anmeldung hasht Symfony automatisch mit dem aktuellen `auto`-Verfahren neu und ruft `upgradePassword()` auf. Dabei werden Hash und `updated_at` persistiert sowie der aktuelle `SecurityUser`-Snapshot aktualisiert (`applyUpgradedPasswordHash()`).
- **Passwort-Policy (`AccessPolicy::assertValidPassword()`):**
  - Mindestens **12 UTF-8-Zeichen** (`MIN_PASSWORD_LENGTH = 12`), getrimmt nicht leer.

## Symfony-Security-Firewall (`config/packages/security.yaml`)

- **Provider:** `staff_users` (`App\Identity\Infrastructure\Security\StaffUserProvider`) laedt Konten per Benutzername (case-insensitive ueber `username_normalized`) oder E-Mail-Adresse inkl. zugehoeriger Rolle.
- **Form-Login:**
  - `login_path: app_login`, `check_path: app_login`, `default_target_path: app_dashboard`.
  - CSRF-Schutz aktiv (`csrf_token_id: authenticate`, `csrf_parameter: _csrf_token`).
  - Formularfelder: `_username`, `_password`.
- **Login-Throttling:**
  - `max_attempts: 5`, `interval: '15 minutes'` (benoetigt `symfony/rate-limiter` + `symfony/cache`).
  - Bei Ueberschreitung zeigt `LoginController` eine neutralisierte Fehlermeldung (`TooManyLoginAttemptsAuthenticationException`).
- **Logout:**
  - Ausschliesslich `POST /logout`, CSRF-geschuetzt (`csrf_token_id: logout`), `invalidate_session: true`, Ziel `app_login`.
- **Access Control (Fail-Closed):**
  - `^/login$` -> `PUBLIC_ACCESS`
  - `^/health$` -> `PUBLIC_ACCESS`
  - `^/` -> `ROLE_USER` (alle uebrigen Routen standardmaessig geschuetzt).
- **`http_method_override: false`** und **`csrf_protection: true`** in `config/packages/framework.yaml`.

## `StaffUserChecker`

`App\Identity\Infrastructure\Security\StaffUserChecker` prueft sowohl in `checkPreAuth()` als auch in `checkPostAuth()`, ob `SecurityUser::isActive()` wahr ist. Deaktivierte Konten werden mit `CustomUserMessageAccountStatusException` abgewiesen.

## Sitzungsintegritaet (`SessionIntegritySubscriber`)

`App\Identity\Infrastructure\Security\SessionIntegritySubscriber` schuetzt laufende Sitzungen auf drei Ebenen:

1. **HMAC-SHA256 Passwort-Hash-Fingerprint:**
   - Berechnet `hash_hmac('sha256', $passwordHash, $this->appSecret)` und speichert ihn unter dem Sitzungsschluessel `_kga_pwd_fp`.
   - Bei `LoginSuccessEvent` (Prioritaet `-255`) wird der Fingerprint initial synchronisiert.
   - Bei jedem Hauptrequest (`KernelEvents::REQUEST`, Prioritaet `5`) vergleicht der Subscriber den gespeicherten Wert zeitkonstant (`hash_equals()`) mit dem aktuellen DB-Passworthash.
   - Bei Abweichung (z. B. nach Passwortaenderung auf einem anderen Geraet oder Admin-Reset) wird das Token entfernt, die Sitzung invalidiert und auf `/login` umgeleitet.
   - Bei eigener Passwortaenderung (`ProfileController::updatePassword()` oder Selbst-Reset in `UserController::resetPassword()`) wird `syncSessionFingerprint()` aufgerufen, sodass die aktuelle Sitzung bestehen bleibt, waehrend alle anderen Sitzungen sofort abgemeldet werden.
2. **Sofortige Sperre deaktivierter Konten:**
   - Wird ein angemeldetes Konto waehrend einer offenen Sitzung deaktiviert, invalidiert `onKernelRequest()` die Sitzung beim naechsten Request und leitet zu `/login` um.
3. **Erzwungener Passwortwechsel (`must_change_password`):**
   - Solange `mustChangePassword()` wahr ist, werden alle Hauptrequests auf `/profile` umgeleitet.
   - Zulaessige Allowlist-Routen: `app_profile`, `app_profile_password`, `app_logout`, `app_avatar_show`, `app_health`.

## Fail-Closed Autorisierung (`PermissionVoter` & CSRF)

- `App\Identity\Infrastructure\Security\PermissionVoter` entscheidet ueber:
  - `PermissionCatalog::SUPERADMIN_ATTRIBUTE` (`SUPERADMIN`)
  - Alle 49 kanonischen Schluessel aus `PermissionCatalog::all()`
- Inaktive Benutzer erhalten stets `false`.
- Controller sichern schreibende Endpunkte dreifach ab:
  1. Klassen-/Methoden-Zugriffspruefung (`#[IsGranted(...)]` bzw. `requireSecurityUser()`).
  2. Explizite CSRF-Token-Pruefung pro Aktion (`user_save`, `user_password_<id>`, `user_avatar_<id>`, `user_delete_<id>`, `role_save`, `role_avatar_<id>`, `role_delete_<id>`, `profile_username`, `profile_password`, `profile_avatar`).
  3. Domain-Policy-Pruefung (`AccessPolicy`) gegen Selbst-Aussperrung, Loeschen des letzten Superadmins und Rechte-Eskalation.
- Sichtbare Buttons/Links werden ueber `is_granted(...)` sowie `canEdit` / `canDelete` ausgeblendet, sodass keine UI-Elemente auf HTTP 403 fuehren.
- Vollstaendige Rechtematrix: [Rollen- und Berechtigungsgruppen](../rollen-und-berechtigungsgruppen.md).

## HTTP-Security-Header, CSP & `no-store`

`App\SharedKernel\Infrastructure\Http\SecurityHeadersSubscriber` (`KernelEvents::RESPONSE`, Prioritaet `-255`) setzt fuer alle Hauptrequests (ausser `/_wdt` und `/_profiler`):

- **Content-Security-Policy (CSP):**
  - `default-src 'self'`
  - `base-uri 'self'`
  - `form-action 'self'`
  - `object-src 'none'`
  - `script-src 'self'`
  - `style-src 'self'`
  - `img-src 'self' data:`
  - `font-src 'self'`
  - `connect-src 'self'`
  - `frame-ancestors 'none'` (nur `/embed` und `/embed/*` erlauben konfigurierbare `https://`-Origins via `APP_EMBED_FRAME_ANCESTORS`)
- **Framing:** `X-Frame-Options: DENY` (ausser wenn `/embed` eine gueltige `frame-ancestors`-Allowlist nutzt).
- **Weitere Header:**
  - `X-Content-Type-Options: nosniff`
  - `Referrer-Policy: strict-origin-when-cross-origin`
  - `Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()`
- **`Cache-Control: no-store, private` + `Pragma: no-cache`** fuer sensible Praefixe:
  - `/login`, `/logout`, `/health`, `/verify`, `/forgot-password`, `/reset-password`, `/admin`, `/account`, **`/dashboard`, `/profile`, `/users`, `/roles`, `/avatars`**.

## Sichere Raster-Avatar-Verarbeitung (`AvatarStorageService` & `AvatarController`)

Benutzer-Avatare und Rollensymbole werden **niemals** direkt im oeffentlichen Webroot (`public/`) abgelegt, sondern unter `var/uploads/avatars/{user|role}/` (Parameter `app.avatar_storage_dir`).

Sicherheitspruefungen in `AvatarStorageService::store()`:

1. **Scope-Allowlist:** Nur `'user'` oder `'role'`.
2. **Groessenlimit:** `> 0` und `<= 2_097_152` Bytes (2 MB).
3. **Explizite SVG-Ablehnung:** Dateiendungen `svg` und `svgz` werden abgewiesen (Vermeidung von Embedded-XSS).
4. **MIME-Inhaltspruefung:** `finfo(FILEINFO_MIME_TYPE)` erlaubt ausschliesslich `image/png`, `image/jpeg`, `image/webp`.
5. **Bildstruktur & Aufloesung:** `getimagesize()` muss gueltig sein; Breite und Hoehe muessen zwischen `1` und `2048` Pixel liegen.
6. **Vollstaendige GD-Neukodierung:** Das Quellbild wird per GD dekodiert, mittig quadratisch zugeschnitten, auf `256 x 256` Pixel resampelt (Alpha-Transparenz erhalten) und als **WebP** (Qualitaet `82`, falls `imagewebp` verfuegbar) oder **PNG** (Kompression `6`) neu geschrieben. Dadurch werden Metadaten (EXIF) und etwaige polyglotte Payloads vollstaendig entfernt.
7. **Zufaelliger Dateiname & Path-Traversal-Schutz:** Dateiname ist `<uuid-v4>.{webp|png}`. `resolveAbsolutePath()` prueft strikt den Regex `#^(user|role)/[a-f0-9-]{36}\.(webp|png)$#`.
8. **Alte Datei loeschen:** Nach erfolgreichem Speichern wird ein vorhandener Vorgaenger-Avatar entfernt.
9. **Sichere Auslieferung (`AvatarController`):** `GET /avatars/{scope}/{id}` setzt `Content-Type` (`image/webp` bzw. `image/png`), `X-Content-Type-Options: nosniff`, `Cache-Control: no-store, private` und `Content-Disposition: inline`.

## Ausblick (Phase 1B & Phase 2)

- **Phase 1B:** AES-256-GCM-Secret-Verschluesselung, Pflicht-MFA (TOTP / Passkeys) fuer Superadmin und Admin (optional fuer uebrige Mitarbeiter), Step-Up-Bestaetigung vor destruktiven/Wartungs-Aktionen sowie Idle-Timeout mit Multi-Tab-Logout.
- **Phase 2:** AES-256-GCM-Feldverschluesselung ohne Praefix-Bypass (Klartext im `onFlush()` immer verschluesseln), HMAC-Blind-Index (`Kennzeichen <-> Parzelle`) und gestaffelter DSGVO-konformer Anti-Bot-/Anti-Spam-/Anti-Fakemail-Layer.
