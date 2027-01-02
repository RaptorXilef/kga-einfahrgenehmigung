# 03 - Sicherheit, Authentifizierung und Verschluesselung

Dieses Dokument beschreibt die Sicherheitsarchitektur der **KGA Einfahrgenehmigung** mit Fokus auf den in Phase 1A, 1B-1, 1B-2, 2A, 2B, 3A, 3B und 3C umgesetzten Authentifizierungs-, MFA-, WebAuthn-Passkey-, Key-Ring-Verschluesselungs-, Blind-Index-, Key-Rotations-, Audit-Log-, Anti-Bot-/Anti-Spam-/Anti-Fakemail-, Zero-PII-in-URL-, Sitzungs-, RBAC-, Header- und Upload-Schutz.

## Passwort-Hashing & Legacy-bcrypt-Upgrade

- **Konfiguration (`config/packages/security.yaml`):**
  - `Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface: 'auto'` (verwendet in Produktion Argon2id bzw. das jeweils staerkste verfuegbare Verfahren; in `when@test` mit reduzierten Kosten `cost: 4`, `time_cost: 3`, `memory_cost: 10` fuer schnelle Testlaeufe).
- **Transparenter Legacy-Upgrade (`$2y$12$` -> Argon2id):**
  - Bestehende Admin-Passworthashes (`$2y$12$`) aus dem Vorgaengersystem bleiben ohne Zwangs-Reset verifizierbar.
  - `StaffUserProvider` implementiert `PasswordUpgraderInterface`. Nach einer erfolgreichen Anmeldung hasht Symfony automatisch mit dem aktuellen `auto`-Verfahren neu und ruft `upgradePassword()` auf. Dabei werden Hash und `updated_at` persistiert sowie der aktuelle `SecurityUser`-Snapshot aktualisiert (`applyUpgradedPasswordHash()`).
- **Passwort-Policy (`AccessPolicy::assertValidPassword()`):**
  - Mindestens **12 UTF-8-Zeichen** (`MIN_PASSWORD_LENGTH = 12`), getrimmt nicht leer.

## Symfony-Security-Firewall (`config/packages/security.yaml`)

- **Provider:** `staff_users` (`App\Identity\Infrastructure\Security\StaffUserProvider`) laedt Konten per Benutzername (case-insensitive ueber `username_normalized`) oder E-Mail-Adresse inkl. zugehoeriger Rolle und Passkey-Anzahl in einer einzigen SQL-Query (`UserRepository::findByLoginIdentifierWithRoleAndPasskeyCount()` bzw. `findByIdWithRoleAndPasskeyCount()`).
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
  - `^/$` -> `PUBLIC_ACCESS`
  - `^/embed(/|$)` -> `PUBLIC_ACCESS`
  - `^/verify(/|$)` -> `PUBLIC_ACCESS`
  - `^/permit/confirmation$` -> `PUBLIC_ACCESS`
  - `^/permit/pdf$` -> `PUBLIC_ACCESS`
  - `^/check$` -> `PUBLIC_ACCESS`
  - `^/history(/|$)` -> `PUBLIC_ACCESS`
  - `^/api/permit/` -> `PUBLIC_ACCESS`
  - `^/api/cron/spam-sync$` -> `PUBLIC_ACCESS` (fail-closed per `X-Cron-Token` im Controller)
  - `^/api/cron/payment-reminders$` -> `PUBLIC_ACCESS` (fail-closed per `X-Cron-Token` im Controller)
  - `^/login$` -> `PUBLIC_ACCESS`
  - `^/login/passkey/` -> `PUBLIC_ACCESS`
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
   - Solange ein Konto mit aktiver MFA (`SecurityUser::hasActiveMfa()`, d. h. `MfaPolicy::hasActiveMfa($totpEnabled, $passkeyCount)`) noch nicht `_kga_mfa_verified === true` in der Sitzung besitzt, duerfen nur die Routen in `PENDING_MFA_ALLOWED_ROUTES` (`app_login_2fa`, `app_login_2fa_passkey_options`, `app_login_2fa_passkey_verify`, `app_logout`, `app_health`) aufgerufen werden.
   - Andere HTML-Requests werden auf `app_login_2fa` umgeleitet; `/api/*`-Requests erhalten HTTP `401` JSON (`{"error": "mfa_required", ...}`).
5. **Onboarding-Gate ohne Deadlock (`MfaPolicy::nextOnboardingStep()`):**
   - Reihenfolge: zuerst `ONBOARDING_PASSWORD` (`must_change_password` -> Redirect zu `app_profile`), danach `ONBOARDING_MFA` (Pflicht-MFA ohne aktiven Faktor -> Redirect zu `app_account_security`).
   - API-Requests erhalten waehrenddessen HTTP `403` JSON (`password_change_required` bzw. `mfa_setup_required`).
   - `ONBOARDING_ALLOWED_ROUTES`: `app_profile`, `app_profile_password`, `app_account_security`, `app_account_security_password`, `app_account_security_totp_start`, `app_account_security_totp_confirm`, `app_account_security_totp_disable`, `app_account_security_recovery_regenerate`, `app_passkey_register_options`, `app_passkey_register_verify`, `app_passkey_delete`, `app_account_step_up`, `app_account_step_up_passkey_options`, `app_account_step_up_passkey_verify`, `app_api_session_keepalive`, `app_logout`, `app_avatar_show`, `app_health`.

## Secret-Verschluesselung & Key-Ring (`SecretEncryptorInterface`, `EncryptionKeyParser` & `Aes256GcmSecretEncryptor`)

- **Contract (`src/Contracts/Crypto/`):** `SecretEncryptorInterface` (`encrypt(string): string`, `decrypt(string): string`, `isValidCiphertext(string): bool`, `needsReencryption(string): bool`) sowie `CryptoException`. Als DI-Alias in `config/services.yaml` auf `Aes256GcmSecretEncryptor` verdrahtet.
- **Zentrale Schluessel-Validierung (`src/SharedKernel/Infrastructure/Crypto/EncryptionKeyParser.php`, `#[Exclude]`):**
  - `KEY_LENGTH = 32`. `parseSingleKey()` akzeptiert ausschliesslich exakt `32` Bytes als `base64:<base64>` (mit striktem Base64-Regex und `base64_decode(..., true)`) oder als `64`-stelligen Hex-String. Leere oder fehlerhafte Schluessel loesen fail-closed `CryptoException` aus.
  - `parseOptionalKeyList()` parst kommagetrennte Alt-Schluessel (`APP_ENCRYPTION_PREVIOUS_KEYS`) und dedupliziert ueber die Schluessel-ID.
  - `computeKeyId()` berechnet die 8-stellige Hex-Schluessel-ID als `substr(hash('sha256', $binaryKey), 0, 8)`.
- **Implementierung (`src/SharedKernel/Infrastructure/Crypto/Aes256GcmSecretEncryptor.php`):**
  - Verwendet **AES-256-GCM** (`aes-256-gcm`) mit frischem `12`-Byte-IV (`random_bytes(12)`) und `16`-Byte-Authentifizierungs-Tag.
  - **Versioniertes Speicherformat (Key-Ring):**
    - Neue Verschluesselungen (`encrypt()`) schreiben immer das schluesselmarkierte Format `v2:<keyId8>:<base64(iv || tag || ciphertext)>`.
    - Rueckwaertskompatibles Legacy-Format `v1:<base64(iv || tag || ciphertext)>` bleibt lesbar (`decrypt()` probiert der Reihe nach alle Schluessel im Key-Ring).
    - Bei `v2:` wird exakt der durch `<keyId8>` adressierte Schluessel genutzt; eine unbekannte Schluessel-ID schlaegt fail-closed mit `CryptoException` fehl.
  - **Re-Encryption-Erkennung (`needsReencryption()`):** Liefert `true` fuer ungueltige Envelopes, `v1:`-Chiffrate sowie `v2:`-Chiffrate, deren `<keyId8>` nicht dem aktuellen `APP_ENCRYPTION_KEY` entspricht.
  - **Kein Praefix-Bypass (DoS-Schutz):** `encrypt()` verschluesselt den uebergebenen Klartext immer bedingungslos (auch wenn der Klartext mit `v1:` oder `v2:` beginnt).
  - **Strikte Validierung (`isValidCiphertext()` / `decodeEnvelope()`):** Prueft Praefix (`v2:<8-hex>:` bzw. `v1:`), strikten Base64-Regex + `base64_decode(..., true)` sowie Mindestlaenge `>= 28` Bytes (`12` IV + `16` Tag).

## HMAC-Blind-Index (`BlindIndexInterface` & `HmacBlindIndexService`)

- **Contract (`src/Contracts/Crypto/BlindIndexInterface.php`):** Definiert `compute(string $context, string $normalizedValue): string`, `computeAllForLookup(string $context, string $normalizedValue): array` und `matches(string $context, string $normalizedValue, string $storedHash): bool`. Als DI-Alias in `config/services.yaml` auf `HmacBlindIndexService` verdrahtet (in `when@test` `public: true`).
- **Implementierung (`src/SharedKernel/Infrastructure/Crypto/HmacBlindIndexService.php`):**
  - **Domain-separierter Subkey via HKDF-SHA256:** Ist die optionale Variable `APP_BLIND_INDEX_KEY` gesetzt, dient sie nach `EncryptionKeyParser::parseSingleKey()` direkt als aktiver Subkey. Andernfalls wird der Subkey per `hash_hkdf('sha256', $masterKey, 32, 'kga-blind-index-v1')` aus `APP_ENCRYPTION_KEY` abgeleitet.
  - **Rotationsfaehige Suche (`computeAllForLookup()`):** Liefert den HMAC-SHA256 fuer den aktiven Subkey sowie zusaetzlich alle deduplizierten Hashes aus HKDF-abgeleiteten Subkeys der `APP_ENCRYPTION_PREVIOUS_KEYS`.
  - **Kollisionsfreier Kontext-Aufbau (`buildScopedMessage()`):** Ein leerer Kontext wirft `CryptoException`. Die Nachricht wird eindeutig laengenpraefixiert und NUL-separiert aufgebaut (`sprintf('%d:%s%s%s', strlen($trimmedContext), $trimmedContext, "\0", $normalizedValue)`), sodass z. B. `permit.plate` und `permit.plot` niemals kollidieren.
  - **Zeitkonstanter Vergleich (`matches()`):** Vergleicht Kandidaten-Hashes ausschliesslich mit `hash_equals()`.

## Selektive Feldverschluesselung (`#[EncryptedField]` & `DoctrineFieldEncryptionListener`)

- **Domain-Attribut (`src/SharedKernel/Domain/Attribute/EncryptedField.php`):** Reines PHP-Attribut (`#[\Attribute(\Attribute::TARGET_PROPERTY)]`) ohne Symfony-/Doctrine-Abhaengigkeit.
- **Doctrine-Listener (`src/SharedKernel/Infrastructure/Crypto/DoctrineFieldEncryptionListener.php`):** Registriert via `#[AsDoctrineListener]` fuer `onFlush`, `postFlush`, `postLoad` und `onClear`; implementiert `Symfony\Contracts\Service\ResetInterface` (sicher fuer Worker-/Reset-Zyklen).
  - **`onFlush()`:** Prueft alle geplanten Insertions und Updates, ermittelt gecachte `#[EncryptedField]`-Properties ueber die gesamte Vererbungshierarchie (`$propertyCache`), verschluesselt **jeden** initialisierten String-Wert bedingungslos (kein Praefix-Bypass fuer `v1:`/`v2:`), merkt sich den Klartext in `\SplObjectStorage` (`$pendingPlaintexts`) und ruft `$unitOfWork->recomputeSingleEntityChangeSet()` auf.
  - **`postFlush()`:** Stellt die urspruenglichen Klartexte im Speicher auf den Entities wieder her (`try ... finally` leert `$pendingPlaintexts`), sodass erneute Flushes derselben Entity-Instanz keine Doppelverschluesselung erzeugen.
  - **`postLoad()`:** Entschluesselt initialisierte String-Werte transparent beim Laden aus der Datenbank.
  - **`onClear()` / `reset()`:** Leert `$pendingPlaintexts` vollstaendig (z. B. nach `EntityManager::clear()`, Rollback oder Request-Ende).
  - **Wichtige Abgrenzung (`UserEntity::$totpSecretEncrypted`):** Das Feld `UserEntity::$totpSecretEncrypted` traegt bewusst **kein** `#[EncryptedField]`-Attribut. Die Identity-Schicht verschluesselt und entschluesselt TOTP-Secrets explizit ueber `SecretEncryptorInterface` und rotiert sie ueber `UserTotpSecretRotationParticipant`. Eine zusaetzliche Annotation wuerde zu Doppelverschluesselung fuehren.

## Sichere Schluesselrotation (`SecretRotationService` & CLI)

- **Contracts (`src/Contracts/Crypto/`):**
  - `SecretRotationParticipantInterface` (`getName(): string`, `dryRun(): SecretRotationParticipantReport`, `rotate(): SecretRotationParticipantReport`). Alle Implementierungen werden ueber `_instanceof` in `config/services.yaml` automatisch mit `app.secret_rotation_participant` getaggt.
  - `SecretRotationParticipantReport` (Name, `total`, `wouldRotate`, `rotated`, `alreadyCurrent`, `errors`) und `SecretRotationReport` (`executed`, Aggregat-Methoden).
- **Orchestrierung (`src/SharedKernel/Infrastructure/Crypto/SecretRotationService.php`):**
  - Injiziert `#[AutowireIterator('app.secret_rotation_participant')]` und die DBAL-`Connection`.
  - **Pflicht-Dry-Run vor jedem Schreibzugriff:** `run(bool $execute = false)` fuehrt **immer** zuerst `dryRun()` ueber **alle** registrierten Teilnehmer aus. Meldet irgendein Teilnehmer einen Fehler oder ist `$execute === false`, kehrt der Service ohne Oeffnen einer Schreibtransaktion zurueck.
  - **Atomare Rotation (`--execute`):** Alle `rotate()`-Laeufe laufen gemeinsam in einer einzigen `$connection->transactional(...)`-Transaktion. Tritt bei einem Teilnehmer ein Fehler auf, wirft der Service `CryptoException` und rollt die gesamte Rotation zurueck.
- **Identity-Teilnehmer (`src/Identity/Infrastructure/Crypto/UserTotpSecretRotationParticipant.php`):**
  - Name `identity.user_totp_secrets`. Prueft alle nicht-leeren `users.totp_secret_encrypted`-Zeilen per DBAL, verifiziert die Entschluesselung und verschluesselt ausschliesslich Zeilen mit `needsReencryption() === true` auf das aktuelle `v2:<keyId8>:`-Format neu (idempotent).
- **Permit-Teilnehmer (`src/Permit/Infrastructure/Crypto/PermitFieldSecretRotationParticipant.php`, Phase 3A):**
  - Name `permit.encrypted_fields` (`PARTICIPANT_NAME`), durch `_instanceof` in `config/services.yaml` automatisch als `app.secret_rotation_participant` getaggt.
  - Rotiert per DBAL **beide** Tabellen: `permits` (8 Spalten: `first_name`, `last_name`, `email`, `phone`, `company`, `license_plate`, `internal_comment`, `suspension_reason`) sowie `pending_permit_verifications` (`payload_encrypted`).
  - Ist `APP_BLIND_INDEX_KEY` leer (Blind-Indizes werden per HKDF aus `APP_ENCRYPTION_KEY` abgeleitet), berechnet der Teilnehmer `license_plate_blind_index` und `email_blind_index` (Kontexte aus `PermitBlindIndexContext`) automatisch fuer beide Tabellen neu, inklusive Parsing der entschluesselten JSON-Nutzlast von `pending_permit_verifications`.
  - Schlaegt bei irgendeiner Zeile die Entschluesselung fehl, meldet `dryRun()` den Fehler ohne einen einzigen Schreibzugriff; `SecretRotationService` bricht daraufhin vor dem Oeffnen der Schreibtransaktion ab.
- **CLI-Kommando (`src/System/Infrastructure/Console/RotateEncryptionKeyCommand.php`):**
  - Name: `app:security:rotate-encryption-key`.
  - Optionen: `--dry-run` (Standard, nur Prueflauf ohne DB-Schreibzugriffe) oder `--execute` (transaktionale Neuverschluesselung). Gleichzeitige Angabe beider Optionen wird mit `Command::INVALID` abgelehnt.
  - Gibt eine Uebersichtstabelle (`Teilnehmer`, `Gesamt`, `Rotation noetig`, `Rotiert`, `Aktuell`, `Fehler`) aus und listet im Fehlerfall die betroffenen Eintraege (`Command::FAILURE`).

## Reine MFA- & Redirect-Domain (`src/Identity/Domain/`)

Alle Klassen unter `src/Identity/Domain/` haben 0 Symfony- und 0 Doctrine-Abhaengigkeiten:

- **`Base32Codec`:** RFC-4648-Base32-Codec (`encode()`, `decode()`) mit Normalisierung von Leerzeichen, Bindestrichen und `=`-Padding.
- **`TotpGenerator`:** RFC-6238-TOTP (`SHA1`, `6` Ziffern, `30`-Sekunden-Intervall, `20`-Byte-Secret). `verifyCode()` prueft ein Toleranzfenster von `+/-1` Zeitschritt (`WINDOW_TOLERANCE = 1`) zeitkonstant mit `hash_equals()` und lehnt bereits verwendete oder aeltere Slices (`$candidateSlice <= $lastUsedSlice`, gespeichert in `users.totp_last_used_slice`) als Replay-Schutz ab. Enthaelt zudem `buildOtpAuthUri()` und `formatSecretForManualEntry()`.
- **`RecoveryCodeService`:** Erzeugt standardmaessig `8` einmalige Notfall-Codes (`DEFAULT_COUNT = 8`, Alphabet `ABCDEFGHJKLMNPQRSTUVWXYZ23456789` ohne verwechselbare Zeichen, Format `XXXX-XXXX-XXXX`). Hasht per `PASSWORD_BCRYPT` (`DEFAULT_BCRYPT_COST = 10`, in `when@test` ueber `app.recovery_code_bcrypt_cost: 4`). `verifyAndConsume()` entfernt den eingeloesten Hash atomar und gibt die verbleibende Liste zurueck.
- **`MfaPolicy`:** Definiert Pflicht-MFA fuer Superadmins und die Systemrolle Administrator (`$isSuperadmin || $roleId === PermissionCatalog::ROLE_ADMIN_ID`). `hasActiveMfa($hasTotp, $passkeyCount)` bewertet TOTP oder mindestens einen Passkey als aktiven starken Faktor (auch zentral von `SecurityUser::hasActiveMfa()` genutzt). `canRemoveFactor()`, `canDisableTotp($isSuperadmin, $roleId, $passkeyCount)` und `canDeletePasskey($isSuperadmin, $roleId, $hasTotp, $passkeyCount)` verhindern das Entfernen des letzten Faktors bei Pflichtrollen; `nextOnboardingStep()` steuert den Deadlock-freien Ablauf (`password` vor `mfa` vor `none`).
- **`SafeRedirectPath`:** Sanitiert `return_to`-Ziele gegen Open-Redirects (blockiert Steuerzeichen, fehlendes fuehrendes `/`, `//`, `\`, URL-Scheme/Host/User/Pass/Port sowie die Praefixe `/logout` und `/api`).

## WebAuthn Passkeys (`WebAuthnService`, `PasskeyController` & Single-Query Count)

- **`WebAuthnService` (`src/Identity/Infrastructure/WebAuthn/WebAuthnService.php`):**
  - Nutzt `web-auth/webauthn-lib` `5.4.4` (0 Deprecations) mit `CredentialRecord`, `WebauthnSerializerFactory`, `CeremonyStepManagerFactory::setAllowedOrigins($allowedOrigins, false)`, `ES256`/`RS256` (`CoseAlgorithmManager`) und `NoneAttestationStatementSupport`.
  - **Zeremonien:** `CEREMONY_REGISTER` (`register`), `CEREMONY_LOGIN` (`login`), `CEREMONY_TWO_FACTOR` (`two_factor`), `CEREMONY_STEP_UP` (`step_up`), jeweils mit `USER_VERIFICATION_REQUIREMENT_REQUIRED` und `CEREMONY_TIMEOUT_MS = 60_000`.
  - **Single-Use-Challenges (5 Minuten):** `storeCeremonyState()` speichert Options-JSON, optionale `user_id`, `rp_id` und `issued_at` unter `_kga_webauthn_ceremony_<ceremony>`. `consumeCeremonyState()` loescht den Session-Schluessel **sofort vor der Verifikation** und verwirft abgelaufene Challenges (`CHALLENGE_TTL_SECONDS = 300`).
  - **Fail-Closed Produktionspruefung (`resolveConfiguration()`):** Im Umfeld `prod` muss `WEBAUTHN_RP_ID` eindeutig und syntaktisch gueltig sein, und **alle** Eintraege in `WEBAUTHN_ALLOWED_ORIGINS` muessen gueltige `https://`-Origins ohne Pfad/Query/Fragment sein (sonst `WebAuthnConfigurationException` -> HTTP `503`). In Nicht-Prod-Umgebungen erfolgt ein sicherer Fallback auf `localhost` / `127.0.0.1`. `stripNullValues()` entfernt optionale `null`-Schluessel fuer strikte Browser-WebAuthn-IDL-Parser.
  - **Persistenz:** `UserPasskeyEntity` (`user_passkeys`) speichert `credential_id_hash` (SHA-256 hex, `UNIQUE`), `credential_id_b64`, serialisiertes `credential_record_json`, bereinigtes `label` (`sanitizeLabel()`, max. 100 Zeichen ohne Steuerzeichen), `sign_count`, `created_at` und `last_used_at`.
  - **Fehlerklassen:** `WebAuthnConfigurationException` (HTTP `503`) und `WebAuthnVerificationException` (HTTP `400` / `422`).
- **`PasskeyController` (`src/Identity/Infrastructure/Http/Controller/PasskeyController.php`):**
  - **Registrierung (`POST /account/security/passkeys/register/{options,verify}`):** CSRF `passkey_register` (`X-CSRF-Token` oder Body `_token`), Limiter `passkey_register` (`10 / 5 min`, `<ip>|<userId>`), erfordert aktive Step-Up-Bestaetigung ausser waehrend `MfaPolicy::requiresMandatorySetup()`. Verhindert doppelte `credential_id_hash` (HTTP `409`), ruft bei Pflicht-Onboarding `SessionIntegritySubscriber::markMfaVerified()` auf und setzt den Limiter bei Erfolg zurueck.
  - **Loeschung (`POST /account/security/passkeys/{id}/delete`):** CSRF `passkey_delete_<id>`, strikte Eigentuemerpruefung (`findByIdForUser()` -> HTTP `404` bei fremder/unbekannter ID), Anti-Lockout via `MfaPolicy::canDeletePasskey()` sowie Step-Up via `StepUpService::requireOrRedirect()`.
  - **Passwortloser Passkey-Login (`POST /login/passkey/{options,verify}`):** `PUBLIC_ACCESS`, CSRF `passkey_login`, Limiter `passkey_login` (`10 / 5 min`, `<ip>`). **Strikt non-enumerating:** Unbekannte, deaktivierte oder passkey-lose Benutzernamen liefern bei `options` stets leere `allowCredentials`. `verify` prueft das Konto ueber `StaffUserChecker::checkPreAuth()`/`checkPostAuth()`, aktualisiert `sign_count` und `last_used_at`, fuehrt `$security->login($securityUser, 'form_login', 'main')`, `$session->migrate(true)`, `syncSessionFingerprint()` und `markMfaVerified()` aus und leitet direkt zu `/dashboard` (bzw. `/profile` bei `must_change_password`) weiter - ohne `/login/2fa`.
  - **Passkey-2FA (`POST /login/2fa/passkey/{options,verify}`):** CSRF `login_2fa`, Limiter `mfa_totp` (`5 / 5 min`, `<ip>|<userId>`), prueft `isMfaPending()`, migriert die Sitzung (`$session->migrate(true)`) und ruft `markMfaVerified()` auf.
  - **Passkey-Step-Up (`POST /account/step-up/passkey/{options,verify}`):** CSRF `account_step_up`, Limiter `step_up` (`5 / 5 min`, `<ip>|<userId>`), ruft `StepUpService::markVerified()` auf und nutzt `SafeRedirectPath::sanitize()` fuer `redirectUrl`.
- **Single-Query-Passkey-Zaehlung (Zero N+1):** `UserRepository::findByIdWithRoleAndPasskeyCount()` und `findByLoginIdentifierWithRoleAndPasskeyCount()` laden Benutzer, Rolle und `passkeyCount` per korrelierter Unterabfrage `(SELECT COUNT(p.id) FROM UserPasskeyEntity p WHERE p.user = u) AS passkeyCount` in einem einzigen SQL-Statement. `StaffUserProvider` uebergibt diesen Wert direkt an `SecurityUser::fromEntity($user, $passkeyCount)`, sodass `NPlusOneQueryGuardTest` exakt `delta === 0` einhaelt.

## Step-Up-Bestaetigung (`StepUpService`), Rate-Limiter & QR-Codes

- **`StepUpService` (`src/Identity/Infrastructure/Security/StepUpService.php`):**
  - Speichert den Zeitstempel der letzten Passwort-Re-Authentifizierung unter `_kga_step_up_at` (`SESSION_STEP_UP_AT_KEY`).
  - Gueltigkeitsdauer ueber `app.step_up_ttl_seconds` (`APP_STEP_UP_TTL_SECONDS`, Standard `600` Sekunden).
  - `requireOrRedirect()` prueft die Gueltigkeit und leitet sonst mit Flash-Warnung auf `app_account_step_up` (`/account/step-up`) inkl. `SafeRedirectPath::sanitize($returnTo)` weiter.
  - Durchgesetzt in: `AccountSecurityController` (`totp/disable`, `recovery-codes/regenerate`), `UserController` (Anlegen von Superadmin/`role_admin`, Aendern von Rolle/Superadmin/Aktiv-Status/Direktrechten, Passwort-Reset, Loeschen) und `RoleController` (Bearbeiten bestehender Rollen, Loeschen).
- **Rate-Limiter (`config/packages/rate_limiter.yaml`):**
  - `mfa_totp`: `sliding_window`, `limit: 5`, `interval: '5 minutes'` (Schluessel: `<ip>|<userId>` in `TwoFactorController` und `PasskeyController::twoFactor*`; HTTP `429` bei Limit, `reset()` bei Erfolg).
  - `step_up`: `sliding_window`, `limit: 5`, `interval: '5 minutes'` (Schluessel: `<ip>|<userId>` in `StepUpController` und `PasskeyController::stepUp*`; HTTP `429` bei Limit, `reset()` bei Erfolg).
  - `passkey_login`: `sliding_window`, `limit: 10`, `interval: '5 minutes'` (Schluessel: `<ip>` in `PasskeyController::login*`; HTTP `429` bei Limit, `reset()` bei Erfolg).
  - `passkey_register`: `sliding_window`, `limit: 10`, `interval: '5 minutes'` (Schluessel: `<ip>|<userId>` in `PasskeyController::register*`; HTTP `429` bei Limit, `reset()` bei Erfolg).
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
  2. Explizite CSRF-Token-Pruefung pro Aktion (`user_save`, `user_password_<id>`, `user_avatar_<id>`, `user_delete_<id>`, `role_save`, `role_avatar_<id>`, `role_delete_<id>`, `profile_username`, `profile_password`, `profile_avatar`, `login_2fa`, `mfa_totp_start`, `mfa_totp_confirm`, `mfa_totp_disable`, `mfa_recovery_regen`, `passkey_register`, `passkey_delete_<id>`, `passkey_login`, `account_step_up`, `session_keepalive`).
  3. Domain-Policy-Pruefung (`AccessPolicy`) gegen Selbst-Aussperrung, Loeschen des letzten Superadmins und Rechte-Eskalation.
- Sichtbare Buttons/Links werden ueber `is_granted(...)` sowie `canEdit` / `canDelete` ausgeblendet, sodass keine UI-Elemente auf HTTP 403 fuehren.
- Vollstaendige Rechtematrix: [Rollen- und Berechtigungsgruppen](../rollen-und-berechtigungsgruppen.md).

## Vereinheitlichtes Audit-Log (Phase 2B)

Alle sicherheits- und verwaltungsrelevanten Ereignisse werden ueber den Cross-Slice-Port `App\Contracts\Audit\AuditLoggerInterface` zentral in `audit_logs` erfasst und ueber `GET /system/audit-log` auswertbar gemacht.

### `AuditContextRedactor` (`src/System/Domain/AuditContextRedactor.php`)

- **Rekursive, case-insensitive Secret-Redaktion:** Jeder String-Schluessel, der eines der Muster in `SENSITIVE_KEY_PATTERNS` enthaelt (`password`, `pass`, `secret`, `token`, `totp`, `recovery`, `credential`, `private_key`, `authorization`, `cookie`, `hash`, `api_key`, `encryption_key`), wird bedingungslos durch `[REDACTED]` ersetzt.
- **Ressourcen- und Groessengrenzen (DoS-/Speicherschutz):**
  - `MAX_DEPTH = 6` (tiefere Arrays werden zu `[MAX_DEPTH]`).
  - `MAX_STRING_LENGTH = 500` (laengere UTF-8-Strings werden abgeschnitten und mit `...` markiert).
  - `MAX_ITEMS_PER_LEVEL = 50` (ueberschuessige Eintraege werden als `_truncated_items` gezaehlt).
  - Nicht-endliche Floats werden `null`, `BackedEnum` und `DateTimeInterface` werden sicher serialisiert, nicht-serialisierbare Objekte werden zu `[UNSERIALIZABLE]`.

### `AuditVisibilityPolicy` & `AuditLogFilter` (`src/System/Domain/`)

- **`AuditVisibilityPolicy`:**
  - `canViewAuditLog(bool $viewerIsSuperadmin, bool $hasViewPermission)` prueft `system.audit.view` bzw. Superadmin.
  - `canViewSuperadminEvents(bool $viewerIsSuperadmin, bool $hasViewSuperadminPermission)` prueft `SUPERADMIN` bzw. `system.audit.view_superadmin`.
  - **`resolveIncludeSuperadmin()` (fail-closed):** Superadmin-Ereignisse werden beim Schreiben **immer** mit `is_superadmin_event = true` gespeichert (`AuditEntry::isSuperadminScoped()`), bleiben beim Lesen aber standardmaessig ausgeblendet. Selbst ein manipuliertes `?include_superadmin=1` liefert `false`, solange der Aufrufer weder Superadmin ist noch `system.audit.view_superadmin` besitzt.
- **`AuditLogFilter`:** Normalisiert `action` (max. 100 Zeichen), `actor_role_id` (max. 64), `q` (max. 100), loest `actor_type` via `AuditActorType::tryFrom()` auf, validiert Kalendertage (`YYYY-MM-DD` inkl. `checkdate()`, tauscht bei `dateFrom > dateTo`), klemmt `perPage` auf `10..100` (Standard `25`) und baut stabile Query-Parameter (`toQueryParameters()`) fuer Paginierungslinks.

### `DoctrineAuditLogger` (`src/System/Infrastructure/Audit/DoctrineAuditLogger.php`)

- Schreibt bewusst per **direktem DBAL `$this->connection->insert('audit_logs', ...)`** (nicht ueber den Doctrine-ORM-`EntityManager::persist()/flush()`).
- **Vorteil:** Laufende `UnitOfWork`-Operationen der Fach-Controller werden nicht veraendert oder vorzeitig geflusht, und auch fehlgeschlagene Anmelde-/Auth-Flows koennen zuverlaessig protokolliert werden, ohne einen fehlerhaften ORM-Zustand auszuloesen.
- Redigiert `context` vor dem JSON-Encoding immer via `AuditContextRedactor::redact()`, normalisiert `occurred_at` auf UTC und ermittelt die Client-IP aus dem Eintrag oder ueber `RequestStack::getMainRequest()`.

### Verdrahtete Ereignisquellen (Identity & System)

- **`AuthAuditSubscriber` (`src/Identity/Infrastructure/Security/AuthAuditSubscriber.php`):**
  - `LoginSuccessEvent` (Prioritaet `-10`): `auth.login.success` (ueberspringt `/login/passkey/verify`, da `PasskeyController` `auth.passkey.login_success` direkt mit Passkey-Zielmetadaten schreibt).
  - `LoginFailureEvent`: `auth.login.failed` als `AuditActor::anonymous()` (gekuerzter Versuch-Identifier max. 80 Zeichen, **kein** Passwort).
  - `LogoutEvent`: `auth.logout` (ueber `SecurityUser::toAuditActor()` oder `anonymous`).
- **7 verdrahtete Identity-Controller:**
  - `AccountSecurityController`: `account.password.changed`, `account.totp.enabled`, `account.totp.disabled`, `account.recovery_codes.regenerated`.
  - `PasskeyController`: `auth.passkey.registered`, `auth.passkey.deleted`, `auth.passkey.login_failed`, `auth.passkey.login_success`, `auth.passkey.2fa_success`, `auth.passkey.step_up_success`.
  - `ProfileController`: `profile.username.changed`, `profile.password.changed`, `profile.avatar.removed`, `profile.avatar.updated`.
  - `RoleController`: `role.created`, `role.updated`, `role.deleted`.
  - `StepUpController`: `auth.step_up.success`, `auth.step_up.failed`.
  - `TwoFactorController`: `auth.2fa.recovery_used`, `auth.2fa.success`, `auth.2fa.failed`.
  - `UserController`: `user.created`, `user.updated`, `user.activated`, `user.deactivated`, `user.password_reset`, `user.deleted`.
- **`RotateEncryptionKeyCommand` (`src/System/Infrastructure/Console/RotateEncryptionKeyCommand.php`):** Schreibt bei `--execute` (`$report->executed`) den Eintrag `system.encryption.key_rotated` mit Akteur `AuditActor::systemCron('app:security:rotate-encryption-key')` und den Zaehlern `total`, `rotated`, `already_current`.

## Permit-Feldverschluesselung, Token-Hashes & Blind-Indizes (Phase 3A)

- **`#[EncryptedField]` auf `PermitEntity` (8 Spalten):** `suspension_reason`, `first_name`, `last_name`, `email`, `phone`, `company`, `license_plate` und `internal_comment` werden durch `DoctrineFieldEncryptionListener` beim Flush bedingungslos im Format `v2:<keyId8>:` verschluesselt und beim Laden transparent entschluesselt. Optionale Felder (z. B. `license_plate` bei `lkw`/`sharing` oder nach Anonymisierung) bleiben echtes `NULL`.
- **`#[EncryptedField]` auf `PendingPermitVerificationEntity`:** Die gesamte JSON-Antragsnutzlast liegt verschluesselt in `payload_encrypted` (`LONGTEXT`/`CLOB NOT NULL`).
- **Keine Klartext-Verifikationstokens:** `pending_permit_verifications` speichert ausschliesslich 64-stellige SHA-256-Hashes in `token_hash` (`UNIQUE`) und `short_code_hash` (niemals rohe E-Mail-Tokens oder Kurz-Codes).
- **HMAC-Blind-Indizes:** `license_plate_blind_index` und `email_blind_index` werden ueber `BlindIndexInterface` mit den Kontexten `PermitBlindIndexContext::LICENSE_PLATE` (`license_plate`) und `PermitBlindIndexContext::EMAIL` (`email`) gebildet. Suchabfragen in `PermitRepository` und `PendingPermitVerificationRepository` nutzen `computeAllForLookup()`, sodass Treffer auch waehrend laufender Key-Rotationen erhalten bleiben.

## Anti-Bot-, Anti-Spam- & Anti-Fakemail-Architektur (Phase 3B)

Alle oeffentlichen Antrags-, Bestaetigungs- und Pruefendpunkte nutzen eine 4-stufige, DSGVO-konforme Abwehr **ohne Drittanbieter-Tracker**:

1. **Ebene 1 - Bot- & Rate-Limit-Abwehr (`PublicPermitController`):**
   - **Rate-Limiter (`config/packages/rate_limiter.yaml`, `sliding_window`, SHA-256-gehashte IP-Schluessel):**
     - `permit_submit`: `10 / 15 minutes`
     - `permit_verify`: `15 / 15 minutes`
     - `permit_check`: `60 / 5 minutes`
     - `permit_api`: `60 / 1 minute` (fuer `POST /api/permit/price-preview` und `POST /api/permit/date-info`)
     - `cron_spam_sync`: `10 / 15 minutes`
   - **Honeypot (`hp_contact_website`):** Verstecktes Textfeld (`aria-hidden="true"`, `tabindex="-1"`); jede nicht-leere Eingabe wird mit HTTP `422` abgewiesen.
   - **Signiertes Min-Submit-Time-Token (`BotProtectionPolicy`, `_bot_token`):** HMAC-SHA256-signierter Zeitstempel mit Nonce (`<issuedAt>.<nonce16>.<sig64>`), Mindestdauer `APP_ANTIBOT_MIN_SUBMIT_SECONDS` (Standard `3` Sekunden) und Maximalalter `7200` Sekunden.
   - **Optionale selbst gehostete Proof-of-Work-Challenge (`ProofOfWorkChallenge`, `assets/ui/pow-solver.ts`):** Bei `APP_ANTIBOT_POW_ENABLED=1` signiert der Server eine SHA-256-Challenge mit `APP_ANTIBOT_POW_DIFFICULTY` (Standard `14` fuehrende Null-Bits, TTL `900` s). Der Browser loest sie lokal per WebCrypto `crypto.subtle.digest('SHA-256', ...)`. **Single-Use-Replay-Schutz:** Bereits eingeloeste Challenges werden via `CacheItemPoolInterface` (`cache.app`, Schluessel `pow_used_<sha256>`, TTL `960` s) gesperrt.
2. **Ebene 2 - Anti-Fakemail (`EmailDomainPolicy` & `PhpDnsMxChecker`):**
   - **Wegwerf-Mail-Sperrliste (`disposable_email_domains`):** `DisposableEmailDomainRepository::findByDomains()` prueft exakte und uebergeordnete Domains in einer einzigen `IN`-Query (0 N+1). Explizite Admin-`allow`-Eintraege ueberschreiben `sync`- und `builtin`-Sperrlisten; die 8 `builtin`-Domains greifen auch ohne vorherigen Feed-Sync als Fallback.
   - **DNS-MX-Pruefung (`PhpDnsMxChecker`, `APP_DNS_MX_CHECK_ENABLED`):** Prueft `DNS_MX`, weist **RFC-7505 Null-MX (`"0 ."`)** explizit ab, nutzt **RFC-5321 A/AAAA-Fallback** wenn kein MX-Record existiert und bleibt bei transienten DNS-Fehlern (`dns_get_record() === false`) **fail-safe** (blockiert keine legitimen Antragsteller). Ergebnisse werden in `CacheItemPoolInterface` (`cache.app`) gecacht (gueltig `21600` s / 6 h, ungueltig `3600` s / 1 h).
3. **Ebene 3 - Inhalts- & Eingabepruefung (`ContentSpamFilter` & Value Objects):**
   - `ContentSpamFilter::checkApplicantFields()` weist Steuerzeichen, HTML-/BBCode-Markup, URL-Schemata (`http://`, `https://`, `ftp://`, `mailto:`, `www.`) und nackte Domains in `first_name`, `last_name` und `company` mit HTTP `422` ab.
   - Strikte Domain-Validierung ueber `EmailAddress`, `PlotNumber`, `LicensePlate`, `VehicleType`, oeffentliche Vorlagen und Pflicht-Einwilligungen (`agree_agb`, `agree_privacy`, `agree_order`) sowie rotationssichere Kennzeichen-Kollisionspruefung (`existsOverlappingActivePermitForPlate()`, HTTP `409`).
4. **Ebene 4 - Nicht-PII-Audit-Logging:**
   - Blockierte Anfragen werden ueber `AuditLoggerInterface` **ohne Klartext-PII** protokolliert (`permit.submit.blocked_rate_limit`, `permit.submit.blocked_bot`, `permit.submit.blocked_spam_content`, `permit.submit.blocked_fakemail` mit `layer`, `reason_code`, `template_key` und optional `email_domain`). Erfolgreiche Verifikationen schreiben `permit.created_public`, Sperrlisten-Syncs schreiben `system.spam_domains.synced` und abgelehnte Cron-Aufrufe schreiben `system.cron.unauthorized`.

## Zero-PII-in-URL, Cron-Auth, `/embed`-Isolation & `LegacyCompat` (Phase 3B)

- **Konsequente `POST`-Endpunkte ohne PII in URLs:** Sowohl das Antragsformular (`/`, `/embed`) als auch die Live-Vorschau-APIs (`POST /api/permit/price-preview`, `POST /api/permit/date-info`, CSRF `permit_api` per `X-CSRF-Token` oder `_token`) sowie die manuelle Code-Suche (`POST /check`, CSRF `permit_check`) uebertragen Nutzdaten ausschliesslich im Request-Body.
- **Tokenfreier `303`-PRG-Redirect auf `/verify`:** `GET /verify?token=...` und `POST /verify` pruefen Token bzw. `E-Mail + 6-stelligen Code` (30 min gueltig, SHA-256-gehasht in `pending_permit_verifications`), legen die `PermitEntity` an, setzen `kga_confirmed_permit_code` in der Session und leiten sofort per HTTP `303 See Other` auf die saubere URL `/permit/confirmation` weiter.
- **Sessiongebundener PDF-Download (`/permit/pdf`):** Ohne passenden Session-Schluessel `kga_confirmed_permit_code` antwortet der Endpunkt fail-closed mit HTTP `403`. Gueltige Downloads setzen `X-Content-Type-Options: nosniff`, `Cache-Control: no-store, private` und `Content-Disposition: attachment`.
- **Strikte `Referrer-Policy` & `Cache-Control` (`SecurityHeadersSubscriber`):** `/verify` und `/check` (inkl. Unterpfaden) senden zusaetzlich `Referrer-Policy: no-referrer`; die `no-store`-Praefixliste umfasst seit Phase 3B auch `/check`, `/permits`, `/permit`, `/checkout` und `/success`.
- **Fail-Closed Cron-Endpunkt (`POST /api/cron/spam-sync`, `SpamSyncCronController`):**
  - Verlangt `APP_CRON_TOKEN` mit mindestens `16` Zeichen (leer oder zu kurz -> HTTP `403 cron_not_configured`).
  - Akzeptiert das Geheimnis ausschliesslich im HTTP-Header `X-Cron-Token` (`hash_equals()`). Requests mit Query-Parametern werden pauschal mit HTTP `403` abgelehnt und auditiert (`system.cron.unauthorized`).
  - `DisposableDomainSyncService` erzwingt `https://`-Feed-URLs, `5 MiB` Groessenlimit, `5 s` Timeout und bewahrt `manual`- sowie `builtin`-Eintraege.
- **Fail-Closed `/embed`-Framing:** `SecurityHeadersSubscriber` erlaubt `frame-ancestors 'self' <https-origins>` nur auf `/embed` (und `/embed/*`) und nur fuer syntaktisch gueltige `https://`-Origins aus `APP_EMBED_FRAME_ANCESTORS`. Ist die Variable leer, wird fail-closed `frame-ancestors 'none'` und `X-Frame-Options: DENY` gesetzt.
- **Entfernbare `LegacyCompat`-Funktion (`LegacyBoardHmacVerifier`):** Historische Vorstands-HMAC-Links (`GET /check?code=...&token=...`) sind standardmaessig deaktiviert (`APP_LEGACY_COMPAT_BOARD_HMAC_ENABLED=0`, leeres `APP_LEGACY_COMPAT_HMAC_SECRET`). Nur bei expliziter Aktivierung gewaehrt ein zeitkonstant verifizierter 64-Hex-HMAC-SHA256 Einblick in `PermitStaffCheckDetails` (im UI als `Legacy-Vorstandslink` markiert).

## Admin-Genehmigungsverwaltung, Zero-PII-Suche & Step-Up (Phase 3C)

- **Zero-PII-in-URL bei Schnellsuche & Listenfilter:**
  - `POST /permits/lookup` (`PermitLookupController`, CSRF `permit_lookup`) wertet Kennzeichen, Parzellennummern und Codes ausschliesslich aus dem `POST`-Body aus; in der Browser-URL stehen keinerlei Query-Parameter oder PII.
  - `POST /permits/search` (`AdminPermitController`, CSRF `permit_list_search`) speichert den freien PII-Suchbegriff unter dem Session-Schluessel `AdminPermitController::SESSION_SEARCH_KEY` (`_kga_permits_search`) und leitet per HTTP `303 See Other` auf `/permits` (ausschliesslich mit nicht-personenbezogenen Strukturfiltern) zurueck. Bei `clear=1` oder leerem Query wird der Session-Schluessel geloescht.
  - `PermitLookupService::resolveListSearchCriteria()` uebersetzt die Session-Suche in indizierte Abfragen (`plot_number`, `code`, `license_plate_blind_index`, `email_blind_index`); es findet **kein `SQL LIKE` auf verschluesselten Spalten** statt.
- **Blind-Index-Resync bei Bearbeitungen:** `PermitAdminService::update()` berechnet `license_plate_blind_index` und `email_blind_index` bei jedem Speichervorgang ueber `BlindIndexInterface::compute()` neu und speichert geaenderte Klartext-PII ueber `DoctrineFieldEncryptionListener`.
- **Step-Up-Durchsetzung fuer destruktive Aktionen:** `POST /permits/{id}/cancel` (`permits.suspend`, CSRF `permit_cancel_<id>`) und `POST /permits/{id}/anonymize` (`permits.manage`, CSRF `permit_anonymize_<id>`) rufen `StepUpGuardInterface::requireOrRedirect()` auf und leiten ohne gueltige Bestaetigung zu `/account/step-up` (mit Ruecksprungziel `/permits/{id}`) um.
- **DSGVO-Anonymisierung:** `PermitAdminService::anonymize()` ruft `PermitLifecyclePolicy::assertCanAnonymize()` und `PermitEntity::applyAnonymization()` auf (`is_anonymized = true`, `anonymized_at` UTC, echtes `NULL` auf allen 8 verschluesselten PII-Spalten, beiden Blind-Indizes und `plot_number`). Weitere Mutationen auf anonymisierten Genehmigungen werden domain-seitig gesperrt.
- **Nicht-PII-Audit-Ereignisse (`PermitAdminService`):** `permit.created_manual`, `permit.updated` (nur boolesche Flags `plate_changed`, `email_changed`, `plot_changed`), `permit.payment_updated` (`previous_status`, `new_status`, `paid_at_set`), `permit.suspended` (`has_reason: true`, kein Klartext-Sperrgrund), `permit.unsuspended`, `permit.archived`, `permit.cancelled`, `permit.anonymized` (`is_anonymized: true`).
- **Response-Header (`/permits*`):** `SecurityHeadersSubscriber` erzwingt fuer das Praefix `/permits` strikt `Cache-Control: no-store, private`, `Pragma: no-cache`, `X-Frame-Options: DENY` und `frame-ancestors 'none'`; `GET /permits/{id}/pdf` setzt zusaetzlich `X-Content-Type-Options: nosniff` und `Content-Disposition: inline`.

## Keine Nutzerdaten (PII) in URLs / Query-Parametern

Verbindliche Sicherheits- und Datenschutz-Invariante fuer alle bestehenden und kommenden oeffentlichen sowie internen Routen (insbesondere Phasen `3B`, `3C`, `4`, `5`, `6`):

1. **Keine PII in Query-Strings:** Personenbezogene Daten (Kennzeichen, Vor-/Nachnamen, E-Mail-Adressen, Telefonnummern, Firmennamen sowie Parzellen-Suchanfragen) duerfen **niemals** in URL-Query-Parametern uebertragen werden. Dadurch bleiben Browser-Historie, Webserver-Access-Logs, Reverse-Proxy-Logs und HTTP-`Referer`-Header frei von PII.
2. **CSRF-geschuetzte `POST`-Suche:** Schnellabfragen (`Kennzeichen <-> Parzelle`) und PII-Filter nutzen CSRF-geschuetztes `POST` (z. B. `POST`-Formular mit PRG-Session-Filterzustand oder `POST`-JSON-Endpunkt). In `GET`-URLs sind ausschliesslich nicht-personenbezogene Strukturfilter zulaessig (z. B. `lifecycle_state`, `payment_status`, `vehicle_type`, `page`).
3. **Einmalige Verifikations- und Magic-Link-Tokens:** Routen, die ein Token per Link entgegennehmen (z. B. `/verify`, Magic-Links), setzen zwingend `Referrer-Policy: no-referrer` und `Cache-Control: no-store, private` und leiten nach Auswertung sofort per HTTP `303 See Other` auf eine saubere, tokenfreie URL um.
4. **Explizite Ausnahmen & Header-Tokens:** Auf `GET /check?code=...` ist ausschliesslich der opake, zufaellige `PermitCode` erlaubt (Kompatibilitaet fuer gedruckte QR-Codes). Technische Tokens fuer Automatisierung und Deployment duerfen niemals in URLs stehen, sondern ausschliesslich in HTTP-Headern (`X-Cron-Token`, `X-Deploy-Token`).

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
  - **Abgrenzung `APP_ENV=dev`:** Ausschliesslich in der lokalen Entwicklungsumgebung (`kernel.environment === 'dev'`) lockert `SecurityHeadersSubscriber` die Direktiven fuer die Symfony Web Debug Toolbar und Vite HMR (`'unsafe-inline'`, `'unsafe-eval'`, `http://127.0.0.1:5173`, `ws://127.0.0.1:5173`). In `prod`, `test` und jedem Default bleiben alle Direktiven unveraendert strikt (fail-closed).
- **Framing:** `X-Frame-Options: DENY` (ausser wenn `/embed` eine gueltige `frame-ancestors`-Allowlist nutzt).
- **Weitere Header:**
  - `X-Content-Type-Options: nosniff`
  - `Referrer-Policy: strict-origin-when-cross-origin` (auf `/verify`, `/verify/*`, `/check`, `/check/*`, **`/history`**, **`/history/*`** und **`/api/cron/*`**: **`no-referrer`**)
  - `Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()`
- **`Cache-Control: no-store, private` + `Pragma: no-cache`** fuer sensible Praefixe:
  - `/login`, `/logout`, `/health`, `/verify`, `/check`, **`/history`**, `/permits`, `/permit`, **`/vouchers`**, **`/finance`**, **`/reports`**, `/checkout`, `/success`, `/forgot-password`, `/reset-password`, `/admin`, `/account`, **`/api`**, `/dashboard`, `/profile`, `/users`, `/roles`, `/avatars`, **`/system`**.

## Finanz-Sicherheit, CSV-Formula-Sanitization & Striktes CSP-SVG (Phase 5A)

- **CSV-Formula-Injection-Schutz (`CsvFormulaSanitizer`):** Vor dem Schreiben mit `fputcsv(..., ';', '"', '')` in `FinanceCsvExporter` wird **jede** Kopf- und Daten-Zelle durch `sanitizeRow()` gefuehrt. Prueft sowohl das erste Zeichen `$value[0]` als auch das erste Nicht-Whitespace-Zeichen nach `ltrim($value, " \t\r\n\v\0")` gegen `['=', '+', '-', '@', "\t", "\r", "\n"]` und stellt bei Treffern ein fuehrendes `'` voran (verhindert Formelausfuehrung in Excel/LibreOffice/Calc auch bei Leerzeichen-Padding).
- **CSV-Response-Header (`FinanceController::exportCsv()`):**
  - `Content-Type: text/csv; charset=UTF-8` (mit fuehrendem UTF-8-BOM `\xEF\xBB\xBF` fuer deutsche Tabellenkalkulationen und DATEV-Kompatibilitaet)
  - `Content-Disposition: attachment; filename="kga-finanzen-<JAHR>-<scope>.csv"`
  - `X-Content-Type-Options: nosniff`
  - `Cache-Control: no-store, private`
- **Datenschutz-Maskierung (`privacy.emails.view` & `privacy.finance.view`):**
  - Ohne `privacy.emails.view` werden E-Mail-Adressen sowohl in der `/finance`-Zahlungsliste als auch im CSV-Export ueber `EmailMasker::mask()` gekuerzt (`a***@example.test`). Anonymisierte Genehmigungen liefern `Anonymisiert`.
  - Ohne `privacy.finance.view` werden Summen/Betraege auf `/finance` als `***` maskiert, Diagramme ausgeblendet und `POST /finance/export/csv` fail-closed mit HTTP `403` abgelehnt.
- **Zero-PII GET-Filter auf `/finance`:** Die Query-Parameter `year`, `status` (`unpaid|overdue|paid|waived|all`) und `page` enthalten keinerlei personenbezogene Daten. Alle schreibenden Aktionen (`mark-paid`, `remind`, `reminders/send-due`, `export/csv`) nutzen ausschliesslich CSRF-geschuetztes `POST` (`finance_mark_paid_<id>`, `finance_remind_<id>`, `finance_reminders_send_due`, `finance_export_csv`).
- **Nicht-PII-Audit-Ereignisse (`finance.*`):**
  - `finance.payment_marked_paid` (`permit_id`, `permit_code`, `price_cents`, `paid_date_local`, `confirmation_email_sent`)
  - `finance.reminder_sent` (`permit_id`, `permit_code`, `overdue_level`, `force_manual`)
  - `finance.reminders_batch_sent` (`sent_count`, `skipped_count`)
  - `finance.csv_exported` (`year`, `scope`, `row_count`, `emails_masked`)
- **Option-A serverseitig gerenderte SVG-Diagramme (Strict CSP):** Die Monats- und Jahresbalkendiagramme in `templates/finance/index.html.twig` bestehen ausschliesslich aus semantischem `<svg>` mit `<title>`, `<desc>`, `<line>`, `<text>` und `<rect>`, gestylt ueber CSS-Klassen in `assets/styles/app.css`. Dadurch bleiben `script-src 'self'` und `style-src 'self'` unveraendert strikt - **0 `<script>`, 0 `<style>`, 0 Inline-`style=` und 0 `|raw`**.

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

## Gutschein-Einloesung, Anti-TOCTOU-Konkurrenzschutz & `/vouchers`-Sicherheit (Phase 4A)

- **Atomare Anti-TOCTOU-Architektur (MariaDB & SQLite Parity):**
  - **1. Atomarer Claim von `pending_permit_verifications`:** Innerhalb von `PublicPermitVerificationService::consumeVerification()` (`EntityManager::wrapInTransaction()`) wird die ausstehende Verifikationszeile atomar per DBAL geloescht und geprueft (`DELETE FROM pending_permit_verifications WHERE id = :id AND stage = :pendingStage AND expires_at > :nowUtc`, anschliessend `$this->entityManager->detach($verification)`). Nur wenn exakt `1` Zeile entfernt wurde (`(int) $claimedRows === 1`), faehrt die Transaktion fort - gleichzeitige Doppelklicks auf den Bestaetigungslink oder Race-Conditions beim Kurzcode-Absenden liefern sauber `null` statt doppelter Genehmigungen oder zweifacher Gutschein-Einloesung.
  - **2. Atomarer bedingter DBAL-`UPDATE` in `VoucherCheckoutAdapter::redeemAtomically()`:** Erzwingt eine aktive DBAL-Transaktion (`getTransactionNestingLevel() < 1` -> `\LogicException`), liest die Zeile frisch per DBAL (um veralteten ORM-Identity-Map-Zustand auszuschliessen), bewertet den Snapshot mit `VoucherDiscountCalculator::evaluate()` und fuehrt dann ein einzelnes atomares Statement aus:

    ```sql
    UPDATE vouchers
    SET used_count = used_count + 1, updated_at = :now
    WHERE id = :id
      AND is_active = 1
      AND (max_uses IS NULL OR used_count < max_uses)
      AND (valid_from IS NULL OR valid_from <= :today)
      AND (valid_until IS NULL OR valid_until >= :today)
      AND (allowed_template_key IS NULL OR allowed_template_key = :templateKey)
    ```

    Liefert `affectedRows !== 1`, wird `VoucherRedemptionException('...', 'atomic_claim_failed')` geworfen und die gesamte Transaktion (inkl. Verifikations-Claim) zurueckgerollt.
  - **3. Datenbankseitiger Duplikatschutz:** Das Einfuegen in `voucher_redemptions` ist durch `UNIQUE INDEX uniq_vr_permit_id (permit_id)` abgesichert; ein `UniqueConstraintViolationException` wird auf `VoucherRedemptionException(..., 'duplicate_permit_redemption')` abgebildet.
- **Zero-PII-in-URL Checkout-Vorschau:** `POST /api/permit/price-preview` nimmt `voucher_code` ausschliesslich im `POST`-Body entgegen (CSRF `permit_api`, Rate-Limiter `permit_api` 60/1 min, `no-store`). Bei `/verify` fuehrt eine nachtraegliche `VoucherRedemptionException` bei `GET` zu einer Flash-Fehlermeldung + `303`-Redirect auf `/verify` und bei `POST` zu HTTP `409 Conflict`.
- **Step-Up-Schutz & CSRF auf `/vouchers*`:** `AdminVoucherController` schuetzt alle Aktionen mit `#[IsGranted(...)]` und aktionsspezifischen CSRF-Tokens (`voucher_create`, `voucher_edit_<id>`, `voucher_toggle_<id>`, `voucher_delete_<id>`). `POST /vouchers/{id}/delete` erzwingt zusaetzlich `StepUpGuardInterface::requireOrRedirect()`.
- **Nicht-PII-Audit-Ereignisse:**
  - `VoucherAdminService`: `voucher.created`, `voucher.batch_created`, `voucher.updated`, `voucher.toggled`, `voucher.deleted` (enthalten nur Code, Typ, Wert, Limits, Vorlage, Status und Zaehler - keinerlei Antragsteller-PII).
  - `PublicPermitVerificationService`: `voucher.redeemed` und `voucher.redemption_failed` (inkl. `error_code`, `template_key` bzw. `permit_code`, `discount_cents`, `final_price_cents`). `permit.created_public` protokolliert ergaenzend `voucher_code` und `discount_cents`.
- **Header-Schutz:** `'/vouchers'` ist in `SecurityHeadersSubscriber::requiresNoStoreCache()` aufgenommen (`Cache-Control: no-store, private`, `Pragma: no-cache`, `X-Frame-Options: DENY`, `frame-ancestors 'none'`).

## Self-Service-Magic-Link-Portal `/history` (Phase 4B)

Alle Sicherheitsinvarianten fuer den passwortlosen Paechter-Verlauf (`PermitHistoryController`, `PermitHistoryService`, `HistoryAccessTokenRepository`):

- **Strikte Anti-Enumeration auf `POST /history`:**
  - Unabhaengig davon, ob zu einer E-Mail-Adresse nicht anonymisierte Genehmigungen vorliegen, werden identischer IP-Rate-Limit-Verbrauch (`history_request`: `sliding_window`, `limit: 5`, `interval: '15 minutes'`, SHA-256-gehashter IP-Schluessel), identischer HTTP-`303 See Other`-Redirect auf `/history?sent=1` und identischer Hinweis (`PermitHistoryController::GENERIC_SENT_MESSAGE`) ausgespielt.
  - Honeypot (`hp_contact_website`) wird still mit `303 /history?sent=1` verworfen; signiertes Min-Submit-Time-Token (`_bot_token` via `BotProtectionPolicy`) liefert bei Verstoss HTTP `422`.
  - E-Mails werden ausschliesslich versendet, wenn `findDistinctEmailBlindIndexesForNonAnonymized()` mindestens einen Treffer liefert (0 PII-Entschluesselung bei der Vorpruefung).
- **Atomarer Einmal-Token-Verbrauch & Rate-Limit auf `GET /history/access`:**
  - IP-Rate-Limiter `history_access` (`sliding_window`, `limit: 15`, `interval: '15 minutes'`, SHA-256-gehashte IP).
  - Vor dem Erzeugen neuer Tokens bereinigt `PermitHistoryService::requestMagicLink()` abgelaufene Eintraege (`deleteExpired()`).
  - `HistoryAccessTokenRepository::consumeAtomically()` nutzt einen bedingten DBAL-`UPDATE` (`WHERE token_hash = :tokenHash AND consumed_at IS NULL AND expires_at > :nowUtc`) und akzeptiert das Token nur bei exakt `(int) $affectedRows === 1` (schuetzt gegen Doppelklicks und Race-Conditions auf MariaDB und SQLite).
  - Im Fehlerfall (ungueltiges Format, unbekannt, abgelaufen oder bereits verbraucht) erfolgt `303 See Other` auf `/history` mit Flash-Meldung.
- **Zero-Token / Zero-PII in URLs & kurzlebiger Session-Grant:**
  - `GET /history/access?token=...` erzwingt `Referrer-Policy: no-referrer` sowie `Cache-Control: no-store, private` (`Pragma: no-cache`), migriert die Sitzung (`$session->migrate(true)`), speichert den kurzlebigen Grant (`_kga_history_email_blind_indexes`, `_kga_history_expires_at` via `ClockInterface` und `APP_HISTORY_SESSION_TTL_SECONDS=1800`) und leitet sofort per HTTP `303 See Other` auf die tokenfreie URL `/history/overview` um.
  - `resolveActiveSessionBlindIndexes()` arbeitet fail-closed: fehlen Schluessel, ist der Grant abgelaufen oder die Liste leer, wird die Sitzung bereinigt (`clearSession()`) und `null` zurueckgegeben.
  - Auf `/history/overview` laeuft `PermitCheckEvaluator` strikt mit `$includeStaffDetails = false`, sodass `suspensionReason` und `internalComment` niemals ausgeliefert werden.
- **Fail-Closed IDOR-Schutz auf `GET /history/pdf/{id}` & `POST /history/logout`:**
  - Ohne aktive History-Session oder bei fehlendem/fremdem Permit antwortet `GET /history/pdf/{id}` fail-closed mit HTTP `403`, `Content-Type: text/plain; charset=UTF-8`, `X-Content-Type-Options: nosniff` und `Cache-Control: no-store, private` (plus globalem `Referrer-Policy: no-referrer` und `X-Frame-Options: DENY`).
  - `PermitHistoryService::assertAuthorizedPermitOwnership()` prueft `sessionBlindIndexes !== []`, `!$permit->isAnonymized()`, nicht-leeren `emailBlindIndex` und zeitkonstanten Vergleich per `hash_equals()`.
  - `POST /history/logout` prueft CSRF (`history_logout`; ungueltig -> HTTP `403` mit `nosniff` + `no-store, private`), entfernt die History-Session-Schluessel und leitet per `303 See Other` auf `/history` um.
- **Nicht-PII-Audit-Ereignisse (`AuditActor::anonymous()`):**
  - `history.link_sent` (`target_type: history_access`, `target_id: tokenId`, `context: {ttl_minutes}`),
  - `history.access_granted` (`context: {ttl_seconds}`),
  - `history.access_denied` (`context: {reason}`: `invalid_format` oder `invalid_or_expired_or_consumed`),
  - `history.pdf_downloaded` (`target_type: permit`, `target_id: permitId`, `context: {permit_code}`),
  - `history.logout` (`context: {}`).
  - Weder rohe Tokens noch E-Mail-Adressen oder andere Klartext-PII landen in `audit_logs`.
- **Firewall-Freigabe:** `^/history(/|$)` ist in `config/packages/security.yaml` als `PUBLIC_ACCESS` konfiguriert; die Autorisierung erfolgt strikt ueber den Session-Grant und die Ownership-Pruefung.

## Zero-SSTI & Zero-Header-Injection E-Mail-Vorlagen & Cron-Zahlungserinnerungen (Phase 5B)

### Zero-SSTI & Zero-Header-Injection E-Mail-Template-Engine (`EmailTemplateRenderer`)

- **Kein Twig-`createTemplate()` / kein Code-Parsing:** Benutzerdefinierte E-Mail-Vorlagen aus der Datenbank (`email_templates`) werden **niemals** von Twig kompiliert oder ausgefuehrt. Die Ersetzung erfolgt ausschliesslich ueber reines PHP **Single-Pass-`strtr()`** (`EmailTemplateRenderer::render()`), sodass ein von Antragstellern gelieferter Platzhalterwert wie `{{other_key}}` **niemals rekursiv oder doppelt expandiert** wird.
- **Strikte Whitelist-Validierung (`EmailTemplateRenderer::validate()`):**
  - Erlaubt ausschliesslich exakte `{{name}}`-Platzhalter aus der jeweiligen `EmailTemplateDefinition` (keine Leerzeichen wie `{{ name }}`, keine Ausdruecke wie `{{ 7*7 }}`).
  - Weist Twig-Steuerzeichen (`{%`, `%}`, `{#`, `#}`) explizit mit `EmailTemplateDomainException` (HTTP `422`) ab.
  - Weist verschachtelte oder unvollstaendige Klammern (`{{{`, `}}}`, uebrig gebliebene `{{` oder `}}`) explizit ab.
- **Zero-Header-Injection & Laengenlimits:**
  - Betreffzeilen duerfen kein `\r`, `\n` oder `\0` enthalten (`validate()` lehnt ab; `render()` entfernt `\r`, `\n`, `\0` zusaetzlich als Defense-in-Depth).
  - Textkoerper lehnen `\0` ab und normalisieren `\r\n`/`\r` auf `\n`.
  - Strikte UTF-8-Zeichenlimits: `MAX_SUBJECT_LENGTH = 200`, `MAX_BODY_LENGTH = 10000`.
- **Semantischer Auto-Escaped-Wrapper (`templates/emails/rendered_template.html.twig`):**
  - Alle vier ausgehenden transaktionalen E-Mails werden ueber dieses eine minimale HTML-Wrapper-Template gerendert (`0 |raw`, `0 <style>`, `0 Inline-style=`). Eingegebenes HTML in Vorlagen oder Platzhalterwerten wird von Twig automatisch escaped.
- **Admin-Sicherheit & Nicht-PII-Audit (`EmailTemplateController`, `EmailTemplateAdminService`):**
  - Klassenweites `#[IsGranted('system.settings.manage')]`, eigene CSRF-Tokens pro Vorlage (`email_template_edit_<key>`, `email_template_reset_<key>`), Vorschau als nicht-persistierender `POST` (`intent=preview`).
  - Nicht-PII-Audit-Events: `system.email_template.updated` (`template_key`) und `system.email_template.reset` (`template_key`, `was_customized`).

### Fail-Closed Cron-Endpunkt `POST /api/cron/payment-reminders` (`PaymentRemindersCronController`)

- **Firewall & Rate-Limit:** `^/api/cron/payment-reminders$` ist in `config/packages/security.yaml` auf `PUBLIC_ACCESS` gesetzt; der Rate-Limiter `cron_payment_reminders` begrenzt auf `10 / 15 minutes` (`sliding_window`, SHA-256-gehashte Client-IP). `GET` wird mit HTTP `405` abgewiesen.
- **Fail-Closed Token-Pruefung:**
  - Verlangt `APP_CRON_TOKEN` mit mindestens `16` Zeichen (`MIN_CRON_TOKEN_LENGTH = 16`); leer oder zu kurz -> HTTP `403 cron_not_configured`.
  - Lehnt **jede** Anfrage mit URL-Query-Parametern (`$request->query->count() > 0`) pauschal mit HTTP `403` ab und auditiert `system.cron.unauthorized` (`reason_code: query_params_forbidden`).
  - Akzeptiert das Geheimnis ausschliesslich im HTTP-Header `X-Cron-Token` und vergleicht zeitkonstant via `hash_equals()` (Fehler -> HTTP `403` + `system.cron.unauthorized`, `reason_code: invalid_header_token`).
- **Response-Header (`/api/cron/`):** `SecurityHeadersSubscriber` erzwingt auf allen `/api/cron/`-Pfaden `Cache-Control: no-store, private`, `Pragma: no-cache`, `Referrer-Policy: no-referrer` und `X-Frame-Options: DENY`.
- **Audit-Akteur & Datenschutz:** Ausfuehrungen ueber HTTP laufen mit `AuditActor::systemCron('http_cron')`, CLI-Laeufe mit `AuditActor::systemCron('cli')` (`AuditActorType::SYSTEM_CRON`, **0 Klartext-PII** im Audit-Log).

## Ausblick (Folgephasen)

- **Folgephasen (Audit-Erweiterungen):** Zukuenftige Fach-Slices (`Voucher`, `Finance`, `Reporting`) nutzen denselben `AuditLoggerInterface`-Port ohne weitere Infrastruktur-Aenderungen.
