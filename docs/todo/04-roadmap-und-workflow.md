# 04 - Roadmap & 3-Teile-Workflow

## Phasen-Roadmap (`0B` bis `8`)

| Phase | Titel                                         | Schwerpunkt                                                                                      | Status        |
| ----- | --------------------------------------------- | ------------------------------------------------------------------------------------------------ | ------------- |
| `0A`  | Legacy-Audit & Bestands-Inventur              | Read-Only-Inventur (`00-legacy-audit.md`)                                                        | Abgeschlossen |
| `0B`  | Bootstrap & Tooling-Alignment                 | Symfony-7.4-Skelett, Slices, Deptrac, Tokens, UI-Utilities, Guard-Tests, CI/Release              | Aktiv         |
| `1`   | Identity, Security, MFA & App-Shell           | `users`, `roles` (`$2y$12$`), Symfony Security, Voter, TOTP/Passkeys, Step-Up, Layout            | Geplant       |
| `2`   | SharedKernel, Crypto & Anti-Bot-Kern          | AES-256-GCM ohne Praefix-Bypass, Blind-Index, Anti-Bot/Anti-Fakemail-Layer                       | Geplant       |
| `3`   | Permit-Domain, Public Flow & `/embed`         | `Permit`-Aggregat, Oeffnungs-/Ruhezeiten, Feiertage, `/`, `/embed`, `/verify`, `/check?code=...` | Geplant       |
| `4`   | Voucher-Slice                                 | `Voucher`-Aggregat, Rabatte, pessimistisches Locking, Admin-Verwaltung & Archiv                  | Geplant       |
| `5`   | Finance-Slice                                 | Ueberweisung, Bank-CSV-Import (+ Legacy-6-Char-Flag), PayPal v2, autorisierter SEPA-EPC-QR       | Geplant       |
| `6`   | Reporting, System, Mail & Admin-Dashboard     | Dompdf-A4-PDF, QR, Mail-Queue, Cron-CLI, Audit-Log, AES-256-Backups, `/history`, Rechtstexte     | Geplant       |
| `7`   | Legacy-Cutover-Importer (`app:legacy:import`) | Idempotenter `--dry-run`/`--execute`-Import aus v0.83.4 inkl. Verifikation                       | Geplant       |
| `8`   | Pre-1.0-Haertung & Release-Abnahme            | Adversarial Audit, `composer check-release -- --audit`, FTPS-Dry-Run, Cutover-Runbook            | Geplant       |

## Verbindlicher 3-Teile-Workflow pro Phase

1. **Teil 1 - Read-Only-Briefing:** Analyse und exakte Zeilen-/Test-Referenzen nach `.cache/antigravity/<phase>-briefing.md`.
2. **Teil 2 - Implementierung & Fast-Gate:** Nur Code, Migrationen und Tests aendern (`composer test-single`, `composer fix`, `composer check-fast` 17/17 OK); anschliessend fuehrt der Entwickler lokal `composer verify-phase` aus.
3. **Teil 3 - Diff-basierter Doku-Sync:** Aktualisierung von `docs/` anhand `git diff --cached` und Pruefung mit `npm run chk:biome`.
