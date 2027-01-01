# 03 - Sicherheit, Authentifizierung und Verschluesselung

Dieses Dokument beschreibt die Sicherheitsarchitektur der **KGA Einfahrgenehmigung** mit Fokus auf den in Phase 1A und 1B-1 umgesetzten Authentifizierungs-, MFA-, Verschluesselungs-, Sitzungs-, RBAC-, Header- und Upload-Schutz sowie die verbleibenden Erweiterungen (Phase 1B-2 / Phase 2).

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
  - `^/api/session/keepalive$` -> `PUBLIC_ACCESS` (damit abgelaufene oder anonyme Requests den Controller erreichen und HTTP `401` JSON statt eines HTML-Redirects auf `/login` erhalten)
  - `^/` -> `ROLE_USER` (alle uebrigen Routen standardmaessig geschuetzt).
- **`http_method_override: false`** und **`csrf_protection: true`** in `config/packages/framework.yaml`.

## `StaffUserChecker`

`App\Identity\Infrastructure\Security\StaffUserChecker` prueft sowohl in `checkPreAuth()` als auch in `checkPostAuth()`, ob `SecurityUser::isActive()` wahr ist. Deaktivierte Konten werden mit `CustomUserMessageAccountStatusException` abgewiesen.

## Sitzungsintegritaet (`SessionIntegritySubscriber`)

`App\Identity\Infrastructure\Security\SessionIntegritySubscriber` schuetzt laufende Sitzungen auf fuenf Ebenen:

1. **HMAC-SHA256 Passwort-Hash-Fingerprint:**
   - Berechnet `hash_hmac('sha256', $passwordHash, $this->appSecret)` und speichert ihn unter dem Sitzungsschluessel `_kga_pwd_fp` (`SESSION_PASSWORD_FINGERPRINT_KEY`).
   - Bei `LoginSuccessEvent` (Prioritaet `-255`) wird der Fingerprint initial synchronisiert, `_kga_last_activity_at` gesetzt, `_kga_mfa_verified` auf `!$user->hasActiveMfa()` gesetzt und ein etwaiger alter Step-Up-Zeitstempel (`_kga_step_up_at`) entfernt. Ist MFA aktiv, erfolgt direkt der Redirect zu `app_login_2fa`.
   - Bei jedem Hauptrequest (`KernelEvents::REQUEST`, Prioritaet `5`) vergleicht der Subscriber den gespeicherten Wert zeitkonstant (`hash_equals()`) mit dem aktuellen DB-Passworthash.
   - Bei Abweichung (z. B. nach Passwortaenderung auf einem anderen Geraet oder Admin-Reset) wird das Token entfernt, die Sitzung invalidiert und auf `/login` umgeleitet (bzw. HTTP `401` JSON `session_expired` bei `/api` / `/api/*`).
   - Bei eigener Passwortaenderung (`ProfileController::updatePassword()`, `AccountSecurityController::changePassword()` oder Selbst-Reset in `UserController::resetPassword()`) wird `syncSessionFingerprint()` aufgerufen, sodass die aktuelle Sitzung bestehen bleibt, waehrend alle anderen Sitzungen sofort abgemeldet werden.
2. **Sofortige Sperre deaktivierter Konten:**
   - Wird ein angemeldetes Konto waehrend einer offenen Sitzung deaktiviert, invalidiert `onKernelRequest()` die Sitzung beim naechsten Request und leitet zu `/login` um (bzw. HTTP `401` JSON `account_inactive` bei `/api/*`).
3. **Gleitendes Inaktivitaets-Timeout (Sliding Idle-Timeout):**
   - Sitzungsschluessel `_kga_last_activity_at` (`SESSION_LAST_ACTIVITY_AT_KEY`), Timeout `app.session_idle_timeout` (`APP_SESSION_IDLE_TIMEOUT`, Standard `1800` Sekunden).
   - Ist `$nowTs - $lastActivity >= $idleTimeoutSeconds`, wird die Sitzung invalidiert. HTML-Requests werden zu `/login?reason=timeout` umgeleitet (Hinweisbanner in `LoginController`); Requests unter `/api` oder `/api/*` erhalten HTTP `401` JSON (`{"error": "session_expired", ...}`).
   - Andernfalls wird `_kga_last_activity_at` gleitend auf `$nowTs` aktualisiert. `SessionKeepaliveController` (`POST /api/session/keepalive`, CSRF-Header `X-CSRF-Token` bzw. Feld `_token` mit ID `session_keepalive`) ruft `touchActivity()` auf und liefert `{ok: true, serverNowMs, expiresAtMs}`.
4. **2FA-Pending-Gate (`isMfaPending()`):**
   - Solange ein Konto mit aktiver MFA (`SecurityUser::hasActiveMfa()`, d. h. `totpEnabled || passkeyCount > 0`) noch nicht `_kga_mfa_verified === true` in der Sitzung besitzt, duerfen nur die Routen in `PENDING_MFA_ALLOWED_ROUTES` (`app_login_2fa`, `app_logout`, `app_health`) aufgerufen werden.
   - Andere HTML-Requests werden auf `app_login_2fa` umgeleitet; `/api/*`-Requests erhalten HTTP `401` JSON (`{"error": "mfa_required", ...}`).
5. **Onboarding-Gate ohne Deadlock (`MfaPolicy::nextOnboardingStep()`):**
   - Reihenfolge: zuerst `ONBOARDING_PASSWORD` (`must_change_password` -> Redirect zu `app_profile`), danach `ONBOARDING_MFA` (Pflicht-MFA ohne aktiven Faktor -> Redirect zu `app_account_security`).
   - API-Requests erhalten waehrenddessen HTTP `403` JSON (`password_change_required` bzw. `mfa_setup_required`).
   - `ONBOARDING_ALLOWED_ROUTES`: `app_profile`, `app_profile_password`, `app_account_security`, `app_account_security_password`, `app_account_security_totp_start`, `app_account_security_totp_confirm`, `app_account_security_totp_disable`, `app_account_security_recovery_regenerate`, `app_account_step_up`, `app_api_session_keepalive`, `app_logout`, `app_avatar_show`, `app_health`.

## Secret-Verschluesselung (`SecretEncryptorInterface` & `Aes256GcmSecretEncryptor`)

- **Contract (`src/Contracts/Crypto/`):** `SecretEncryptorInterface` (`encrypt(string): string`, `decrypt(string): string`, `isValidCiphertext(string): bool`) sowie `CryptoException`. Als DI-Alias in `config/services.yaml` auf `Aes256GcmSecretEncryptor` verdrahtet.
- **Implementierung (`src/SharedKernel/Infrastructure/Crypto/Aes256GcmSecretEncryptor.php`):**
  - Verwendet **AES-256-GCM** (`aes-256-gcm`) mit frischem `12`-Byte-IV (`random_bytes(12)`) und `16`-Byte-Authentifizierungs-Tag.
  - **Speicherformat:** `v1:<base64(iv || tag || ciphertext)>`.
  - **Kein Praefix-Bypass (DoS-Schutz):** `encrypt()` verschluesselt den uebergebenen Klartext immer bedingungslos (auch wenn der Klartext mit `v1:` beginnt).
  - **Strikte Validierung (`isValidCiphertext()` / `decodeEnvelope()`):** Prueft Praefix `v1:`, strikten Base64-Regex + `base64_decode(..., true)` sowie Mindestlaenge `>= 28` Bytes (`12` IV + `16` Tag).
  - **Fail-Closed Schluesselpruefung (`APP_ENCRYPTION_KEY`):** Ein leerer oder falsch formatierter Schluessel loest `CryptoException` aus. Akzeptiert werden exakt `32` Bytes als `base64:<base64>` oder als `64`-stelliger Hex-String.

## Reine MFA- & Redirect-Domain (`src/Identity/Domain/`)

Alle Klassen unter `src/Identity/Domain/` haben 0 Symfony- und 0 Doctrine-Abhaengigkeiten:

- **`Base32Codec`:** RFC-4648-Base32-Codec (`encode()`, `decode()`) mit Normalisierung von Leerzeichen, Bindestrichen und `=`-Padding.
- **`TotpGenerator`:** RFC-6238-TOTP (`SHA1`, `6` Ziffern, `30`-Sekunden-Intervall, `20`-Byte-Secret). `verifyCode()` prueft ein Toleranzfenster von `+/-1` Zeitschritt (`WINDOW_TOLERANCE = 1`) zeitkonstant mit `hash_equals()` und lehnt bereits verwendete oder aeltere Slices (`$candidateSlice <= $lastUsedSlice`, gespeichert in `users.totp_last_used_slice`) als Replay-Schutz ab. Enthaelt zudem `buildOtpAuthUri()` und `formatSecretForManualEntry()`.
- **`RecoveryCodeService`:** Erzeugt standardmaessig `8` einmalige Notfall-Codes (`DEFAULT_COUNT = 8`, Alphabet `ABCDEFGHJKLMNPQRSTUVWXYZ23456789` ohne verwechselbare Zeichen, Format `XXXX-XXXX-XXXX`). Hasht per `PASSWORD_BCRYPT` (`DEFAULT_BCRYPT_COST = 10`, in `when@test` ueber `app.recovery_code_bcrypt_cost: 4`). `verifyAndConsume()` entfernt den eingeloesten Hash atomar und gibt die verbleibende Liste zurueck.
- **`MfaPolicy`:** Definiert Pflicht-MFA fuer Superadmins und die Systemrolle Administrator (`$isSuperadmin || $roleId === PermissionCatalog::ROLE_ADMIN_ID`). `canRemoveFactor()` verhindert das Entfernen des letzten Faktors bei Pflichtrollen; `nextOnboardingStep()` steuert den Deadlock-freien Ablauf (`password` vor `mfa` vor `none`).
- **`SafeRedirectPath`:** Sanitiert `return_to`-Ziele gegen Open-Redirects (blockiert Steuerzeichen, fehlendes fuehrendes `/`, `//`, `\`, URL-Scheme/Host/User/Pass/Port sowie die Praefixe `/logout` und `/api`).

## Step-Up-Bestaetigung (`StepUpService`), Rate-Limiter & QR-Codes

- **`StepUpService` (`src/Identity/Infrastructure/Security/StepUpService.php`):**
  - Speichert den Zeitstempel der letzten Passwort-Re-Authentifizierung unter `_kga_step_up_at` (`SESSION_STEP_UP_AT_KEY`).
  - Gueltigkeitsdauer ueber `app.step_up_ttl_seconds` (`APP_STEP_UP_TTL_SECONDS`, Standard `600` Sekunden).
  - `requireOrRedirect()` prueft die Gueltigkeit und leitet sonst mit Flash-Warnung auf `app_account_step_up` (`/account/step-up`) inkl. `SafeRedirectPath::sanitize($returnTo)` weiter.
  - Durchgesetzt in: `AccountSecurityController` (`totp/disable`, `recovery-codes/regenerate`), `UserController` (Anlegen von Superadmin/`role_admin`, Aendern von Rolle/Superadmin/Aktiv-Status/Direktrechten, Passwort-Reset, Loeschen) und `RoleController` (Bearbeiten bestehender Rollen, Loeschen).
- **Rate-Limiter (`config/packages/rate_limiter.yaml`):**
  - `mfa_totp`: `sliding_window`, `limit: 5`, `interval: '5 minutes'` (Schluessel: `<ip>|<userId>` in `TwoFactorController`; HTTP `429` bei Limit, `reset()` bei Erfolg).
  - `step_up`: `sliding_window`, `limit: 5`, `interval: '5 minutes'` (Schluessel: `<ip>|<userId>` in `StepUpController`; HTTP `429` bei Limit, `reset()` bei Erfolg).
- **QR-Code-Generierung (`src/SharedKernel/Infrastructure/Qr/PngQrCodeGenerator.php`):**
  - Nutzt `chillerlan/php-qrcode` mit `QRGdImagePNG`, `EccLevel::M`, `quietzoneSize: 4`, `scale: 6`, `outputBase64: true`.
  - Liefert eine `data:image/png;base64,...`-URI, die nahtlos mit der CSP-Direktive `img-src 'self' data:` kompatibel ist (kein Inline-SVG, kein Drittanbieter-Aufruf).

## Fail-Closed Autorisierung (`PermissionVoter` & CSRF)

- `App\Identity\Infrastructure\Security\PermissionVoter` entscheidet ueber:
  - `PermissionCatalog::SUPERADMIN_ATTRIBUTE` (`SUPERADMIN`)
  - Alle 49 kanonischen Schluessel aus `PermissionCatalog::all()`
- Inaktive Benutzer erhalten stets `false`.
- Controller sichern schreibende Endpunkte dreifach ab:
  1. Klassen-/Methoden-Zugriffspruefung (`#[IsGranted(...)]` bzw. `requireSecurityUser()`).
  2. Explizite CSRF-Token-Pruefung pro Aktion (`user_save`, `user_password_<id>`, `user_avatar_<id>`, `user_delete_<id>`, `role_save`, `role_avatar_<id>`, `role_delete_<id>`, `profile_username`, `profile_password`, `profile_avatar`, `login_2fa`, `mfa_totp_start`, `mfa_totp_confirm`, `mfa_totp_disable`, `mfa_recovery_regen`, `account_step_up`, `session_keepalive`).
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
  - `/login`, `/logout`, `/health`, `/verify`, `/forgot-password`, `/reset-password`, `/admin`, `/account`, **`/api`**, `/dashboard`, `/profile`, `/users`, `/roles`, `/avatars`.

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

## Ausblick (Phase 1B-2 & Phase 2)

- **Phase 1B-2:** WebAuthn Passkeys (`user_passkeys`, Registrierung/Verwaltung, Passkey-Login/2FA/Step-Up sowie Playwright Virtual-Authenticator-E2E; ENV-Platzhalter `APP_WEBAUTHN_RP_ID` und `APP_WEBAUTHN_ALLOWED_ORIGINS` bereits angelegt).
- **Phase 2:** AES-256-GCM-Feldverschluesselung fuer Fachdaten ohne Praefix-Bypass (Klartext im `onFlush()` immer verschluesseln), HMAC-Blind-Index (`Kennzeichen <-> Parzelle`) und gestaffelter DSGVO-konformer Anti-Bot-/Anti-Spam-/Anti-Fakemail-Layer.
