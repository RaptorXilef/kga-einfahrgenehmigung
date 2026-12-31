# Terminal-Regeln (Allow / Deny)

Grundsaetze fuer reproduzierbare und sichere Terminal-Befehle im Repository `kga-einfahrgenehmigung_v2`:

- Immer **genau ein Befehl pro Aufruf** (keine Verkettung mit `;`, `&&`, `||` oder `|`).
- Keine Schreibzugriffe ausserhalb von `C:\xampp\htdocs\kga-einfahrgenehmigung_v2` (Legacy-Ordner `kga-einfahrgenehmigung` und `masterprompts` sind strikt Read-Only).
- Keine destruktiven Git-Befehle (`git reset --hard`, `git push --force`, `git clean -fdx`) ohne ausdrueckliche Freigabe.

## Erlaubte Standard-Befehle (Allow)

- `composer install --no-interaction`
- `composer fix`, `composer fix -- --no-rector`, `composer fix-all`
- `composer check-fast`, `composer check-all`, `composer check-all -- --audit`, `composer check-release`
- `composer verify-phase`, `composer verify-phase -- --with-mariadb`, `composer verify-phase -- --with-mutation`, `composer verify-phase -- --skip-e2e`
- `composer test`, `composer test-single <pfad>`, `composer test-mariadb`, `composer test-coverage-domain`, `composer test-mutation`, `composer test-mutation-diff`
- `composer analyse`, `composer deptrac`, `composer cs-check`, `composer rector-check`, `composer twig-cs-check`, `composer lint-yaml`, `composer lint-twig`, `composer lint-container`, `composer check-deps`, `composer check-css-tokens`, `composer check-htaccess`, `composer check-secrets`
- `composer db-migrate`, `composer db-migrate-dry-run`, `composer db-migrate-status`, `composer cache-clear`
- `npm install`, `npm ci`, `npm run build`, `npm run chk:biome`, `npm run fix:biome`, `npm run typecheck`, `npm run test:unit`, `npm run chk:unused`, `npm run test:e2e`
- `git status --short`, `git diff`, `git diff --cached`, `git log -n 10 --oneline`

## Verbotene Befehle (Deny)

- Befehlsverkettungen mit `;`, `&&`, `||`, `|`
- Direkte `DROP DATABASE` / `TRUNCATE` gegen Produktiv- oder Nicht-`_tests`-Datenbanken
- Ueberschreiben von `.env.local`, `.env.test.local` oder `.env.prod.local`
