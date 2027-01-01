# Phase 1 - Identity, Security, MFA & App-Shell

**Status:** In Arbeit (1A abgeschlossen, 1B offen)

## Checkliste

- [x] **1A:** Identity Core, Roles + Direct User Permissions, Symfony Security, Variant-A App-Shell & Mutation/OPcache Fix
- [ ] **1B:** AES-256-GCM Secret Encryption, MFA TOTP/Passkeys (mandatory for Superadmin/Admin, optional for staff), Step-Up Confirmation & Idle-Timeout with Multi-Tab Logout

## Umsetzungsprotokoll (append-only)

### Phase 1A (Identity Core, RBAC, Security, Variant-A Shell & Tooling)

- **Datenbank & Migration:** Migration `migrations/Version20261231190000.php` erstellt die Tabellen `roles` und `users` idempotent fuer MariaDB 10.4+ (`InnoDB`, `utf8mb4_unicode_ci`, `JSON`, `TINYINT(1)`) und SQLite (`CLOB`, `BOOLEAN`) ohne SQL-`DEFAULT` auf `JSON`/`CLOB`-Spalten, mit `UNIQUE INDEX uniq_users_username_normalized` sowie FK `fk_users_role` (`ON DELETE RESTRICT`).
- **Domain (`src/Identity/Domain/`):** Frameworkfreie Implementierung von `PermissionCatalog` (49 kanonische Schluessel in 9 Gruppen + 4 Systemrollen `role_admin`, `role_finance`, `role_support`, `role_inspector`), `PermissionDefinition`, `EffectivePermissions` (additive Vereinigung `rolle.permissions U user.direct_permissions`, expliziter Ausschluss von `system.audit.view_superadmin` aus Wildcard `*` und `system.manage`), `AccessPolicy` (Passwort >= 12 Zeichen, Anti-Lockout, Schutz des letzten Superadmins, Anti-Privilege-Escalation), `Username`, `RoleId` und `IdentityInvariantException`.
- **Security & Sitzungsintegritaet:** `config/packages/security.yaml` (`auto` Password-Hasher mit transparentem `$2y$12$`-bcrypt-Upgrade via `StaffUserProvider::upgradePassword()`, `login_throttling` 5 Versuche / 15 Minuten, CSRF-geschuetzter Login & POST-Logout, fail-closed `ROLE_USER`-Default), `StaffUserChecker`, `PermissionVoter`, `SessionIntegritySubscriber` (HMAC-SHA256-Passwort-Hash-Fingerprint `_kga_pwd_fp`, Invalidierung deaktivierter Konten, `must_change_password`-Redirect-Allowlist) sowie `no-store`-Erweiterung in `SecurityHeadersSubscriber` fuer `/dashboard`, `/profile`, `/users`, `/roles`, `/avatars`.
- **Controller, Avatare & CLI:** `LoginController`, `LogoutController`, `DashboardController`, `ProfileController`, `UserController`, `RoleController`, `AvatarController`, `AvatarStorageService` (GD-Validierung, SVG-Block, Center-Crop auf `256 x 256` WebP/PNG unter `var/uploads/avatars/`) sowie `app:identity:bootstrap-superadmin` (`BootstrapSuperadminCommand`).
- **Frontend & Variante-A-Shell:** `templates/layout/app.html.twig`, `templates/identity/{login,dashboard,profile,users,roles}.html.twig`, Partials `_flashes.html.twig` und `_info_tip.html.twig`, CSS-Erweiterung in `assets/styles/app.css` sowie TypeScript-Module `assets/ui/{app-shell,theme-switcher,password-toggle,info-tip}.ts` (plus `table-row-dialogs.ts`, `unsaved-changes.ts`, `section-tabs.ts` in `assets/app.ts`).
- **Tests & Windows OPcache/Infection Fix:** `scripts/test-mutation.php` (runner fuer `composer test-mutation` / `test-mutation-diff`), `bin/phpunit` (`-d opcache.enable_cli=0` bei `INFECTION=1`), `--do-not-cache-result` in `infection.json5`, `scripts/e2e-bootstrap.php` (`admin` + `inspector`), `scripts/test-mariadb.php` erweitert um `Phase1AWorkflowTest`, sowie Unit-/Functional-/Frontend-/E2E-Tests (`tests/Unit/Identity/Domain/*`, `Phase1AWorkflowTest`, `NPlusOneQueryGuardTest`, `SecurityHardeningTest`, `app-shell.test.ts`).
- **Dokumentation:** Benutzerhandbuecher (`01`, `02`), `docs/rollen-und-berechtigungsgruppen.md`, Entwicklerdoku (`01`, `03`, `04`, `05`), `docs/url-uebersicht.md`, `docs/README.md` sowie `docs/todo/{00,04}` und `phase-01.md` abgeglichen.
