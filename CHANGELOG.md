# Changelog

## [0.83.4](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.83.3...v0.83.4) (2026-11-30)

### 🐛 Bug Fixes

* **deps:** Resolve npm audit vulnerabilities and migrate Stylelint logical properties rule ([fd65066](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/fd650660924895d00763c85d39fc5732d4ceb56b))

### 🧹 Chore / Maintenance

* **deps-dev:** bump undici ([1d8e3bd](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/1d8e3bd479a33dbfdb162314618ed1e82ef79e08))
* **deps:** bump follow-redirects ([0de98e7](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/0de98e780d88588e615ddbb3640ef4c2d57c0d51))
* **deps:** bump the npm_and_yarn group across 1 directory with 2 updates ([1222a32](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/1222a3231417fd1f26ae8e6318d1511340d2f2a2))

## [0.83.3](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.83.2...v0.83.3) (2026-11-29)

### 🐛 Bug Fixes

* **rector:** Remove duplicate rule registration and enable codingStyle set ([647330d](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/647330d1437828b6c3a6aa12382e69733921d0a1))

### ⚙️ Refactoring

* **rector:** Migrate configuration to modern Rector 2.4 fluent builder syntax ([a9c424f](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/a9c424fcfb4b5b1f48f1c838401d75b7f8207c0e))

### 💎 Styling

* **codebase:** Apply automated Rector coding style improvements across 111 files ([e74603b](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/e74603b6b16244c1400f4f158273137697b83be5))

### 🧹 Chore / Maintenance

* **deps:** bump shivammathur/setup-php from 2.37.2 to 2.40.0 ([8bc3a9f](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/8bc3a9f002e0e436de8d8e0c51baef9dfee6cf02))

## [0.83.2](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.83.1...v0.83.2) (2026-10-22)

### 📚 Dokumentation

* **release:** Add user-facing release notes for v0.82.1, v0.83.1, and v0.83.2 ([df9e160](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/df9e1602db81304623853ebed4f9fe613fac7d25))

## [0.83.1](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.83.0...v0.83.1) (2026-10-16)

### 🐛 Bug Fixes

* **domain:** Resolve validation type mismatch and formatting regex conflicts ([628b59c](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/628b59c26ee2e09eee7d28b7a75eaca00c483e8c))
* **domain:** Synchronize license plate search algorithms with \p{L} unicode standard ([ee26a97](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/ee26a973ea066798a97abb2d1ff4641cba2c36fb))
* **frontend:** Ensure default string for optional license plates in JS formatter ([7c6c37f](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/7c6c37f810002d9799712b4c1b1e6f4ef45934dc))
* **tests:** Align PermitSubmitRequest exception messages and expand plate datasets ([b1a665f](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/b1a665fc47bf39e0a6a9d19ba919defdb54cce33))

## [0.83.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.82.1...v0.83.0) (2026-10-16)

### 🚀 Features

* **domain:** Restore intelligent license plate formatting and validation ([dfc3667](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/dfc36679e697611816c284a4c865b7c8a46399fc))

### 🐛 Bug Fixes

* **domain:** Enforce plausible license plates and make it optional for Sharing/LKW ([cae148c](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/cae148ce7caf6421b3c812f84791fe5600f1651f))
* **domain:** Enforce strict Eurasian license plate validation ([2e5df51](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/2e5df51c63607541d860551abb97ea530428a6d0))
* **domain:** Resolve trait typo and add international license plate support ([0d74e32](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/0d74e32253f9c99927f6dee3185a3ad1c78af531))

## [0.82.1](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.82.0...v0.82.1) (2026-10-16)

### 🔒 Security

* **htaccess:** Prevent IP spoofing and harden directory access rules ([b0d5e7f](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/b0d5e7f7fd9ea96ca3e9dac37ef8e076f811b8eb))

### 🧹 Chore / Maintenance

* **ci:** Add security type to commitlint configuration ([58d289e](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/58d289e23bef03acac2dffbf2d1df6d171d7abec))
* **release:** Add security commit type to release-it configuration ([a5b638f](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/a5b638f9be2853bfd2a70f910751d46071ebbe61))

## [0.82.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.81.3...v0.82.0) (2026-10-13)

### 🚀 Features

* **tests:** Implement test suite for Presenters and Infrastructure Adapters ([fb59a2a](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/fb59a2af1dbff7c2f0143fdca076668a16f6e5ca))

### 🐛 Bug Fixes

* Behebe Datums-Grenzwerte und schärfe Test-Suite via Mutation Testing ([ab5ca78](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/ab5ca784607274f896727c259a0f25e7d6fe800c))
* **core:** Correct payment deadline logic and apply automated Rector improvements ([5895c03](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/5895c03b28456fcdbaca855adc9750ec87d2d6f6))
* **domain:** Correct payment deadline calculation bug and resolve test failures ([9c24f9d](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/9c24f9d2f7ab8ece9a1603596df5b0e06fe56afb))
* **domain:** Revert payment due date logic and correct test expectations ([59db422](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/59db422ca819b79b708f1790d404fd09c3c0bba0))
* **tests:** Resolve ArgumentCountErrors and assertion mismatch in infrastructure tests ([b3c85f4](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/b3c85f41e55fa377e496c2c40b6a0606d93c9a76))
* **tests:** Resolve error_log bleeding in AuthServiceTest and remove unused import ([899648b](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/899648b0234632c1b7514a0895a7655f93e7c629))
* **tests:** Resolve Fatal Error and Path Casing Bug in ActionRegistryTest ([20389b3](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/20389b3586b049d7acc0621c0ff64e356e22cee7))
* **tests:** Resolve final class mock violations and fatal redeclaration errors ([fbdc7a4](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/fbdc7a4267afa22a8e040345254fd58a3755ff21))
* **tests:** Resolve final class mock violations and suppress unexpected CLI output ([f9c5617](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/f9c56174f9b65028d700f06f27b0d0cfa1547902))
* **tests:** Resolve FrontendControllerTest missing imports and ActionRegistry mismatch ([9d90ccb](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/9d90ccb2689a29a01799f3ec573beb93c30009f4))
* **tests:** Resolve iniSet deprecation and PHPUnit stub immutability traps ([975bb81](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/975bb8195ae8c05e161fa6796f5b629c4dc2b09c))
* **tests:** Resolve mock constraints, stub immutability, and missing dependencies ([e62258b](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/e62258b7a1fd93a84195b1c38af53524d6ef580b))
* **tests:** Resolve namespace mismatches, final class mocking, and suppress CLI output ([237ce04](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/237ce0493cdea0ebf654eb4e3ef1db967100d4c7))
* **tests:** Resolve path normalization bugs in infrastructure tests ([65179e1](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/65179e16da9c2197a0cae6b6e79caac07a22b343))
* **tests:** Resolve path resolution failures in infrastructure tests ([b831c3b](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/b831c3bc41823a1b5fbf066da3be23cca8083b44))
* **tests:** Resolve Rector conflicts, PHPUnit strict output checks, and mock constraints ([d9c28c1](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/d9c28c147f5a5e84af2a142275670f9eaccdcdad))
* **tests:** Resolve remaining PHPUnit deprecations and notices regarding test doubles ([52a222b](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/52a222be06189ebbe0704437df60ce9428f61ec6))
* **tests:** Resolve syntax errors, type mismatches, and stubbing issues in unit tests ([870b579](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/870b579f046022e6c8de87eb5bfa1c166f3906da))
* **tests:** Resolve SystemInfoService getAllReleaseNotes missing items array assertion ([0d82346](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/0d82346f34c6f784d1f03ed0120ca75430c95ea7))
* **tests:** Resolve trait coverage and native file I/O warnings ([1a35d91](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/1a35d915936f414ef114c5f5abf112109ee18ee5))
* **tests:** Resolve undefined array key warnings in ProcessBankImportHandlerTest ([5df9330](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/5df93301a63c8ebcd8d1a9380f3bdfb8b7954865))

### ⚙️ Refactoring

* **core:** Replace isset with null coalescing in ServerRequest to kill final mutant ([70af3a9](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/70af3a982db992c5c9f25394eb8c4160603208c7))

### 🧪 Tests

* **Application:** Add missing middleware tests for 100% coverage ([fe6c19b](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/fe6c19b58225069386640aa8d04da444a1933d6a))
* **Application:** Fix Final-Class Mocking and add extensive coverage for Session & Routing ([506f4ce](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/506f4ce737724d0f32c8664877ab30fad3d6e541))
* **Application:** Fix Final-Class Mocking and add extensive coverage for Session & Routing ([fade146](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/fade1462765bd44f4e9fb85b84e3b620b97d469b))
* **Application:** Fix SystemMaintenanceMiddleware test and add missing middleware tests ([67451df](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/67451dff76c17e18c1724f9db974a1123aee8156))
* **application:** Implement Phase 3 HTTP-Kernel and Middleware test suite ([447942f](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/447942f274f0ee14feb929085e30d7180ce424f3))
* **Application:** Refactor CronAuthMiddleware and fix skipped test to achieve 100% coverage ([782b096](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/782b096b2851fc975e385865d8356016d9b7949d))
* **domain:** Expand coverage to Permit, Identity, and System Domain models ([d279583](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/d279583a5ff77c0f581bded55d3dbbec33223fd2))
* **domain:** Expand coverage to Permit, Identity, and System Domain models ([6f10020](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/6f100201ee17705b96e9b2ba36499e347b1305f6))
* **finance:** Implement unit tests for Finance and System Handlers ([63bcdbd](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/63bcdbd06726ae7310806dcf842871603a594cdd))
* fixes with rector ([862be06](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/862be06b4b456af2fdea4c8bedc399e2c210dd6b))
* **identity:** Fix CreateUserHandlerTest and HistoryRequestLinkRequestTest, ([15f85c7](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/15f85c702495f2f2a084cdc83f97f78584244647))
* **identity:** Implement Identity Handlers and Request Validation tests ([4172117](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/4172117a9f1724f6a3f49ecac9ea0ba178058bc7))
* **identity:** Implement unit tests for Identity authentication use-cases ([0d1610c](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/0d1610c785b2b9975b47a4f3e6c75097fdcbf141))
* **infrastructure:** Implement Phase 6 core infrastructure and session management tests ([564f05e](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/564f05ea23856881ebd7cc12b3152b29332260fa))
* **permit:** Implement unit tests for Permit Handlers and Holiday Service ([ad80f6a](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/ad80f6af63fa517b39ed76edf32d792918d1c6d4))
* **quality:** Fix float precision in PriceTest and modernize data providers ([478536a](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/478536ac05c5ecade65478c634c8e538aa2f4159))
* **quality:** Kill 12 escaped Infection mutants to achieve 100% MSI ([bf623d7](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/bf623d7ca4a9aa88fb77b3c7ecb1f9afb6dba713))
* **shared-kernel:** Complete coverage for existing unit tests and add SharedKernel test suite ([d1986fe](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/d1986fed1cf3afffb7b9fcc968245ee20b6f44c7))
* **shared-kernel:** Complete coverage for existing unit tests and add SharedKernel test suite ([c2a976c](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/c2a976c68addb4771b04b826129d23c339565810))

### 🧹 Chore / Maintenance

* **deps:** bump actions/setup-node from 7.0.0 to 7.1.0 ([6da6120](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/6da61206421372c81bac002f39e94421495510a7))

## [0.81.3](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.81.2...v0.81.3) (2026-10-06)

### 🐛 Bug Fixes

* **tests:** Correct TestCase binding and enforce mutation target namespace ([c3a64ee](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/c3a64ee21d2f0b5aaf9007fa84dbf89518ae03a3))
* **tests:** enforce xdebug coverage mode for pest child processes on windows ([9244715](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/9244715f7dbd71f93437e788dd01f16de86320d2))
* **tests:** Prevent PHP-CS-Fixer from prefixing Pest functions & deploy robust mutation testing ([190c3d9](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/190c3d9444409fa3790684b6b60c65873fd677b0))
* **tests:** remove redundant use statements and implement domain logic tests ([05ef380](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/05ef3807ce01fc2a80b2aae8ce36b7763e0e0dde))
* **tests:** remove xdebug ini directive from phpunit config ([3e3a2bd](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/3e3a2bd19138ebb6722c30ae4f465442c2b4dbca))
* **tests:** resolve zero mutations issue by passing xdebug mode to subprocesses ([013021c](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/013021c60debefbf0e6ea2960e888ba6543ac5ac))

### ⚙️ Refactoring

* **tests:** Clean up global function calls and resolve Pest plugin compatibility ([443966a](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/443966ade4a104f678022b94a1dc87dae72dfa0c))
* **tests:** Make the architectural decision to drop Pest in favor of native PHPUnit & Infection ([0d5ec06](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/0d5ec067ad8583f66732794a44fef8b4b682b459))

### 🧪 Tests

* **application:** fix final class mocking errors by using state-based session testing ([df289bb](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/df289bb2cd1289951027cce2cf51ee56927e02db))
* **application:** implement phase 3 use-case handler tests with mocked infrastructure ([e59c0a5](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/e59c0a5341970db4ec04b120f942da6d5c4f34ca))
* **application:** resolve mock notices and implement phase 4 middleware tests ([1947e17](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/1947e172c4fbb61ac387b5faa07882f4957f9a41))
* Finalisiere PHPUnit Migration & maximiere Performance mit PCOV ([88a5709](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/88a57097bc8675e102de2b33551258aee0610b8e))
* **shared-kernel:** remove example test and complete value object test suite ([91a8a24](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/91a8a24169d653dcdb1e19a4d6515fd152a78bcd))
* **shared-kernel:** setup test architecture and add initial value object tests ([2cdcde5](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/2cdcde5255d8c1f720553db92e59f4f58776f8b0))

## [0.81.2](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.81.1...v0.81.2) (2026-10-04)

### 🐛 Bug Fixes

* **phpstan:** remove redundant is_array check in PermitMapperTrait ([ce2cbb0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/ce2cbb0b0c788eb3d41d19ae1ece7ffdae2431be))
* **phpstan:** Resolve all static analysis errors for level max readiness ([c86d145](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/c86d1450316c0c58c3fb0edea6f848207d0ecdc0))
* **phpstan:** resolve array offset, generic types and redundant checks for level max ([ac2603d](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/ac2603d9d3845e75984314f0a2bca2c9ce96ea80))

### ⚡ Performance

* **cli:** Asynchrone Dateiverarbeitung, Baumstruktur und Token-Schätzung integriert ([ed5d2cc](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/ed5d2cc00bb2f4283cc8d69426acf5e90ff64d04))
* **cli:** Erweiterte Token-Minifizierung für PHP, HTML und Strings implementiert ([2bb896c](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/2bb896cb97f4bcee76437a9b4224fc78b9dd578c))
* **cli:** HTML-Attribut-Kompression und Bereinigung leerer PHP-Tags ([8755542](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/87555423c43f32510dff347207e76363c55320d9))
* **cli:** KI-System-Prompt und Attribut-Kompression hinzugefügt ([e65bf91](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/e65bf91fa143fe4fde93ac04cba405a1c41d768e))
* **cli:** Minifizierung von geschützten Blöcken und Pre-Vault PHP-Parsing ([f32197c](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/f32197c61cc7455d33b27b38d172ae121ecc7adf))
* **cli:** Token-Optimierung und DocBlock-Toggle integriert ([0705e85](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/0705e8578a113ad2711fafce76ad6c98b0699112))

### ⚙️ Refactoring

* **cli:** Konfiguration ausgelagert und paralleles Chunk-Lesen implementiert ([10d0807](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/10d0807ef66b5bc07c23500f8a53aa11aecbfcc1))

### 🧹 Chore / Maintenance

* **cli:** Menüreihenfolge aktualisieren und dynamische Teilauswahl ergänzen ([cdd8a76](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/cdd8a761de044c78cc21f93522250005339c6e98))
* **migration:** add migration examples ([2387484](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/2387484f00ec6961a636ac81839577b68d2b8e57))

## [0.81.1](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.81.0...v0.81.1) (2026-10-03)

### 🧹 Chore / Maintenance

* **email:** finished email update and tests ([995ce0e](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/995ce0ec6889c3e92736fc697cbbb779ede58e2a))

## [0.81.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.80.0...v0.81.0) (2026-09-27)

### 🚀 Features

* **permit,maintenance:** Add history payment modal and .... ([4c5afce](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/4c5afce039e7b30b1f4160097e3d00691487bfc1))

### 🐛 Bug Fixes

* **auth:** Allow export tab access with granular permit export permissions and ... ([32a4d41](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/32a4d41f3025a7560b2887c45648d50c871d1900))
* **auth:** Synchronize active user role and permissions from database on every request ([05dd37a](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/05dd37aa967d34410bf98cd38fc9c51009bc810b))
* **identity,core:** Fix HY093 PDO parameter error in MagicLink login and ... ([75a44ed](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/75a44edd3b37a634faf9d21aa092faee08a183a2))
* **identity:** Resolve and display human-readable role name instead of role ID in admin header ([ccd3f6f](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/ccd3f6f63a1ef075b147a6c8660ad2b7db7ff666))
* **maintenance:** Add zero-dependency fallback maintenance page to prevent HTTP 500 during uploads ([d85c3f4](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/d85c3f47fbad4e9055b954b9d11364a59059b70d))
* **permit,ui:** Remove escaped SQL wildcard in GetPermitHistoryHandler that blocked magic link email ([c6ccf06](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/c6ccf067bccece880b64f29fb55597204d293988))
* **ui,identity:** Replace CSP-blocked javascript:history.back() link on changelog page and ... ([ec572cb](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/ec572cb2f31e8cd01606053a583723aa0c4f8010))

### 📚 Dokumentation

* **release:** Add user-facing release notes for v0.73.1 to v0.80.1 ([d60bba3](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/d60bba3aac5b84a913df53225ddef5bdaefd9772))

## [0.80.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.79.8...v0.80.0) (2026-09-26)

### 🚀 Features

* **finance:** Implement 4-stage bank import ... ([cf7673c](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/cf7673cf44caa45af30622e09b8d9bd05184f0ac))
* **mail:** Merge payment request and permit PDF delivery into a single transactional email ([f97bb44](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/f97bb445f54c760bb057dd8a3481f2643151d323))
* **maintenance:** Render fault-tolerant global footer on maintenance pages ([b333b29](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/b333b2975caba948d1f2b5f9aa40010d996c830c))
* **maintenance:** Render fault-tolerant top navigation bar on maintenance pages ([e5d3dc5](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/e5d3dc5bd71b5169ab91de6ddb8152096d2c9360))

## [0.79.8](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.79.7...v0.79.8) (2026-09-26)

### ⚙️ Refactoring

* **architecture:** DDD/VSA and pragmatic CQRS migration ([7f00d58](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/7f00d588944e234f97d039b81fd87a99a652f28b))
* **architecture:** Seal domain encapsulation, enforce strict CQRS, & remove cross-module leaks ([1228e00](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/1228e0071bfd92c60fa9229f9d71bd958f05d705))
* **core:** Eliminate code clones and enforce ClockInterface ([f685b59](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/f685b595d587c8714fe8e013d13c9eadadd32c8f))
* **qa:** Optimize PHPMD ruleset for DDD, VSA, and strict View-DTOs ([5aa13db](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/5aa13db20b3b389e312308469a11409680bc8059))
* **qa:** Resolve all remaining PHPCS and PHPMD errors across src, public, and config ([dee0db4](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/dee0db43437524bb67c236bcf046f6a3c2dc3397))

### 🧹 Chore / Maintenance

* **qa:** Silence false-positive PHPMD warnings and disable PHPCS line-length limits ([a69c565](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/a69c565078622b20c363fda4a6a326c3da0d46c1))

## [0.79.7](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.79.6...v0.79.7) (2026-09-25)

### 🐛 Bug Fixes

* **core:** Consolidate backup slices, enforce RBAC/Auth guards, and eliminate SQL native time calls ([ad4311a](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/ad4311ad13ef5bfe3dc0d3255b0ad79ac7edd9ac))
* **stats,stan:** Resolve YearlyStatItemDto int-key TypeError ([11c5873](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/11c587382a5bf69fc1a605b7d445641cb083faf0))

### ⚙️ Refactoring

* **arch:** Seal module boundaries, unify domain events and decouple actions ([b944aa9](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/b944aa955be7d6c721e3e5c6a2773482aee49ac7))
* **core:** eliminate mail log memory leak, purge dead repository methods, ... ([123c29a](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/123c29a0fd184913cad246ca401a7a0a117ec60e))
* **cqrs:** Enforce strict CommandInterface & QueryInterface parameter types across all handlers ([adca2a7](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/adca2a71373044479e3518d749c844ccd12ba224))
* **view:** Eliminate remaining inline logic and fallbacks from PHTML templates ([489d6da](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/489d6da94773c8dd2684ce8213657e2101ad7800))
* **vsa:** finalize dumb phtml views, view dtos, maintenance encapsulation, and action contracts ([972f68f](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/972f68f2f5943946f956664093640678f0f3079c))

## [0.79.6](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.79.5...v0.79.6) (2026-09-25)

### 🐛 Bug Fixes

* **stan:** resolve strict comparison, useless cast and while-condition errors ([36d970b](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/36d970b5b4fd30c531fafcd5078de1422032464b))

### ⚙️ Refactoring

* **arch:** complete backup slices, add qr-code port and decouple bounded contexts ([c420183](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/c420183b662cd822e0b8120ab8c0b4ff6dcc6169))
* **cqrs:** extract remaining action logic into handlers, make verification repo atomic ... ([8512348](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/8512348d2ec73923f52ddbfa5e5eb74e1bed4efe))
* **views:** complete dumb PHTML views, add view DTOs and finalize static analysis setup ([fd474de](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/fd474dee62a23a02733e687a8d1b3392d64c7a94))

## [0.79.5](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.79.4...v0.79.5) (2026-09-25)

### 🐛 Bug Fixes

* **quality:** Resolve all 85 PHPStan strict-rules errors (empty and non-boolean conditions) ([619da50](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/619da50e562ab9afc4afdd3fb3f87e5415c06b19))

## [0.79.4](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.79.3...v0.79.4) (2026-09-25)

### 🐛 Bug Fixes

* **core,system,permit:** Heal Deptrac boundaries, and fix SQL/holiday runtime bugs ([1e51e62](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/1e51e62f0cda87392f3582a80876d0790d98fc66))

### ⚙️ Refactoring

* **arch,core:** Resolve Deptrac violations via Contracts and type/clock hardening ([36a36eb](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/36a36eb023e6f43cce1aae918bd7392e0fbeab4c))
* **arch,infra:** Extract CSV stream I/O and GA4 cURL calls into Infrastructure layer ([5ea991a](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/5ea991a1ebfaba56c2882fb776c7dbb7aa33057a))
* **permit:** Decouple GetPermitByCode read slice from Domain Entity ... ([9f73bd8](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/9f73bd858e926ecf7872df4b6d0f6f49e673634c))
* **view,permit,system:** Dumb Views by extracting all template logic into DTOs and Presenters ([195e3d0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/195e3d0d91d162c6d835304d974340186b38cc81))

## [0.79.3](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.79.2...v0.79.3) (2026-09-24)

### ⚙️ Refactoring

* **core:** harden framework layers, enforce #[Override] & remove remaining native time/ID calls ([3bf4faa](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/3bf4faa917ea738efed561d82164591bb19028f7))
* **finance,voucher:** optimize Finance and Voucher slices, enforce ClockInterface, ... ([3dda75c](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/3dda75c1daca263047833f818b74c7370a49cd67))
* **identity:** clean up Identity bounded context, enforce #[Override], remove $_SESSION ([b6fd1a0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/b6fd1a00eeacf0dcb52fecdc9f931f7b441fcccf))
* **permit:** harden Permit bounded context, enforce ClockInterface, #[Override] & dumb views ([c4717dd](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/c4717ddad6d924721f821ab6d0a4ae62b6d3067a))
* **qa,system:** lock down phpstan architecture rules and align Backup VSA slices ([19be116](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/19be11658b44f1f0fd429c8923ca00583da540e5))
* **system:** harden System infrastructure, encapsulate binary responses and remove all I/O ... ([bea8250](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/bea82506f8edd281956b677efbfcc8133a502294))

## [0.79.2](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.79.1...v0.79.2) (2026-09-24)

### 🐛 Bug Fixes

* **core:** Resolve signature mismatches for ResponseInterface in missed actions ([b82c9e1](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/b82c9e1ba101a68279e8beeb433ed86f41dda44a))
* **infra:** Resolve ArgumentCountError in PdoFactory ([bbbeb0e](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/bbbeb0effc1eab1e096f09aac8be16480cb7caee))
* **system:** Enforce ResponseInterface and #[Override] in ManageBackups actions ([02fee81](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/02fee81560aadb795380dfa6fe5d5bafc113ab34))
* **ui:** resolve undefined property and unused imports in dashboard view ([2bfa5ca](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/2bfa5ca65d9611afd84b6d2b13c921f47aca5fca))
* **ui:** restore clickable version changelog link in footer for dashboard users ([d03a862](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/d03a8626797b0bb0b2ace7f8a6cb42e5c1e9010b))

### ⚙️ Refactoring

* **architecture:** Implement Integration Ports and isolate Clock/IO functions ([e6bf4d3](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/e6bf4d399d5d09c54a1c920510b3ad096059ec21))
* **core:** Add #[Override] to all CQRS handlers ([ae3a953](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/ae3a95396352aca71eccec4c8b62ea70dc93a88f))
* **core:** decouple native I/O from application layer ([ad89605](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/ad896052e6911d09f6113a50f2247f506f519136))
* **core:** Enforce native return types and #[Override] attributes - Part 1 ([0762dcb](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/0762dcbe6fd3eea3788c27a95f18deac8bb60f40))
* **core:** Enforce native return types and #[Override] attributes - Part 2 ([9f7d447](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/9f7d44762d00dbffa31b98bf41db722754ca9c30))
* **core:** Enforce native return types and #[Override] attributes - Part 3 (Final) ([9b0ada9](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/9b0ada908f14e3da6ec67df7798e9b4b2bb6daf0))
* **core:** enforce strict CQRS on finalize and eradicate superglobals in renderer ([4072e33](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/4072e337f3e6ca7ab7536dd8a8f4ba4a932da952))
* **core:** implement FormExceptionHandlerMiddleware for centralized form state rescue ([ac61229](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/ac61229bc39c6e6cd3772677da110246fe7eeea9))
* **core:** introduce AuditLogViewDto to keep templates strictly logic-free ([30b5fca](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/30b5fca9f0a5f53ae06e130538dc0c25267d011c))
* **core:** Polish architecture, enforce type safety, and decouple middleware ([550d254](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/550d2540afcf32b5645f2a7d7382dc8ddcb16d82))
* **cqrs:** Eliminate Context-Bags and enforce strict CQRS principles (Phase 2) ([c0ccf35](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/c0ccf351497d51badf20cea6d1908601bec535cd))
* **domain/app:** Purge native time/IO functions and enforce ClockInterface & Request DTOs ([95968dc](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/95968dce3f0075ab24af7a9db7b5cd4df50941d0))
* **domain/permit:** Extract PermitFactory and deduplicate business logic ([7319c2c](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/7319c2ceebb06d7263cbcddb4d786e5041bb721c))
* **identity:** Add missing #[Override] attribute to GetUserManagementDataHandler ([53bf98a](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/53bf98ab0b040354c0fc1289a770b8801127a671))
* **infra:** Purge native time functions and enforce DTOs in providers ([775fac1](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/775fac11c0e8f795ce6ffa4f53772799bcf49065))
* **sys/repo:** Enforce memory-safe operations (Phase 4) ([4728a8b](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/4728a8bfc03c0246d045087d620b6dc749bb5ecb))
* **system:** delegate mail queue file locking to LockManagerInterface ([e266e10](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/e266e10f2bf5ac73d9baf9554e45971a3d878d82))
* **system:** replace native time() with ClockInterface in BotProtectionService ([9df775c](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/9df775c9c63f9ec8cf07f8ee971f1450217a901a))
* **ui:** achieve 100% dumb views for dashboard and global layouts ([ca70af4](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/ca70af45839bfa26e56eee582395d8b7036ba98d))
* **ui:** Extract business logic from UI templates into DTOs ([dcc77a7](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/dcc77a766dc4fc41397d3eaedb8c0f8cc32128f3))

## [0.79.1](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.79.0...v0.79.1) (2026-09-24)

### ⚙️ Refactoring

* **cqrs:** enforce strict void return types for workflow command handlers ([c11c3f7](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/c11c3f7ae93f8180a1ebc8cb626b3d842f13012c))
* **dashboard:** enforce strict CQRS for tools, backups and mail logs ([08e9a00](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/08e9a00cb217db9d1820ffdcd5a140b668710e81))
* **identity:** enforce strict CQRS and dumb views for user management ([e17bf6f](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/e17bf6fe9aea04b4ff56fd68d0a964d01f331e75))
* **performance:** replace fetchAll with memory-safe generators for mass data processing ([24324b9](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/24324b925f680ecfc6108d39a30e169af4a14eb1))
* **permit:** replace forbidden native time functions with ClockInterface and DateTimeImmutable ([31b91f8](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/31b91f80fab4a07b2fb1ddd651aedeb196c60596))
* **security:** purge all superglobals and business logic from views and middlewares ([83101c7](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/83101c7324fa0409efe180a723a63b821e88ac80))

## [0.79.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.78.4...v0.79.0) (2026-09-24)

### 🚀 Features

* **export:** Add specific permit export buttons with granular RBAC ([65fccd6](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/65fccd6557c127e677f1b2a0c73520448166f15b))

### 🐛 Bug Fixes

* **dashboard:** Correct template path for pagination partial rendering ([3d00aca](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/3d00acab0a754fd67fe8f1b98e71c9d446c24f30))
* **dashboard:** Refactor remaining permit tabs to use DashboardViewDto ([733147b](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/733147bf4d991f7bf371fa6d5f96bfce31004a55))
* **dashboard:** Resolve undefined array key and unused imports ([3684592](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/36845920da111a47d63f1bf3313e07b2b17ed530))

### ⚙️ Refactoring

* **core:** Eradicate Superglobals and native time functions from Application layer ([97a7970](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/97a79707b4d55862560dc00d0a5cb71dc95d829a))
* **dashboard:** Eradicate RBAC and presentation logic from admin views ([cdc92db](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/cdc92db34c31b47c1f0008809556810c646e9afe))
* **history:** Implement strict Read-Models and dumb views for tenant history ([d3ddbc7](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/d3ddbc7cefe8649c5ba9321a30368cbfcf4c4ad4))
* **io:** Isolate native file system and time functions into Infrastructure ([20c54b6](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/20c54b65464e9ec077f9558014c12c2994050897))
* **permit:** Make application form view dumb and time-safe ([c8b1cfb](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/c8b1cfba7e5214500eb654bd3b1a323bd2bbb4f5))

## [0.78.4](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.78.3...v0.78.4) (2026-09-23)

### 🐛 Bug Fixes

* **config:** Update Deptrac ruleset for pragmatic cross-module dependencies & doc PHPStan ignores ([aa84b01](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/aa84b014c0e79db2add5f97bccbce9f4f80320df))
* **qa:** Resolve Deptrac 1.0 schema error and inject ClockInterface into AnalyticsMiddleware ([2a9cd3f](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/2a9cd3f8fb780725dc07ebf7c3293ab11ca511c3))
* **qa:** Resolve Deptrac v1.0 root node error and tune PHPStan strict rules ([38cdf28](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/38cdf280779bff8e63e4b2b204285ef69ff9b865))

### ⚙️ Refactoring

* **architecture:** Finalize Phase 5 - Harden architecture and remove leaky abstractions ([ed3a8c6](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/ed3a8c6d49bde0765fd742775e0bf6cf088166bb))
* **cron:** Prevent memory leaks in background jobs via Generators (Yield) ([a7f1697](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/a7f169786cd07414fecf8b9a7295cce3d546fe00))
* **dashboard:** Move all presentation logic into strict Read-Models (CQRS) ([f125ae9](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/f125ae93f32f5b2fd3b44d0433fd4ffbea6e2182))
* **payment:** Secure checkout pipeline and introduce strict ViewDTOs ([72569cd](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/72569cdbeb3735b2914998651496e983f80431e1))
* **permit:** Move public form logic into strictly typed ViewDto ([3115e2b](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/3115e2bece9d419a9a1fef3b0e41300ac0610744))

## [0.78.3](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.78.2...v0.78.3) (2026-09-23)

### ⚙️ Refactoring

* **architecture:** Decouple modules via events and sanitize global framework ([dab12e8](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/dab12e8dcf10f457b0961b3fee565b5af41a29d9))
* **database:** Consolidate SQL schemas and enforce strict VSA dependencies via Deptrac ([d38e920](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/d38e9200c6abce8b03cc1fcae1ad2d785b1291c2))
* **infrastructure:** Evacuate global infrastructure components to SharedKernel and VSA modules ([17f4728](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/17f47280ad2abddb10d6023f435e23af620c3a28))
* **infrastructure:** Move storage traits to SharedKernel and evacuate presenter ([8e181a1](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/8e181a1c4eb7c542c3aba1d2b98b03bc177b3947))

## [0.78.2](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.78.1...v0.78.2) (2026-09-23)

### ⚙️ Refactoring

* **architecture:** Finalize Deptrac boundaries and move schema setup to migrations ([f26578c](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/f26578c094bb1dd82bfe37f42ec7be40a48ee3d4))
* **domain:** Enforce strict module boundaries and eliminate redundant DTOs ([d2f6580](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/d2f6580b3a67c930d92b87e1a43e5c0ac35b3d67))
* **dto:** Dismantle generic DTOs in favor of VSA specific requests ([64d1f20](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/64d1f20e19ab6fc8395fa9f55872fca5ae345f28))
* **middleware:** Evacuate domain middlewares and enforce RBAC globally ([50131f6](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/50131f6c76205974c8f59cc6cc4ff5748d039463))
* **vsa:** Sharpen Identity and Voucher vertical slices ([9aad5fa](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/9aad5faca03578c03932e0079de902ce5f461fbf))

## [0.78.1](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.78.0...v0.78.1) (2026-09-23)

### 💎 Styling

* **all:** apply automated code formatting and modernizations ([f502c15](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/f502c15bb54fdf7ae7e05e0a4e4ec88d17e9fe2b))

### 🧹 Chore / Maintenance

* **git:** ignore mass formatting commit in git blame ([6f5f8d9](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/6f5f8d9638469c9907ccbf333c929db92d1e81f7))

## [0.78.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.77.7...v0.78.0) (2026-09-22)

### 🚀 Features

* **permit:** refine permit collision logic for multi-tenant and delivery scenarios ([f811403](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/f8114038ce394abefe3b77a1cb413d147a84791e))

### 🐛 Bug Fixes

* **permit:** retain form data on domain validation errors during submission ([83a363a](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/83a363a43fa8f23b7c6056a3b03f87435d1aee13))

## [0.77.7](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.77.6...v0.77.7) (2026-09-22)

### 🐛 Bug Fixes

* **core:** resolve checkout loop, sql migration errors, and audit log tracking ([28f5620](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/28f5620106b015768450b81d410aca377edfe31b))
* **core:** resolve interface discrepancies and eliminate latex artifacts ([8f5a2f5](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/8f5a2f57155eb905b2beb1a9cf150586145a33a3))
* **permit:** refactor SearchPermitsHandler to use native PDO queries ([d58e3f7](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/d58e3f7abb252ba1c038bbc33b93908cfcaead71))

## [0.77.6](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.77.5...v0.77.6) (2026-09-22)

### 🐛 Bug Fixes

* **permit:** resolve missing StorageMapperTrait dependency in archive repositories ([83de063](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/83de06347cefdd77f15163f9b556acdde00ce50a))

### ⚙️ Refactoring

* **core:** eradicate legacy Core directory and enforce boundaries via deptrac ([0cf77e8](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/0cf77e88882aecd418d7ec6abcb9c39ccb39f81b))
* **core:** migrate domain and application services out of legacy core ([66d0880](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/66d08806362f8b3adaa536c904c43b68e3360f7d))
* **core:** strangulate legacy actions and migrate permit DTOs to VSA ([3392158](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/33921589baeca10b4772cdb82c813d12d7fe757f))
* **events:** migrate domain events and listeners to bounded contexts ([615d418](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/615d418ba6f3cd1beaefa2c69bb46058b1974d02))
* **infra:** migrate specific infrastructure implementations to modules ([86b9178](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/86b91783a8f63a8e993161ab2605c6be3db755c7))
* **storage:** strangulate legacy storage and switch entirely to module repositories ([02c04ce](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/02c04ce5153e66d9834a3bf6ee54a9c0e9cb2ff2))

## [0.77.5](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.77.4...v0.77.5) (2026-09-22)

### ⚙️ Refactoring

* **identity:** Migrate all Identity Actions and DTOs into Vertical Slices ([70a0d24](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/70a0d2472362df47bfecc7b93e8b54526a481091))
* **vsa:** Migrate all remaining Actions and DTOs to Vertical Slices (Grand Finale Part 2) ([5bf2bf4](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/5bf2bf4189d348d313fdd45a34d8f7fe2bd44b82))
* **vsa:** Migrate remaining Application Actions into Vertical Slices ([9c0a1b5](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/9c0a1b5c1058d83d7906ecde814a7d137597118f))
* **vsa:** Migrate System and Cron actions into Bounded Contexts ([4266591](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/426659180df5fb5aa5562ead77d94ea9ee3f8775))
* **vsa:** Migrate Voucher and Finance actions and DTOs ([3a9a14b](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/3a9a14bde007ea46912b2ba0fddcfa6b5b3b0ed9))

### 💎 Styling

* reformat HTML/PHTML attributes to modern wrapping ([f6d198d](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/f6d198dec96363309e4fb269dd87a8106b711cc8))

### 🧹 Chore / Maintenance

* add formatting commit to .git-blame-ignore-revs ([7cb7874](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/7cb787476e019a468d51ec16c212c4a8634a42c0))

## [0.77.4](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.77.3...v0.77.4) (2026-09-22)

### 🐛 Bug Fixes

* **arch:** Re-introduce missing Permit repositories and start VSA Action migration ([688f521](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/688f521f9d58538e827035eb9694662ec91f1ef1))
* **db:** Fix syntax error in pagination offset and clean up remaining core entities ([909f684](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/909f6845a3177b05781b9fe49d33c2c8026306b8))
* **db:** Fix syntax error in pagination offset and clean up remaining core entities ([bad1c69](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/bad1c6911e38f51416b4c75641929035165ad5b3))

### ⚙️ Refactoring

* **domain:** Migrate AuditLog and LoginAttempt to specific Bounded Contexts ([7773780](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/777378011a38ea09bb0619db56f5481ab211d46f))

## [0.77.3](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.77.2...v0.77.3) (2026-09-22)

### 🐛 Bug Fixes

* **controllers:** resolve namespace and syntax errors after mass refactoring ([ff622d9](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/ff622d9f295eb2a15174dd0fc5f602fe6e60669f))
* **identity:** resolve DI container crashes and complete auth service migration ([fcd1960](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/fcd19604f8098b234cce4525b4cf0f6dc078c9e2))
* **identity:** restore loadAll method and optimize user hydration in actions ([8c010b2](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/8c010b2680c555dcb1913a4088c4054f48237062))
* **system:** resolve provider syntax errors and migrate system services ([5d76ef7](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/5d76ef72ecd74631878725c2a54d31668b21dd9a))

### ⚙️ Refactoring

* **identity:** migrate Role management to VSA and cleanup Provider ([e92ecc2](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/e92ecc29b37310092181361185792fe1d5843d96))
* **identity:** migrate user management to VSA slices ([e098077](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/e098077f19868e011033d8937bc0e37fb78af173))

## [0.77.2](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.77.1...v0.77.2) (2026-09-21)

### 🐛 Bug Fixes

* **di:** bind PermitRepositoryInterface to PdoPermitRepository in service provider ([5b19603](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/5b1960398737d96f577bf064c3510720ff3d2414))
* **finance:** resolve readonly property assignment in BankImportAnalyzeAction ([1b634d8](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/1b634d811aaeebe7643419d9d31cedb17b9332cf))
* **finance:** resolve void return type and state issues in Bank Import ([87b3425](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/87b3425abbafde83efb420d20568f99fb87a3f73))

### ⚙️ Refactoring

* **finance:** migrate BankImportService to isolated VSA slices ([7361c1b](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/7361c1b0a1b6ec77c855674db5e57df7ec6eb60c))

## [0.77.1](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.77.0...v0.77.1) (2026-09-21)

### 🐛 Bug Fixes

* **dashboard:** resolve SQL cardinality violation in UNION ALL ([fa777fa](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/fa777fa74af860370c2e3affb26a30f019593cde))

### ⚙️ Refactoring

* **dashboard:** implement fast PDO read-models for permit tabs ([5909d71](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/5909d715256f87895fd6f23d7f7b9dce99665ba4))

## [0.77.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.76.0...v0.77.0) (2026-09-21)

### 🚀 Features

* **permit:** Execute the final kill-strike on the legacy PermitService ([1b21907](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/1b219077af14ff73d889ec8e719091485896ef0a))
* **permit:** Execute the final kill-strike on the legacy PermitService ([bbc5543](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/bbc554352218e5dd9f2d69c82283171d093cbf37))
* **permit:** Implement Frontend VSA slices for Permit submission and checkout ([9147a9e](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/9147a9ea92a54955563efee159900b676b9ef819))

### 🐛 Bug Fixes

* **mail:** Resolve TemplateKey namespace errors and optimize CSV Bank Import matching ([aff6e22](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/aff6e22c6c3504a57f1a9297d81d6169e8d372dd))
* **permit:** Fix EmailAddress s, legacy Permit namespace, and usage text generation ([f8bc95f](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/f8bc95ff03a30db322289870f96a15fd663d51ec))
* **permit:** Move missing VOs to SharedKernel and establish strict DDD Entity patterns ([784aae0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/784aae0e175fe70ded1cfbfe32a343415551ee80))
* **permit:** Resolve final missing properties and dependencies after PermitService removal ([6a8790f](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/6a8790fc20d11e25fdb9ac6f548a8a6e20603f36))
* **permit:** Resolve namespace collisions and visibility errors post PermitService removal ([6eb0a7d](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/6eb0a7d705e1dc7c6b9ccd1383f4553339bfdec7))
* **permit:** Resolve namespace collisions, inaccessible properties and strict type warnings ([65838dc](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/65838dcb54068cd187e4ab9ab175febaf5bfe42b))
* **stats:** Resolve undefined array key 'email' in ranking tab ([dda8437](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/dda843785295ef2dcf70ea3fda6b3c3196b6e123))
* **ui:** Restore missing dashboard tab badges and ranking data ([351336c](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/351336cde16769677617c55cd750e26c00e78ca2))

## [0.76.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.75.0...v0.76.0) (2026-09-21)

### 🚀 Features

* **permit:** Implement Finance and Stats CQRS read models and eliminate ReportingService ([b6b6426](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/b6b64267e234b133f4a5a47279fd73198e2cf251))

### 🐛 Bug Fixes

* **stats:** Resolve PDO invalid parameter number exception in Dashboard stats ([d4bc30d](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/d4bc30df2003df6b8f4d7bdb100cfa6c4763ecf3))

## [0.75.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.74.0...v0.75.0) (2026-09-21)

### 🚀 Features

* **identity:** Implement PdoUserRepository, migrate AdminLoginAction and clean up AuthService ([1a6f97d](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/1a6f97deb76cb1c20d3d9b4881bfa1c6876f4bfd))
* **identity:** Migrate MagicLink handling to Identity module via VSA ([22fb092](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/22fb092aa5608543e0e611b8c6dfadbef4dae678))
* **permit:** Implement VSA read models and logic-free view templates for Dashboard and Check pages ([29e7190](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/29e719060f08da669708b651a118e0dfcbd16859))

### 🐛 Bug Fixes

* **permit:** Resolve undefined variable and missing method in Check Permit handler ([81d2e87](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/81d2e87d4684b18dc845a9a6162d24d5c6aa74ac))
* **ui:** Restore missing layout elements and fix undefined properties in Permit views ([a4b7c69](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/a4b7c69e3e2ab9ca853edf51fb937953a4ab4c12))

## [0.74.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.73.0...v0.74.0) (2026-09-21)

### 🚀 Features

* **admin:** Migrate DashboardRenderAction to Voucher CQRS read model ([91b6f16](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/91b6f16616c410e3da0b6e099b502ae1da7516fe))
* **identity:** Scaffold Identity module and AuthenticateAdmin vertical slice ([f19caa3](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/f19caa3ee1763e229c341ce92f66f8d8174021e4))
* **script:** Add development environment file collection feature ([2e9813b](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/2e9813b9ba5944466c6eea38a52a9ba5a07217f8))
* **script:** Add environment export and sensitive data sanitization ([3054e40](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/3054e400a2c8f3ef5d18d9310e4e2019294d4b02))
* **shared-kernel/voucher:** Update PlotNumber VO and scaffold Voucher module slice ([e9958ca](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/e9958ca596dbb4a23c817d081bfa0a4b8b455ca7))
* **shared-kernel:** Implement CQRS interfaces, Domain Events and core Value Objects ([2299bfd](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/2299bfdb8cb69bdc2110aa9a7a104cd4414356be))
* **voucher:** Add discount calculation slices, fix DB schema and remove legacy VoucherService ([204564f](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/204564f7da19ee2eae7927e2a00a39628d698416))
* **voucher:** Add Toggle and Delete use cases ([fdde88c](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/fdde88cbee16af88c9d1d134f81c43e1ae73a634))
* **voucher:** Implement GetVoucherList query slice with native PDO ([37f3d6c](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/37f3d6ccae3f8591bedf5a4cd496a7acea1a8300))
* **voucher:** Implement Infrastructure, Read-Model and migrate HTTP Actions ([6e5f795](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/6e5f795f06960621e5dbd6a62177a6ef760a0075))

### 🐛 Bug Fixes

* **di:** Bind new VoucherRepositoryInterface to PdoVoucherRepository in DI container ([b591aea](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/b591aeabb966d0dddd9363e7bc8886acbedb9d65))
* **voucher:** Eradicate legacy Voucher dependencies and complete CQRS migration ([a7e1cd6](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/a7e1cd62c8d9457b35e6e1c609a29e4858f26826))

## [0.73.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.72.0...v0.73.0) (2026-09-20)

### 🚀 Features

* **mail:** Implement dompdf for reliable A4 permit attachments and inline base64 QR codes ([cab2f45](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/cab2f45728f3c8ade1f9c54da7380cd759e2d097))

### 🐛 Bug Fixes

* **core:** Resolve DOM reflow bottlenecks and finalize semantic A11y ([089a1ae](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/089a1aefef76ac20816be7a39029742b37bd6185))
* **core:** Resolve template path resolution error and stream print views as native PDFs ([cb85084](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/cb8508430b39a584f878d08c8fa4c7e2d2904bd9))
* **mail:** Improve permit email copy and fix PDF layout rendering ([94bb331](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/94bb331cb324f1beac0e4a86fca7a21cedb63719))
* **mail:** Resolve broken PDF icons and restore balanced A4 typography ([3d35036](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/3d35036c23e62f2d7bef775401dcd16d11b15d9e))
* **styles:** Enforce flat SCSS architecture and logical properties ([56d44ac](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/56d44ac9a7274ffa7a891cb3752b71830b3a2c77))
* **styles:** Synchronize CSS states with ARIA attributes and finalize A11y focus rings ([126d7d8](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/126d7d8c2e9f7ed320e999ab0415efda05ed9f4d))
* **templates:** Remove inline CSS from PDF template and rely on clean stylesheet for Dompdf ([18ee0db](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/18ee0dbf46f09490910019008aa715df328afabc))
* **ui:** Enhance permission matrix visibility and hover states for dark mode ([5ebe778](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/5ebe778389f3102e243347bbc51a7e2150a64f0f))
* **ui:** Reorder valid badge and fix table sorter accessibility ([64a3314](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/64a3314b946e309a19269898a9e1f3b806e86d23))
* **ui:** Resolve UI state confusion during rest periods and fix broken vehicle icons ([dbfad91](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/dbfad918b2a4c33989e8496fb5e29e778d81f004))

### 📚 Dokumentation

* **release:** Add release notes for version v0.73.0 ([447d87e](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/447d87e96f3c676477edeb990f7027422c92d432))

## [0.72.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.71.0...v0.72.0) (2026-09-20)

### 🚀 Features

* **infrastructure:** Integrate league/csv and endroid/qr-code for local processing ([1d3dabf](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/1d3dabfbfcd074d9efa69662dbb81707a9238149))

### 🐛 Bug Fixes

* **api:** Resolve 404 route cache issue, fix QR code IDE warning, and harden CSV parsing ([7669234](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/76692349e141bdff1014cc83b399cf70943856d0))
* **core:** Prevent app crash on vendor deprecations and resolve league/csv P1007 warning ([fc1dd3f](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/fc1dd3fe6fff59ec8e24430c094925058f4dde00))
* **core:** Refactor config loading to be dynamic and resolve email QR code rendering issues ([969c3bd](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/969c3bd10dc7b6504917eca5be1f91c40f844e0c))
* **core:** Resolve league/csv P1007 deprecation warning for createFromStream ([bded5de](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/bded5ded837e1a77a8b74967bf7d1fb4fbd82d30))
* **mail:** Resolve print layout degradation and clarify local network limitations ([4d30fa4](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/4d30fa4c2a685f7a3f8ea493cd879c94351d5122))
* **templates:** Remove obsolete color-adjust CSS property to resolve IDE warnings ([0d80f0a](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/0d80f0aa64cabc4ce6107bf5dd95489121c0889e))

### 📚 Dokumentation

* **release:** Add changelog and release notes for version v0.72.0 ([1cdd220](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/1cdd22021199366b569fe758c7a87ec3c03686ab))

## [0.71.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.70.3...v0.71.0) (2026-09-19)

### 🚀 Features

* **debug:** Implement SQL execution time logging, state snapshots, and local mail preview ([25ac2a7](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/25ac2a735bd781dcbca18739a9ad897e2f0cca74))
* **maintenance:** Extend granular maintenance routing to APIs and refactor UI ([fa2cd24](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/fa2cd24aa7a372597424f2ba844e1f695e92cfe7))
* **maintenance:** Implement granular routing and custom messages for maintenance mode ([ace7472](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/ace7472b24bb124e3b4c7c74ace7fc9c858195b6))

### 🐛 Bug Fixes

* **core:** Refactor usage pattern generation and replace admin_dev_mode with debug_mode ([5a18901](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/5a189011a22cb8b835dabf1ec30cf48e79b2edf7))
* **core:** Secure changelog route, add performance metrics and implement debug tools ([f807627](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/f8076276f3af161a9b6dcbabd5b69729d8e92564))
* **mail, core:** Simplify mail recipient config and extract error page template ([67befd3](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/67befd3fed8cdaef8592279b351723ad36b1b2e9))
* **mail:** Refactor sandbox routing, implement mail-test config and resolve missing URL slash ([9cd72da](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/9cd72da2dc3e25c5359d3ddf96448b60ab1ca243))

## [0.70.3](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.70.2...v0.70.3) (2026-09-19)

### 🐛 Bug Fixes

* **a11y:** Enforce strict WAI-ARIA standards across PHTML views ([497931f](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/497931f21d8eeed2c03c51b6f396dd2506486a45))
* **admin:** Fix duplicate domain in system tools API call ([a3ff061](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/a3ff061cf00b6fe3cb3210d907946a555e7459ed))
* **architecture:** Resolve strict BEM violations and REST method mismatch ([bcdcac6](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/bcdcac638eec0d1507dfc41476c70afcf9a56ddb))
* **linter:** Resolve Biome strictness and edge cases ([5f61822](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/5f618220181c5e2e2e15b45a6c5765ff432f6110))
* **linters:** Resolve regex greediness and schema validation issues ([08aaaed](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/08aaaedeecb6fb42e2c1bcf14bfd558b8db084af))
* **linters:** Resolve Stylelint invalid option error for strict-value rule ([24b66d6](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/24b66d6cdb246f9ac2fb4d765c2434cf727690d9))
* **performance:** Implement event delegation and batch DOM reflows via rAF ([43d602c](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/43d602cfac894e7db38e7351bf6cf84c9f0bc7db))
* **styles:** Resolve stylelint strictness, deprecations, and BEM regex ([37506ea](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/37506ea8d8fd099527b5e5f69cc861ac1e518e84))

## [0.70.2](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.70.1...v0.70.2) (2026-09-19)

### 🐛 Bug Fixes

* **security:** Enforce secure DocumentFragments for Markdown rendering and eliminate innerHTML ([cf7a38d](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/cf7a38d05ef5df8dff4c49585cbb71acd61b4eee))
* **styles:** Refactor table modifiers, drop SVG data-uris, and fix CSS nesting ([912d78d](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/912d78df7efa8c7d359c43f9d6d0d4305a66667d))
* **ui:** Isolate pagination and action links by tab context to prevent parameter leakage ([9f1b0aa](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/9f1b0aa96a57c2c3f731e6efb7551427f5ff17c0))
* **ui:** Isolate pagination states across dashboard tabs ([a755af6](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/a755af6b8a42c42579c56fd4f03f0ecab4eda7e3))
* **ui:** Refactor unsafe innerHTML and decouple CSS utility classes from JS ([1011c97](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/1011c97fc5893fcabdb94033b30b70ed404e0512))
* **ui:** Resolve sticky toasts and URL parameter leakage on tab switch ([deff867](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/deff8674c5fff580bb25df545f9898f25a402395))
* **ui:** Resolve undefined variable $auditPage in audit log tab ([e40120b](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/e40120bb1abf092a553e7f240f528e8d446bccda))
* **ui:** Strip all cross-tab parameters during URL generation to ensure clean URLs ([d51acaf](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/d51acafa35525691c739a94049228f1c19074a8a))
* **ui:** Unify pagination parameters and implement server-side tab routing ([d6a26bd](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/d6a26bd58e9aabc3f1d312e967baff0b01769d85))

## [0.70.1](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.70.0...v0.70.1) (2026-09-19)

### 🐛 Bug Fixes

* **mail:** Clarify board notification routing and add multi-recipient support ([1b5d95b](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/1b5d95b1ce46143e8545d7ba886cc34acd319c10))
* **mail:** Ensure correct trailing slash in base URL generation for links ([cecf6f1](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/cecf6f156d5a56bee541196066e7a796987fa0e0))

## [0.70.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.69.4...v0.70.0) (2026-09-17)

### 🚀 Features

* **mail:** Prepare infrastructure for Microsoft Graph and OAuth support ([8f0fd72](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/8f0fd7291b84cfb32367792101e3d315703d57d9))

### 🐛 Bug Fixes

* **mail:** Modernize mail transport architecture and implement Microsoft Graph ([4bf35bd](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/4bf35bdb7f5cc939eaa0437321dd9fb24107274e))
* **mail:** Resolve syntax formatting artifact in AbstractMailService ([1502d63](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/1502d63a3b9a47f828e30aa91a53a02a64dabf1a))
* **scss:** Resolve mobile layout clipping, responsive grid wrapping, and UI scaling bugs ([7ffa412](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/7ffa4123d97c8a16abdceb38fc304b03a502eddc))

## [0.69.4](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.69.3...v0.69.4) (2026-09-17)

### 📚 Dokumentation

* add release-nodes 0.69.4 ([152927e](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/152927e74f93b0f5ebf15a6ce5f02d37a1f3a068))

## [0.69.3](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.69.2...v0.69.3) (2026-09-17)

### 🐛 Bug Fixes

* **tooling:** Implement automatic property sorting and formatting with Stylelint ([89ba0d5](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/89ba0d53684b1caa940acd96eb084507bba83bfd))

## [0.69.2](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.69.1...v0.69.2) (2026-09-16)

### 🐛 Bug Fixes

* **scss:** Flatten nesting in forms/tables and finalize Phase 3 interactive components ([91372d2](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/91372d248041371ba37f05f4cddce662560a3dd1))
* **scss:** Initialize tools and elements layers, resolve hardcoded values and DOM coupling ([e4a96b4](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/e4a96b4f0a4434d424e486e640bd8eb6215876a8))
* **scss:** Resolve missing mixin import and eliminate residual nesting across components ([2f02151](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/2f02151bf6e62c9b78faccee6e083c1f89518afa))
* **scss:** Resolve UI scaling bugs and finalize Phase 2 (Objects & Utilities) ([df6ad9b](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/df6ad9b4ad41807e8160408519893ce9b9a01f67))

## [0.69.1](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.69.0...v0.69.1) (2026-09-16)

### 🐛 Bug Fixes

* **phtml:** Update page state classes to match strict BEM namespace ([e712332](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/e712332491a108d0515ea964c08db4a74db0d14e))
* **scss:** Establish Tools and Elements layers with core mixins ([8544d6c](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/8544d6cf6036ad8f1a28dacfce22ee0297253647))
* **scss:** Refactor core components with global ITCSS mixins ([4109980](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/41099807404b2ffa7960a4caf07c6a2347ca9549))
* **scss:** Refactor interactive layout components (Modal, Dropzone, Tabs) ([74b0137](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/74b013731b508030e65a3c803bb294a6007ace08))
* **scss:** Resolve mixin scope error and finalize utility layer ([65b9409](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/65b940905650dd38075f780ac5af0d1dca09a64c))

## [0.69.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.68.3...v0.69.0) (2026-09-16)

### 🚀 Features

* **pwa:** Dynamically inject package.json version into Service Worker via PHP ([54916a2](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/54916a2e7292ee33eb2bc8f5e303816ffd0904aa))
* **pwa:** Implement offline fallback and manifest for A2HS ([1ee6166](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/1ee61669cc4f30379ab15e521229166aa966d0e6))
* **pwa:** Implement Service Worker for static asset caching ([ecfb4a0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/ecfb4a0a3b2a4c478170b63986f4dc92382fa536))

### 🐛 Bug Fixes

* **a11y:** resolve WAI-ARIA and semantic HTML5 violations across templates ([fac6ef9](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/fac6ef9a77d43275f8441a209780faef817f41ed))
* **architecture:** Eradicate BEM namespace violations and hardcoded JS DOM hooks ([5c06080](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/5c060800dbf3d2f86b024d8901bd8ab3220b9cb6))
* **architecture:** Eradicate HTML generation from PHP controllers and enforce strict MVC ([5796563](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/579656317a4428f6812b985a924921cc3f159b5d))
* **backend:** Resolve critical Pass-the-Hash vulnerability & enforce strict PSR-7 Response lifecycle ([a7cb246](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/a7cb246ee1dd51197baaa046208c477597c16d08))
* **core:** Eradicate final JS memory leaks, DOM coupling, and SCSS physical pixels ([343c28f](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/343c28f2be59903f60f2aad634855a4ea7695ee4))
* **core:** Eradicate final physical pixels, JS memory leaks, and PHP HTML injection ([1b188b2](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/1b188b2a147fae04885e9b40d5a376f508d6b94c))
* **core:** Final audit resolutions for performance, BEM strictness, and fluid typography ([8cfd8e4](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/8cfd8e4317827cc56d0ed297c7c8d860ceaf63dd))
* **core:** Resolve missing HtmlResponse returns and broken JS DOM bindings ([c079d10](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/c079d10a84bcef1c30f4c361d9886ce761a1bc01))
* **core:** Resolve regressions in Chart.js, QR generation, and API responses ([ac75482](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/ac75482401acefb667eaab05126a63847987e180))
* **core:** Resolve strict type errors, linter warnings, and fatal rendering bugs ([5a277e6](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/5a277e68af3e16abf18021b707c7227e1ce1fd65))
* **deploy:** add  --legacy-peer-deps ([1e9621f](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/1e9621fd86d3423ceb5f821dc2f69a49f92c3385))
* **frontend:** decouple PermitForm from DOM IDs and enforce strict BEM js-hooks ([fe66a5b](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/fe66a5b7b77904992493fe34bae40b8b3e428873))
* **frontend:** eradicate remaining ID bindings and enforce global BEM architecture ([830d152](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/830d15261888485022e10d9818a2dad536faf81c))
* **frontend:** Move control bar logic to JS, output requested PHTML files ([bfaf1e3](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/bfaf1e363047bd6e0053026abd02d823a266c29b))
* **frontend:** Move control bar logic to JS, output requested PHTML files ([470e087](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/470e087f963d2f0a94e8ce00368ed81a0a4a9da8))
* **frontend:** Resolve Chart.js canvas collisions, fix QR codes and finalize atomic icons ([cb355d3](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/cb355d3adb36432291c48b7c4f43351d52ccf43f))
* **frontend:** Resolve critical memory leaks and enforce native hidden attribute ([a5e286e](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/a5e286e6a6559cf65f87498e95ff9951418419cc))
* **html:** Finalize atomic icons and ID restoration in admin partials ([43071d1](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/43071d1e4441aa95dbc81a9492893040e70e2ad6))
* **html:** Finalize atomic icons and ID restoration in remaining admin partials ([2d7e5d6](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/2d7e5d69b3caaf92e30c32a37c5ddf39685369b5))
* **html:** Finalize atomic icons and ID restoration in remaining partials and pages ([5620a41](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/5620a41f4570a0eeef54aa57a711357495ffa79e))
* **html:** Restore ID attributes for semantic structure and accessibility ([c10f96c](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/c10f96c5ac7fbe5f76ca684b52280573e18d86f8))
* **html:** Restore semantic IDs, implement atomic icons, and fix module routing ([fdf1621](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/fdf1621ff7c9c69a3583141caca1455babe85b6a))
* **javascript:** Resolve DOM coupling, memory leaks, and A11y in JS modules ([2a3f0de](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/2a3f0de46efdeaa502b9ea920afebd896cda16ab))
* **javascript:** Resolve remaining memory leaks and A11y issues ([bdbfdfe](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/bdbfdfecd6b817ed3fd7999226b5846610dbf1f9))
* **js:** decouple CSS values from JS and replace blocking I/O ([e37924d](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/e37924d528cd0a780456538a031c888b89fc2ea5))
* **js:** Remove duplicate hooks and prune orphaned dead code ([bdab748](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/bdab7488ffb0136e0b0933619d887e6b732851cb))
* **mvc:** Enforce HtmlResponse on all ViewActions ([8488352](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/848835272874385d87559219dcbf1450778051dc))
* **phtml:** Implement initial WAI-ARIA states and semantic HTML5 structures ([22e8c99](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/22e8c99eb507d47d2e8d97fa8a734d642d7ec884))
* **pwa:** Add secure context guard for Service Worker registration ([2767de8](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/2767de806af9c44541a250a6650bef838d58ba11))
* **pwa:** Gracefully handle SecurityError during Service Worker registration ([e023a7f](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/e023a7fed778aee7b042855c92c35c3082244112))
* **pwa:** Resolve biome linter errors and optimize offline reloading ([480edfe](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/480edfebb82f36065bc33d694dde152c06b9bfe1))
* **scss:** Abstract repeating rem values into dedicated border and radius tokens ([acbe993](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/acbe993fb358a153285f9455a91a39646f228f0b))
* **scss:** Complete logical properties migration and final pixel purge ([f8fdd3e](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/f8fdd3e6ec61e5f7b409c8bc993cb16973c2dde1))
* **scss:** Enforce strict BEM spacing tokens and eliminate hardcoded pixels ([718ae85](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/718ae85ed0fedd2c493facef5db715792136a892))
* **scss:** Purge all remaining hardcoded pixel values completely ([9b12df0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/9b12df0de28b59b78846db7c86d5995b0c05f0b0))
* **scss:** Tokenize layout sizes, opacities, line-heights, and shadows ([624ec10](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/624ec103ece04a7acc6bb8a9986cea7fddff45fc))
* **scss:** Tokenize sizes, font-weights, and color-mix percentages ([b6e47c5](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/b6e47c5eed379603e2000e5ad4d6d65894c01aa9))
* **scss:** Tokenize sizes, font-weights, line-heights, easing, and color-mix percentages ([a468674](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/a468674874f1207c2f82da865b361f79e8597b9a))
* **scss:** Tokenize typography and transition timings for ultimate DRY compliance ([afd25d5](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/afd25d523416bef06cd1a57a3a540b14bc1c3f2e))
* **scss:** Tokenize viewport units, fractions, and relative em scales ([6337738](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/63377380a796f26538035d521ce0daf5650baff5))
* **styles:** Enforce strict token usage and logical properties ([2a4163c](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/2a4163ce4a127129ed8a339c751786242d207664))
* **styles:** Eradicate physical pixel values and enforce fluid rem units ([0094804](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/00948045ec040b4bcb6fb77f988adcadc214d765))
* **ui:** Fix invisible QR code modal image by removing conflicting display: none in SCSS ([be75604](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/be75604232577724d0cb04978d7dc5a31d679710))
* **ui:** Implement queue system for Notifier to ensure A11y and CSS transition integrity ([310a249](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/310a24945bfeb66b49f73f7102aa95116bd4c254))
* **ui:** Implement Schwartzian Transform in TableSorter to resolve layout thrashing ([faface7](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/faface7bb4c9ea52802fefc19649889c4f4a107e))
* **ui:** Re-architect QR code rendering to eliminate NS_BINDING_ABORTED double-requests ([fb58854](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/fb588546de5d512c7536436b726af201bbe8dd88))
* **ui:** Resolve NS_BINDING_ABORTED error for QR code generation in VoucherManager ([d45af16](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/d45af16f74246dcdc76968a1bf700bcfbe67d6ae))
* **ui:** Resolve UI interaction bugs caused by misaligned JS hooks in PHTML templates ([fed1d41](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/fed1d4196c7eefd2694890f15acd265ed5d2f3d4))
* **ui:** Restore tab navigation in users view and fix broken cron copy buttons ([06af50d](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/06af50d5dffea37b34119371a1f7555ac83e7de1))
* **ui:** x Replace remaining emojis with webp icons and implement global lazy loading ([f1bf07a](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/f1bf07a6330d69b5bdbc8542d384103475919614))

### ⚙️ Refactoring

* **audit:** admin forms and tools ([6d0d3c2](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/6d0d3c2accce3c6acb055606a0b17093fed9f3aa))
* **audit:** admin table views ([328395f](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/328395f5f928577bdef100fd3ac4f5890a3c5f13))
* **audit:** Apply BEM and logical property fixes to Role Matrix and Vouchers ([455240f](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/455240f58d1482f323ecb5d4734f71c561567bfb)), references [#voucher-container](https://github.com/RaptorXilef/kga-einfahrgenehmigung/issues/voucher-container)
* **audit:** Apply logical properties to history and check views, remove inline styles ([48fe98b](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/48fe98b6aff004aa7e8f7285b70f19dbc8d9338a))
* **audit:** Apply logical spacing tokens to core views and partials ([311cb12](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/311cb127d03e202781c11016feb7ce957eacd24d))
* **audit:** Apply senior code review feedback to Control Bar & Forms ([9a26626](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/9a26626a9d704c359e40d9b98cac63db348163e5))
* **audit:** Apply senior code review feedback to Core & SCSS Architecture ([c2da633](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/c2da6333b3c7f649818a81207c43d6a3f2eba925))
* **audit:** Apply senior code review feedback to Core Components ([95238e3](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/95238e3bacdfd934617e87ceac68d15f110ef7c6))
* **audit:** Apply senior code review feedback to Core UI Components ([2798166](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/27981668363f0b50b3a58fedda40f17208c97467)), references [#000](https://github.com/RaptorXilef/kga-einfahrgenehmigung/issues/000) [#fff](https://github.com/RaptorXilef/kga-einfahrgenehmigung/issues/fff) [#6366f1](https://github.com/RaptorXilef/kga-einfahrgenehmigung/issues/6366f1)
* **audit:** Apply senior code review feedback to Forms & Tables ([ac39302](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/ac393020dd8a94a0c2ea117ff263651f9e38762e))
* **audit:** Apply senior code review feedback to Forms and Components ([7d274dd](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/7d274dd192094aaf695e36b06c9391f86fec47dd)), references [#fff](https://github.com/RaptorXilef/kga-einfahrgenehmigung/issues/fff) [#000](https://github.com/RaptorXilef/kga-einfahrgenehmigung/issues/000)
* **audit:** Apply senior code review feedback to PHP Controllers & Presenters ([6271301](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/62713016af83a671ad3939428733978c89642bd2))
* **audit:** Apply senior code review feedback to remaining Phase 1 Components ([943874c](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/943874cd8825d29af7285e6f0d67f2c9cbd8df10))
* **audit:** Apply senior code review feedback to remaining SCSS components (Part 3) ([fde7a62](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/fde7a624f5034ef47e6364af6e1ad1acdcf0ac1f))
* **audit:** Apply senior code review feedback to SCSS and PHTML modules ([47665c1](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/47665c16db12c35c782809f5561f406ce35e4237))
* **audit:** Apply senior code review feedback to Tabs, Modals & JS Controllers ([e825fb1](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/e825fb1b6c98bb9d87d873bef636c60db9598728))
* **audit:** Apply senior code review feedback to Tabs, Tables, Toasts & Modals ([d42d40a](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/d42d40a7efe9fa68050a0348e2af004a41c1df87))
* **audit:** Apply senior code review feedback to Voucher & Markdown Module ([af112af](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/af112aff6d27f993a5e0a5f897fd7987a85c80b1))
* **audit:** Apply strict BEM classes to PHTML and seal JS memory leaks ([25a3c24](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/25a3c2490cb52c17adcbccba75a3a14c9e08ed74))
* **audit:** BEMIT Scope namespace ([e9ef72b](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/e9ef72b4a56b7919e4566e6cead838d0f00134e3))
* **audit:** Complete SCSS micro-optimizations and PHTML logical property enforcement (Part 2) ([1e5c7e1](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/1e5c7e1d66f0698caa0d7a4d1b0056f8ce6d1251))
* **audit:** Core Layouts and Global UI ([f30f3d7](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/f30f3d771a4843cb799f8fda8b296e1de3c98e4a))
* **audit:** Email Templates and PDF Print Layout ([e14aa56](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/e14aa562ae1023f44f6b68733ff1f59c89b10427))
* **audit:** Enforce flat SCSS architecture and fix UI regressions ([9952b23](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/9952b23e0f252bbaba696bdd7427160cede04c7d))
* **audit:** Enforce strict BEM constraints across all PHTML templates ([8cdd812](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/8cdd81236c1dea9e40c0947c654586f47d886e5a))
* **audit:** Eradicate inline style hell in generator tools and roles ([29bc61e](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/29bc61e8826d7af112f796243440da4535c52d73)), references [#6366f1](https://github.com/RaptorXilef/kga-einfahrgenehmigung/issues/6366f1)
* **audit:** Eradicate inline style injection from JavaScript modules ([cc5ac96](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/cc5ac96c8454a1f9cbbb7b28ef74388d55add4f3))
* **audit:** Eradicate inline style injection from JavaScript modules ([21b801f](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/21b801ff977c93d0f8082fbddc463d66ce5f5e29))
* **audit:** Eradicate inline table styles and finalize logical spacing in admin tabs ([b874904](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/b87490457c15e9181f3e9902ec6d72f33cb0232e))
* **audit:** Eradicate inline table styles and finalize logical spacing in remaining admin tabs ([acba990](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/acba990fba7699b6c06a03f070bcff2f3eb84d33))
* **audit:** Eradicate magic numbers in SCSS and fix remaining JS physical classes ([9411414](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/9411414858920e0d2503ef565d69416e686ef167))
* **audit:** Eradicate remaining physical spacing classes across public views and system tabs ([c489a0f](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/c489a0f64de2cc0a67c125760833a032c7221fb1))
* **audit:** Finalize Phase 2 - App event delegation & JS form controllers ([9765d8b](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/9765d8b03c56699925e76cfd5e3a1f0ad0ffb41a))
* **audit:** Fix Bootstrapper instance collision and enforce BEM base classes ([75e862e](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/75e862e5fbc0759dae0ad7bf44d5cdde68a828fa))
* **audit:** Fix Dart Sass deprecations, resolve missing import and implement DRY pagination ([61d453e](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/61d453ee1173ccdab5d4a2fa2cb9a448d0ac4569))
* **audit:** Fix UI bugs introduced during BEM and layout standardization ([198f56f](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/198f56f727bb050b2d7349051ac9c75dbf1d788c))
* **audit:** fixes for Biome linter warnings ([1185631](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/1185631d14e49c65a42231bed49fcd72cae60967))
* **audit:** Form Components ([df1fb3c](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/df1fb3cb178ca81dedadc9b0028588b32154ce89))
* **audit:** Implement MutationObserver for GC and fix remaining SCSS nesting ([431aa5c](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/431aa5c7ab51f794ad19f8e080b688207d1124e6))
* **audit:** Implement Phase 1 of strictly flat BEM/ITCSS architecture ([f8c7459](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/f8c74591fd6455ca0c42effaa80c19d67a9e58e6))
* **audit:** Implement Phase 2 - Form infrastructure & Specificity fixes ([0e2b31a](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/0e2b31a0ad01df1093236cdc3c542312eb3a7f88))
* **audit:** Implement Phase 3 - Strict BEM states & decoupled children ([e0e56f0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/e0e56f09e5ec79fbf7a2bece192e48259247e543))
* **audit:** Implement Phase 4 - ITCSS Utility cleanup and Logical Naming ([da8738a](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/da8738a8eb9998dbfc6ba5a9ea74803bd0165b81))
* **audit:** JavaScript DOM manipulation ([a9fdf4a](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/a9fdf4a347ff7767cb95de2421b50b90320502ef))
* **audit:** JS Architecture ([8c8d8d4](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/8c8d8d4830611047a3bb5540c1153441afaf8e09))
* **audit:** layout utilities and PHTML ([ba7f3ba](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/ba7f3baf7fa0b319b81e49975bbac37cb20f1a69))
* **audit:** Modal Architecture ([9e95307](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/9e953076f9d0c22a0b945a17d51da8d327d11ed5))
* **audit:** Public Frontend ([8e4d1d7](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/8e4d1d74310823058c6ceef0acd215078e82593e))
* **audit:** Purge hardcoded values and enforce token system in SCSS components ([667144d](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/667144da0c6bd819de935fbaaee107e8d7e3fb8a)), references [#000](https://github.com/RaptorXilef/kga-einfahrgenehmigung/issues/000) [#1e293b](https://github.com/RaptorXilef/kga-einfahrgenehmigung/issues/1e293b) [#db2777](https://github.com/RaptorXilef/kga-einfahrgenehmigung/issues/db2777)
* **audit:** SCSS architecture ([befa99b](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/befa99bd9c3d248992c6239383c6ca1197b9c699))
* **audit:** SCSS Components ([2cfb07d](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/2cfb07d842769ba1807fec1abc5c923c0846740c))
* **audit:** Security & Test-Suite (Phase 4) ([741fd3f](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/741fd3f8310de1dd86987f8a6bda55a570e5d909))
* **audit:** Stats & Maintenance modules ([b9a0d6a](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/b9a0d6a4bf659194c8bfb5cfe2bbe22e719012e4))
* **audit:** Vitest DOM Coverage ([85bab5b](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/85bab5b6590b889ddd8092c00018b5473c9f2439))
* **audit:** WAI-ARIA and Screenreader Accessibility ([311aedc](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/311aedc95b747843bc19b86c7439f3dd97dfdc72))
* **audit:** Z-Index architecture ([ec4d326](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/ec4d326bc237d7be04f5ac827cf82321bb7d9125))
* **audit:** Z-Index architecture ([2fccd3f](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/2fccd3fa125e985b3f80b8c2759fb1551ed7d8a4))

### 🧪 Tests

* **frontend:** Update Vitest and fix remaining DOM bindings ([0e836b9](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/0e836b90be9abda416a9136310f06809bcf9d93c))

## [0.68.3](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.68.2...v0.68.3) (2026-09-12)

### ⚙️ Refactoring

* **ui:** Fix avatar auto-submit, refine email word-breaks ([e8fce54](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/e8fce54a73b0d87037098763a7045bef4ab105e1))
* **ui:** Unify header navigation width and align "Check" to the right ([9a8bbd6](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/9a8bbd63059daa3d6ccf71658fc051dd5c42a6d3))
* **ui:** Unify public header, add role icons, and enforce email word-breaks ([e6c5c3a](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/e6c5c3a1f497adabc437590cc2982d8ff1a02fa7))

### 🧹 Chore / Maintenance

* **deps:** bump adm-zip in the npm_and_yarn group across 1 directory ([b74c2bb](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/b74c2bb2c2c51b33610f0640d2ca9d45349b87b2))

## [0.68.2](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.68.1...v0.68.2) (2026-09-12)

### ⚙️ Refactoring

* **frontend:** Migrate inline CSS to BEM and implement Dark Mode ([c2e194c](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/c2e194cc564927f38831c5825347f616b51a13dc))
* **ui:** Fix avatar sizes, fix missing SCSS forwards, improve dark mode logic ([dea5584](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/dea558492d621721b9b23cd422ceb50bcd095319))
* **ui:** Improve dark mode contrast, fix inputs, restructure admin header ([a408003](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/a4080032aa3c4ea451ed7465052494b5e3b5018b))
* **ui:** Reorder dashboard UX, improve header menus and fix email word-breaks ([6f74ea8](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/6f74ea8130205d60b564fcb02fcdd18671e602fd))
* **ui:** Unify pagination, add top/bottom controls, fix email word-breaks ([f4e937a](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/f4e937aab2240e0efd998d6fec9da2e7e9c86748)), references [#8203](https://github.com/RaptorXilef/kga-einfahrgenehmigung/issues/8203)

## [0.68.1](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.68.0...v0.68.1) (2026-09-11)

### 🐛 Bug Fixes

* **frontend:** Limit logo size in public forms ([8c10680](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/8c10680d3ef118260a1f4aaa0be6e7ccfef765aa))
* **scss:** Add missing _index.scss to 3-generic layer ([ffc0c16](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/ffc0c16dcc38f3f56da5ed66b5f35ad931e4168c))
* **scss:** Resolve invalid Sass namespace error in main.scss ([14a7940](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/14a79403bb7a3d1a8c35b8359df38493b1a8f9ca))

### ⚙️ Refactoring

* **admin:** Fix header UI, tab colors, and implement responsive table buttons ([7e776e7](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/7e776e7e9e11a2d4cd79b66be76d147f3904e555))
* **admin:** Fix JS toggles, modal visibility, and table layouts ([b1ca4a7](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/b1ca4a7578125e4f337e55ba3bff0911ea3e61b0))
* **admin:** Fix JS toggles, modal visibility, and table layouts ([c91efee](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/c91efeefa06f5351345c0374b37f9726c730ee8b))
* **admin:** Fix Release Notes modal layout and scrolling ([3316676](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/331667686ff43abc0b7285a8e04b108fa715eb17))
* **admin:** Initiate Phase 1 - Core Layout and Profile Components ([abd1625](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/abd16256f76cfabbb5c431adfa94746e4caf3dd4))
* **admin:** Initiate Phase 2 - Core Tables and Dashboard Statistics ([2e48d3c](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/2e48d3c42f346357710d293c3c15890b8ca52835))
* **admin:** Initiate Phase 3 - Finance, Import & Export and apply layout fixes ([9d16f02](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/9d16f02425acdd84fea14c6113ce9f0657794d97))
* **admin:** Initiate Phase 4 - Tools, System and Vouchers ([7f74bb1](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/7f74bb1981047f04905ec3f6a411b2a87e5b9065))
* **frontend:** Migrate admin login, changelog and print view to BEM ([2f0d935](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/2f0d9353703cd9c55bf474d21c5abe3ce48bbbe2))
* **frontend:** Migrate check and verification views to BEM components ([6a92ad3](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/6a92ad3724e0496fceb9b8d8cb1c76a296b6ab87))
* **frontend:** Migrate checkout and verification to BEM components ([7269558](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/726955830fb753e647fbef578054486ffbce89e8))
* **frontend:** Migrate history portal and print view to BEM architecture ([96c4ef3](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/96c4ef38d297a977fbd906a6330123aac5729201))
* **frontend:** Migrate inline CSS to ITCSS BEM architecture ([3e6ef00](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/3e6ef00e6969906d9427507f0b5d0239fa451497))
* **frontend:** Migrate legal pages to BEM and logical properties ([97af1f9](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/97af1f9d840a7acdf5c103a812224c490760dab2))
* **frontend:** Migrate partials, layouts and fix button sizing ([39ac82c](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/39ac82c23dfb8603c1be8f3f134b864c9b1779ce))
* **phtml:** Eliminate inline CSS and integrate BEM components in admin pages ([7042850](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/70428502a6a3bfe71ce108fa1ccc5df85e72568b))
* **phtml:** Eliminate inline CSS and integrate BEM components in admin pages ([9527a3e](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/9527a3ed3b0437bcecdff49f0397eac31ec85cda))
* **scss:** Fix admin UI responsiveness and complete BEM components ([10bdabf](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/10bdabfbae554505b8fa9746aabee3e9773a63db))
* **scss:** Fix BEM violations and modernize SCSS architecture ([0d82111](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/0d821113e9667af42d122c97fefe9cb1d3cdbb6a))
* **scss:** Fix local scope issue of sass variables in tokens ([e6fb112](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/e6fb112755a51219bf435c472aed5c498c7bc36f))
* **scss:** Resolve CSS conflicts, fix button scaling, and enhance tab navigation ([1f8d7a7](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/1f8d7a785ccb92d5f609b793a5a5fbe2df718995))
* **scss:** Resolve CSS conflicts, fix button scaling, and enhance tab navigation ([c496cc4](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/c496cc45395d4aaebc016c0219da8bf21c15ddae))
* **scss:** Restore missing base components and implement directory index files ([489e563](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/489e563cf9e6d714c506fba08acea32fb4e58d09))
* **scss:** Restore missing global layouts and fix button/icon scaling ([fe3f6d2](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/fe3f6d257d4e53e0610e123075783ae7bb8c213a))
* **scss:** Restore missing utility classes and global layout resets ([5d954e5](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/5d954e5d9994b0dd38b73676794a98097967c8d7))
* **tables:** Fix overflowing tables and remove hardcoded widths ([45fc6ba](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/45fc6ba5a8cd515c3db92320187914a922efe448))

### 📚 Dokumentation

* **release:** Add release notes for v0.68.1 ([5676e03](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/5676e03e68c0e55159125744a1c7a90ba3c018ef))

### 🧹 Chore / Maintenance

* **infrastructure:** Enforce modern 2026 SCSS standards and logical properties ([bd27d5d](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/bd27d5d4904667b6a2cd3e542c2d7ea46314c7f2))
* **security:** Resolve ReDoS vulnerability in postcss-selector-parser ([91ad311](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/91ad3118749befe4fc4c0cc8675d6547f9b50cd1))

## [0.68.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.67.4...v0.68.0) (2026-09-08)

### 🚀 Features

* **finance:** Add fallback detection for missing codes via license plate ([fd3dcc4](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/fd3dcc4c45e00e7b79d7c46b50ccb7cc388da6f9))
* **finance:** Persist collective transfers for manual resolution in dashboard ([be1a4f4](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/be1a4f4c5dfd8f21a5385ca191e849c7dcbf9faf))

### 🐛 Bug Fixes

* **finance:** Prevent duplicate amount assignment exploit in bank import ([5fcd457](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/5fcd4575c382678bf10ec74a4e00891408e1c409))
* **finance:** Prevent duplicate tasks and auto-switch to finance tab ([dfce759](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/dfce759d27e736ea5ba67f1381f31ac25f7c9b4e))
* **frontend:** Resolve HTML accessibility and autocomplete warnings ([f125af0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/f125af01868fec8a446fdd1ac62e21bbed246fe8))
* **frontend:** Use optional chaining for URL focus parameter ([8eedd75](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/8eedd750173d3761ade31cfdb24c9ba2bf805204))
* **infrastructure:** Allow cdnjs source maps in CSP connect-src ([5c5903d](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/5c5903d5475f371d73b5435fa0a4e6e8e9194515))

## [0.67.4](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.67.3...v0.67.4) (2026-09-08)

### 🐛 Bug Fixes

* **finance:** Append code detection method to audit log output ([e969c26](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/e969c2644e918639772de5f18ea64b58b3253904))
* **finance:** Enhance bank import code recognition and add archive feature ([3d4eb1c](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/3d4eb1c482b479f716a6ffced013495c29726456))
* **finance:** Enhance bank import logging for code detection methods ([b1b9d8c](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/b1b9d8ce29480577d140ad0556ab969c2503d455))
* **finance:** Format nested lists for bank import UI flash messages ([5b4e3b2](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/5b4e3b213e1946d2109f0c9515eb5670e8c6de03))
* **finance:** Improve UI formatting and decouple technical logs ([4de5067](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/4de5067183c21d7382f0768cbec077867796f5da))
* **finance:** Log explicitly which unpaid codes were missing from the CSV ([ae5528d](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/ae5528d855712522e188808f69a26b608f394787))
* **finance:** Perfect UI formatting for bank import flashes ([b969c1e](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/b969c1e0f5665a5e6adcb24617f92303c9fd2104))

### 📚 Dokumentation

* **changelog:** Add update notes for performance, security, and stability upgrades ([73b77a5](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/73b77a5351a99e0304167f80036cbb537568cbb0))
* **release:** Add release notes for version 0.67.4 ([d3bcbea](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/d3bcbeab39a96e299fe419ec3c89dc6f8ffc00c3))

## [0.67.3](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.67.2...v0.67.3) (2026-09-08)

### 🐛 Bug Fixes

* **frontend:** Eliminate all CSP violations and implement global unobtrusive UI behaviors ([05817b6](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/05817b6f638426ebf81df810049b167d2687a3cc))
* **frontend:** Eliminate all residual CSP violations ([ea32b92](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/ea32b92ce805393fdade789d7ae0569933ff65ac))
* **frontend:** Secure exception reflection, fix timezone shift, and prevent null pointer crashes ([02eb667](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/02eb6672d9f081e16f0b43fe06beec1f80eb2d2f))

### ⚙️ Refactoring

* **frontend:** Implement lazy loading, SRI security, and strict CSP nonces ([c93de6b](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/c93de6b93e56e4ec8cb1a47bc0509199f860a6aa))

## [0.67.2](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.67.1...v0.67.2) (2026-09-06)

### 🐛 Bug Fixes

* **frontend:** Eliminate memory leaks, fix GA4 scope and resolve sorting bugs ([fd4b999](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/fd4b9999a393ade91a4ad276d8ee8b869c223e0a))
* **frontend:** Eliminate O(n log n) DOM traversal bottleneck and fix numeric sort logic ([ec1b1cf](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/ec1b1cfbf381b0df57d03390c983c3fb78048244))
* **frontend:** Fix delayed ReferenceError, remove dead code and add idempotent mounting ([eac1416](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/eac14167f1b9d3a81579fc0a5af7d73dde8821f6))
* **frontend:** Fix silent API failures, typos, and legacy inline JS ([1f89a95](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/1f89a952d88996e1590ba708a6c2d75f5b43778f))
* **frontend:** Patch XSS hole in ReleaseNotes and optimize DOM mutations ([c1f37cf](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/c1f37cf2f113b4a5d10372e9fd801e7377bbe701))
* **frontend:** Prevent DOM injection crashes and fix UI rendering glitches ([e3cd413](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/e3cd413539ac268dd80158ef00a3657df38b4de2))
* **frontend:** Prevent UI state corruption and harden HTTP status checks ([caccf25](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/caccf25c2c47e0981acdcbafbea25151b032d6c3))
* **frontend:** Release UI lock on silent clipboard failures ([467a33d](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/467a33ddf462b161deb73503a616dea6993ce4b3))
* **frontend:** Resolve timezone offset bugs and redesign honeypot architecture ([3bcb9b0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/3bcb9b08ef86e3dc433e1c70db50b7eff581c51a))
* **frontend:** Secure exception reflection, fix timezone shift, and prevent null pointer crashes ([421ad87](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/421ad8706b9864a24adb9aa8bced6c57021a6035))
* **frontend:** Secure JSON parsing and expand local storage safeguards ([9cc05f0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/9cc05f0c2f29a34352c8e2e1231695548ab711b6))
* repair deploy.yml ([3bdfc67](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/3bdfc67ff4831b3e56422860a0d521fd5aca1cb6))

## [0.67.1](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.67.0...v0.67.1) (2026-09-06)

### 🐛 Bug Fixes

* **frontend:** Fix cron execution bug and mitigate XSS risks ([c584db6](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/c584db6dc4d6433c37302e5170a66d87c8f44af5))
* **frontend:** Harden API robustness, fix external dependencies and optimize battery usage ([d944092](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/d944092b34a39ff2384db606c220b278e3a0da52))
* **frontend:** Resolve linter bugs and harden localStorage access ([6bfb990](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/6bfb99047718aea67369278e7d9b1f0575bd835f))
* **frontend:** Resolve linter warnings and improve DOM performance ([f8a6fbd](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/f8a6fbd35fc0a63ee6a322e2392853fd61075f2b))
* **frontend:** Resolve missing DOMPurify dependency and optimize memory management ([615de27](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/615de272072e1cc20d414df7344ac6de7ee67bf6))
* **frontend:** Secure HTML injection and optimize table sorting ([9fd81eb](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/9fd81eb85897e51dcc2c4579007c963d21872826))

### 📚 Dokumentation

* **releases:** add user-friendly release notes markdown files for versions v0.2.0 to v0.67.0 ([818bf6b](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/818bf6b0b558a0f664fe70eb9d9b80e50b02fbd0))

## [0.67.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.66.0...v0.67.0) (2026-09-06)

### 🚀 Features

* **admin:** Implement user-facing release notes modal with database tracking ([d3c7b52](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/d3c7b52bd23720167ce7f96f404658b4a8e1e102))
* **frontend:** Add manual trigger for Release Notes modal and separate read/unread logic ([96460a0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/96460a0e505aa0e5a4e58a752322c52df148d85b))
* **frontend:** Extract ReleaseNotes to ESM module and enhance UI ([c10106c](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/c10106c39b8b5614871fc0e969d99875ad1e9d82))

### 🐛 Bug Fixes

* **frontend:** Relocate "Was ist neu?" button to top navigation bar to fix layout breaking ([55c18fd](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/55c18fdfed4a37c69cb26de7b055e4b8670495ac))

## [0.66.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.65.1...v0.66.0) (2026-09-06)

### 🚀 Features

* **frontend:** Implement ESM cache-busting in build script and remove legacy SessionTimer import ([54d7fcf](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/54d7fcf7cd7ef9a607f4d248ab0d6466f198db10))
* **js:** Implement core ESM infrastructure and bootstrapper ([b3d5375](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/b3d5375db410e4fcbf025b9e92e45741c4ad0aa0))

### 🐛 Bug Fixes

* **frontend:** Add missing logout buttons to session timer modals ([2e6bfc3](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/2e6bfc33a3e5ffefc88e785cdc715a2c10abaab0))
* **frontend:** Apply critical XSS fixes and replace native UI alerts ([e7e1c39](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/e7e1c399860b904525f7760d1b94add8deea6104))
* **frontend:** Remove legacy SessionTimer import and prepare cache-busting ([271a95e](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/271a95e5d57741f7cd1c87ae7f1b26e344e0e6d9))
* **frontend:** Resolve avatar drag & drop submission and remove obsolete inline voucher toggle ([d6cbd0c](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/d6cbd0c2396bcfe074e5cacffe245d8ec99ea28d))
* **frontend:** Resolve HTML rendering in PermitForm and fix all Biome linter warnings ([970936a](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/970936a7f19f15a4e9bd634fb4269d262cf60371))
* **frontend:** Resolve HTML rendering in PermitForm and restore robust permission matrix ([cabb9d0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/cabb9d0b67e112e71f9c381305bb3b2f28597012))
* **frontend:** Resolve remaining Biome linter warnings and Intelephense error ([6a5df27](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/6a5df2798d4ce9ee3966f30eb40085c8447091de))
* **frontend:** Restore automatic CSV processing on drag & drop for Bank Import ([0e4aa88](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/0e4aa88fd815683f7238e6c6778274416f0de046))

### ⚙️ Refactoring

* **build:** Simplify and generalize JS minification script ([e703662](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/e7036625feb64dc8136749b04830bc2f91e969ac))
* **js, phtml:** finalize ESM migration and remove all remaining inline scripts ([a0be603](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/a0be603b6db8ce48269839261317057ac15f3a31))
* **js:** Consolidate permit form logic into unified ESM module ([a92f4d7](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/a92f4d72dd8547aa3934ea4a6e54ef51e3603d7c))
* **js:** Extract inline scripts into modular UI and Core components ([f213b76](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/f213b7612c332a2909b3baeef92e1e26955fe91b))
* **ui:** decouple JS logic from system and voucher tabs ([127f384](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/127f384917f6e4ea5b50757832189c33d61355ef))
* **ui:** extract chart stats, bank import and dashboard navigation into ESM modules ([eef5bf6](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/eef5bf6b1c662345422220e23e0de62e98b5b753))
* **ui:** extract password toggle and system tools into ESM modules ([341a406](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/341a4061620f95c963472f1487d0945b4ec48a15))

## [0.65.1](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.65.0...v0.65.1) (2026-09-04)

### 🐛 Bug Fixes

* **storage:** Allow Check and Print actions to resolve archived and cancelled permits ([74f4e4c](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/74f4e4cc11fe0b631a9b2ff796e2f3237b867534))

## [0.65.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.64.1...v0.65.0) (2026-09-03)

### 🚀 Features

* **security:** Add server-side date validation to block retroactive bot submissions ([0b3dcb7](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/0b3dcb777808bfaccee7c13f677160b35131dbda))
* **security:** Enforce space character in name field to prevent single-word bot submissions ([49f2d1d](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/49f2d1d26392cd3907b0426f24f9470ec7a40682))
* **security:** Implement custom email blacklist and enforce verified pending cleanup ([e90e340](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/e90e340983924abf1f2a71f4790341e09b203334))

## [0.64.1](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.64.0...v0.64.1) (2026-09-03)

### 🐛 Bug Fixes

* **frontend:** Resolve empty legal pages and fix URL routing fatal errors ([829131b](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/829131bba78099d3fda4608737ca329d43b51e03))
* **frontend:** Resolve maintenance fatal error, empty legal pages, and middleware routing ([485b92b](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/485b92bd3728043a4b2e6327b4da924cfa589352))
* **frontend:** Resolve ParseError in HistoryCancelPermitAction ([1a893af](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/1a893affd0742f036d6ef80a90d1f5619f89f64d))
* **frontend:** Update active tab logic in header and resolve maintenance 404 errors ([aa819ed](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/aa819ede9963c6faf71889c240c4b1eac5f6b20c))

## [0.64.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.63.0...v0.64.0) (2026-09-03)

### 🚀 Features

* **admin:** Add manual trigger buttons for all system cronjobs ([7e9a7d7](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/7e9a7d7bb601b20e82dcddeac2c726ae5b1c3751))
* **frontend:** Add robust session timer, cancelled price column and email word-break ([56edd06](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/56edd06a3bf1809ba68b3e61170a66e97b351253))
* **mail:** Implement priority queue system and fix frontend UX bugs ([dde938c](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/dde938ce56e338f173549bab9e7aac87694736f8))
* **mail:** Implement priority queue system for email dispatch ([916c18d](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/916c18dc7103e2d75a1b39324a18c0212d97f7dc))

### 🐛 Bug Fixes

* **admin:** Resolve 404 errors on form submissions by adding explicit action routes ([a78b959](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/a78b959a8e1041964da5842912b4dfa33133a761))
* **admin:** Resolve profile form actions, add floating refresh button, and fix date sync ([7964bea](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/7964bea8ba0b3ac238953a623cee658c4b31b016))
* **app:** Remove Pseudo-Cron leftovers and implement immediate mail dispatch ([6a98351](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/6a983513c0063b53934cccb4f5bd59942ef62468))
* **core:** Correct log path for BankImportService and clarify cronjob usage ([000b63c](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/000b63c3abc89fc2ffe195e6bf76c3cae0f19b92))
* **core:** Resolve profile security loophole, table layout bugs and implement email aliasing ([a553f6b](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/a553f6b4074fdd5b1e04515cd19ab365e7d2e333))
* **core:** Resolve TypeError in PermitFilterService by accessing TemplateKey value ([b0324c3](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/b0324c37b26e27cb05d429aa2983fcf6b48e1bc3))
* **frontend:** Enforce fixed table layout and update payment status badge colors ([2c9990f](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/2c9990f8d47dcce10ab735e8f570f49d2eea65de))
* **frontend:** Resolve data prefill bug on edit and add admin refresh button ([c2d1401](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/c2d14017b56fab47979f1fc3a573dcc4c49fdaa6))
* **infrastructure:** Rename legacy group column to role_id in users table ([9898494](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/9898494841ea89c2c765e6de106387c2bf802dda))
* **mail:** implement global asynchronous mail queue trigger ([a918132](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/a9181324a950d0b7b826959e23412441198f9915))
* **mail:** Resolve silent crash in ProcessMailQueueAction caused by closure signature mismatch ([ba540b2](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/ba540b21369c5e206a0dd11a5617504025f4ae25))
* **mail:** Resolve undefined sendMail method and fix SQL order clause ([eddd63d](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/eddd63dbaa7e51406cd39b5cbe9b52e77a11842c))
* **ui:** Resolve empty/white filter reset button in audit log tab ([3568fd8](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/3568fd8bf68c45dfd4f30ba8b55f3ef89e9023d7))
* **ui:** Resolve missing favicon path in print views and fix state toggle bugs ([dae920c](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/dae920c5c0ffe101396039ee71184266a7c3b187))
* **ui:** Resolve solid white box issue on floating refresh button icon ([38bd5f5](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/38bd5f5e592ce7e3856c6e82e234cbf0f232d223))

### ⚙️ Refactoring

* **mail:** Remove synchronous mail dispatch workaround in favor of pure cron queue ([e2a4090](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/e2a4090bfef6021fa7dc3a172ca00d68621ca6df))

## [0.63.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.62.0...v0.63.0) (2026-09-03)

### 🚀 Features

* **admin:** Finalize Generator & Export architecture with full data coverage ([27b41a5](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/27b41a593efc95e629d2b24f6a1f8c47a59a0e14))
* **admin:** Support custom permit purposes and resolve strict linter warnings ([e59f265](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/e59f265e96984709566023261be758f6489c2ca8))
* **finance:** Automatically approve free permits and implement manual payment toggle ([32ffb60](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/32ffb6018c4e278ec9996de066421be17a745bde))

### 🐛 Bug Fixes

* **ui:** Remove target="_blank" from export links to prevent browser tab flashing ([5ee99bc](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/5ee99bc51760c9a38c9805e924f2470155ee6659))
* **ui:** Resolve cramped layout in manual permit generator ([1ce3c83](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/1ce3c83a9b2f0f2be51eda9607d8bbd3b8ca365d))
* **ui:** Restore exact KGA utility classes for generator tools to fix broken layout ([a46126a](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/a46126ac28ab31721fee48cd94a4c5191b0c65c1))
* **ui:** Restore exact KGA utility classes for generator tools to fix broken layout ([dbc9f43](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/dbc9f4373989f071544258ed4bd0538c9038aa67))

### 💎 Styling

* **quality:** apply automated code styling, rector modernization, and formatting fixes ([63665df](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/63665df49981e6d13226e8cd97be7d7628503885))

### 🧹 Chore / Maintenance

* **deps:** bump fast-uri in the npm_and_yarn group across 1 directory ([35af901](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/35af901d8dc3f3b99047271becb43380178da01c))

## [0.62.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.61.0...v0.62.0) (2026-09-02)

### 🚀 Features

* **finance:** Add dedicated CSV export for aggregated financial statistics ([8169101](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/8169101f7adc08ac04a5e5f0f812ebd3ca7ea073))
* **finance:** Overhaul data export for accounting software and statistics ([0fe3cf7](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/0fe3cf7f76ccd07ae2b25fbaa47a3e00d6f5a0fe))
* **maintenance:** Port advanced Backup & Restore architecture from TwoKinds to KGA ([328179e](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/328179e68fb9c96712c451c58bc5b52cdd43c430))

### 🐛 Bug Fixes

* **backup:** Resolve "unknown target" error in manual backup creation ([f074603](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/f0746034ea0459925a9cce104750ac405be601da))
* **core:** Remove fatal JSON fallbacks and obsolete migration logic ([dd1c52e](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/dd1c52e9ae6c112a0ead40cf745cd3e826367b99))
* **core:** Resolve abstract method fatal errors by removing import() from interfaces ([7e27c69](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/7e27c6902305c9c028a1dfc905d3d455eea454a4))
* **core:** Resolve Intelephense undefined method errors for BackupService and Config ([d533f0c](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/d533f0c1d2539346e36888a24544ceada50daa53))
* **finance:** Correct file extension and handle German umlauts in export filenames ([b83805d](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/b83805db8f46f17d449dd528ec5a7c729e3a4c77))
* **storage:** Implement getArchivedPermits in MySqlPermitArchiveRepository ([05d5b52](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/05d5b5258074baf290f4e53157799d2953457099))
* **storage:** Remove obsolete getBackupData method from BackupService ([488d23d](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/488d23d30ed74bdea68072c82d324d465cf12321))
* **ui:** Route export buttons correctly to the dashboard_export endpoint ([ef3aac4](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/ef3aac44465023946e6f277edc708815d414fcc4))

### ⚙️ Refactoring

* **maintenance:** Execute ultimate cleanup of legacy migration code ([fa7228e](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/fa7228e7643a6f0fcf794e12f21f4f62e2702561))

## [0.61.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.60.0...v0.61.0) (2026-08-31)

### 🚀 Features

* **admin:** Separate system maintenance and backup tools into dedicated tabs ([403c019](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/403c0194bdcd783ec90ae76f39cf58822aca17eb))
* **finance:** Implement intelligent payment reminder system with cooldowns (Phase 4) ([f4ab27c](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/f4ab27cbe889d551e258d88e5dbc182b3943c48a))
* **finance:** Implement simple mode for automated CSV bank imports ([7381279](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/7381279d967f279a168c9938b1a1d079c480c5b0))

### 🧹 Chore / Maintenance

* **config:** Finalize configuration files for pure MySQL and cron architecture ([8f4cadb](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/8f4cadba51e8cd80f8a2f4013e1790abf1eca9cf))

## [0.60.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.59.1...v0.60.0) (2026-08-31)

### 🚀 Features

* **cron:** Split monolithic cron into isolated microservices (Phase 3) ([5d72409](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/5d724095076e05ebe452b6fc96acb74b120578eb))

### ⚙️ Refactoring

* **storage:** Enforce MySQL as single source of truth and remove JSON fallbacks ([894f3bc](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/894f3bcda6ec1522796a26fdd4a2f1b01ba16f51))

### 📚 Dokumentation

* **core:** Schedule advanced payment reminders as Phase 4 and execute Phase 2 ([5b9e068](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/5b9e068a1f1d14bd7457e70dc429d0a503b56347))

## [0.59.1](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.59.0...v0.59.1) (2026-08-31)

### 🐛 Bug Fixes

* **core:** Resolve routing cache issue and broken alert partial includes ([33601d0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/33601d0e909b0e287b566ec4614842547e9a74c8))
* **frontend:** Resolve 404 error on verify route and harden email validation ([a572b69](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/a572b69a3f02cab367b1335cdead0f79541d2e85))

## [0.59.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.58.1...v0.59.0) (2026-08-30)

### 🚀 Features

* **security:** Implement dynamic disposable email list with auto-sync ([6d3b192](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/6d3b1928eaccce136fdee5507cfb9de4765fa919))
* **security:** Implement Phase 1 native anti-bot and email validation services ([bb030c6](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/bb030c6f883981bc5ab10671864e2fdfbacbf823))
* **security:** Integrate rate limiting for form submissions (Phase 2) ([8ed71d1](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/8ed71d1d592f23ae9c707931b9599e26137e198d))

### 🐛 Bug Fixes

* **mail:** Resolve Intelephense signature mismatches in SmtpMailService ([114c367](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/114c367a35b05984f77d168fa449fda8eda3790a))
* **mail:** Resolve undefined array key 'reply_to' in loadLogs ([7715a37](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/7715a371764ba499ef4740f76965a840a26a39e8))
* **maintenance:** Make SQL migration runner robust against Bootstrapper collisions ([205ceb2](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/205ceb273cce469f87d1362b79c2c0f7babb51bc))
* **security:** Finalize anti-bot measures and add missing Reply-To header ([7e80f58](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/7e80f58909c47a77d2a9ad49fa26ea40364d37c7))

### 🧹 Chore / Maintenance

* **security:** Evaluate database vs file storage for disposable domains and init Phase 3 ([a48b1cd](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/a48b1cd889d9db8700959f0638e9a47d309db2c0))

## [0.58.1](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.58.0...v0.58.1) (2026-08-30)

### ⚙️ Refactoring

* **architecture:** Finalize GitHub Actions update flow and remove legacy migrations ([29313f5](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/29313f50128d0e370cb05a93a36d9f1c26099cb0))
* **architecture:** Remove legacy in-app updater in favor of GitHub Actions ([cce93ed](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/cce93edc2a3803d876f6066bd50104ba8baa7c6d))

## [0.58.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.57.1...v0.58.0) (2026-08-30)

### 🚀 Features

* **admin:** Auto-check child permissions and remove JSON storage engines ([97ef5a2](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/97ef5a2fecf63f4c46ad2dd67375d2f3fc00223e))
* **admin:** Simplify permission tree logic ([fadea2e](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/fadea2e4d5d08694508313d470981e49c56bd6bc))
* **core:** Implement Phase 1 - Advanced Config, Bootstrapping & ActionRegistry ([afa9441](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/afa9441fa8d07ba87c4f6aae916aed97d5bd1119))
* **migrations:** make update system and table renames bulletproof ([0df8b6f](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/0df8b6feef5dbcf2c35e956e04a44aa62acc30d7))
* **roles:** implement permission matrix logic and UI modes ([0d4111b](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/0d4111b83a688a64a1b239342f5156002ce51e23))
* **scripts:** Add raw collection script for LLM context without token optimization ([f52d7ef](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/f52d7efa04c951ab1db6e3a1bfa321e49b693716))
* **security:** Provide migration script to flatten role permission keys ([16fed67](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/16fed67412a62cf974abc53f3a714f39ed2337d8))

### 🐛 Bug Fixes

* **admin:** Fix hierarchical checkbox synchronization in permission matrix ([772bb17](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/772bb1782b7c63b5bb28097d5a07f00dc1d4de59))
* **admin:** Perfect permission tree JS logic and visual states ([62ecc20](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/62ecc20744009436917915305d63fd006189c941))
* **admin:** Perfect TwoKinds permission matrix logic and remove artifacts ([06f861d](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/06f861d7bba0016a4e662b0f8536251c8fa54806))
* **admin:** Remove legacy CSS locking classes causing ghost-graying ([b6f2bd0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/b6f2bd00eac73e0edbe38c0c5fab2a28b444a4be))
* **architecture:** Supply missing traits, update repositories and centralize routing ([21de4da](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/21de4da78f03d8077927c8873f8f1f0d02bdc3ae))
* **architecture:** Upgrade TemplateRenderer for layouts, implement AssetHelper and fix 404s ([695743e](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/695743e38d9c69c2b473412dfd213a438e92b0e8))
* **core:** Bind AssetHelperInterface in DI Container to resolve 500 error ([31c4dee](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/31c4dee53dcfd453fbd49156cc690fe1a2af74f5))
* **core:** Provide Sanitizer, EntityHydratorTrait and fix remaining Role bindings ([1ee9fe2](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/1ee9fe2c18865f152bbb6d064f361a97ddd1954b))
* **core:** Resolve base_url slash issue, introduce AssetHelper and migrate Group to Role ([329218e](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/329218ea73d40b26d121ecf851cf08b876372f89))
* **core:** Resolve missing classes and interface methods for routing ([1d814a6](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/1d814a6787ef2a5afeee8d5b35e182e571e619b4))
* **core:** Resolve Route attribute, move cache to root and clean up residual group references ([48ada61](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/48ada617e0be36cdbfc48939d5a2715e8e018c3b))
* **frontend:** Finalize template URL sanitization and ensure `??=` operator compatibility ([beb6f51](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/beb6f51011da04516dcb4bbb111968ce2e43f90f))
* **frontend:** Resolve missing partial includes and undefined vehicleConfig ([07a663f](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/07a663fddd01c0f3649738ff3a9434a79a85d54e))
* **infrastructure:** Resolve RouteCacheInterface error and migrate JSON configs to PHP ([d310a2a](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/d310a2aaf478bbdc3fedaecd8898a0b55d231c6d))
* **mail:** Remove JSON fallback traits from SmtpMailService to fix autoloader crash ([356a5b2](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/356a5b2ffc905e153cdae787473c1e7e657d6ea0))
* **permissions:** Clean up redundant logic after permission flattening ([ccca951](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/ccca95149e80a2d03758148d71f734abeb486988))
* **permissions:** Redesign permission tree logic and resolve storage crash ([51aab1b](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/51aab1bfc01c9f5e8e81bee054067afc84bff5cb))
* **roles:** prevent permissions from vanishing on uncheck in focus mode ([d4f3faf](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/d4f3faf6a55a48a87ade8ca7e76ded576ce697f8))
* **routing:** Add .htaccess for Front-Controller and update main Action routes ([0a6d8e3](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/0a6d8e3fca5d4ab49f090f9d3ce33ea6910809b7))
* **routing:** Add GET handlers, restore /api/ prefixes and fix remaining RoleRepository uses ([c8f186a](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/c8f186af9c4a75b6a59b58da1d03bf43982648b5))
* **routing:** Resolve 404 errors for Admin Login and API endpoints ([9829a21](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/9829a2194f579f97e43d9ce865a3b716ae655609))
* **routing:** Resolve 404 on index, add maintenance lock logic and backdoors ([79459c1](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/79459c17e737ffa4de7dc6072f5c1fcc515402d4))
* **routing:** Separate combined HTTP method attributes and update legacy print endpoints ([4afacbd](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/4afacbde27f65f177bdbbe7324e93860e74e0dcc))
* **scripts:** Optimize code dump exports for processing using Markdown format ([ef3d79c](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/ef3d79cbd05e4093dabed36964c0469983198daf))
* **security:** Add Sanitizer, fix container bindings and move logs to root ([3abd4d7](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/3abd4d702ac7ecaa9ac14b8a98dd9fc22f67590f))
* **security:** Complete Role migration, provide missing DTOs and fix Intelephense warnings ([fe09700](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/fe09700e3e9e01f649f55d8eb92e983e2d054e45))
* **security:** Complete Role migration, provide missing DTOs and fix Intelephense warnings ([ad4abf9](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/ad4abf9adcbbea1a6f4b504c727eb67ee4f6588b))
* **security:** Implement zero-trust CSP and resolve missing URL slashes ([64666a3](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/64666a3030777a26930ada763cad0b80fd2668a5))
* **security:** Migrate Group to Role in Actions, update Middlewares and Routing attributes ([cbbf0e4](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/cbbf0e4ff35a70a84dec7806a8ffaa5b7fc5f15d))
* **templates:** Add explicit action targets to POST forms across admin and frontend views ([d768693](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/d7686934da6453521316ea66861b352f744bbaef))
* **ui:** Clean up redundant permission checks and logical groupings ([f76d404](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/f76d404c249eb006dad2bfe9491d4bde2c0c462b))
* **views:** Resolve getGroup() error and migrate PHTML templates to Role system ([bc05fa9](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/bc05fa9035cde12b5c1758c3b74311d66454feca))

### ⚙️ Refactoring

* **architecture:** Deprecate in-app updater in favor of GitHub Actions ([235f493](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/235f4931fe06858fc6dc0d543ce5b0f0d86e7bb4))
* **architecture:** Restructure Action directories and implement Master-Layouts ([a83852e](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/a83852eda44d9034c3033fa2046ea8f067032831))
* **core:** Modernize PHP syntax, enforce strict typing and align code style ([067ea35](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/067ea35701c044d0f5356207ce9e1ab89794ac91))
* **security:** Complete migration from groups terminology to roles ([1dcd964](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/1dcd9643b065b2496960ad870cabf20d0145f9a0))
* **security:** Flatten permission registry and remove legacy JSON engine ([5dfc4af](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/5dfc4af0c45f5c529ccaaf82ba6e5e26dae7764a))
* **security:** Remove obsolete generator-tools view permission ([578e545](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/578e545ded796d8cd8f70195fb68cb2c583508e0))
* **templates:** Implement TwoKinds layout architecture and reorganize views ([e12ce22](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/e12ce2251a093a6f639a3871e8670e0120567f34))

### 🧹 Chore / Maintenance

* **migrations:** Prepare transition to pure SQL migrations ([800cd8a](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/800cd8a1a6cfd021c953535f9ac4ed3bd044d48b))

## [0.57.1](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.57.0...v0.57.1) (2026-08-23)

### 🧹 Chore / Maintenance

* **finance:** Isolate bank import logs into dedicated file ([2591196](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/25911961c683b752cc74131c4c7db16eef5ee4ce))

## [0.57.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.56.0...v0.57.0) (2026-08-23)

### 🚀 Features

* **core:** Supercharge CSV normalization for bomb-proof bank imports ([261c35f](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/261c35f3f3a982eb20ae8cadf96c45bb2beb2776))

## [0.56.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.55.4...v0.56.0) (2026-08-21)

### 🚀 Features

* **core:** Add comprehensive diagnostic logging to BankImportService ([c102e92](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/c102e92acb43a7e3b40ab89867dea6f13a9a8fbd))
* **core:** Prioritize Berlin license plate formatting in ambiguous scenarios ([d6feb1b](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/d6feb1b5c09959c2f4d61a395b397e2d53157e81))
* **finance:** Add code-level details to bank import summary and audit logs ([618b3ef](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/618b3efe44e07db3dd50823c91cb86143b358171))
* **finance:** Include detailed failure reasons in bank import flash message and audit log ([a16a0f5](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/a16a0f56e18c647cf8894eb7bc5843a6dfd740d5))
* **infrastructure:** Enhance CSV import logging and segregate mail queue errors ([b2b9b50](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/b2b9b50634866a58bf33af76052ecc755a37b387))

### 🐛 Bug Fixes

* **application:** enforce strict domain validation on voucher prefill data ([154d535](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/154d535e6c425b69e12653983b45e52bfc3424a1))
* **application:** propagate Value Object validation errors to frontend UI ([63d7063](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/63d70634cc73aa98296e2f76756f7fa629c9b2b9))
* **application:** resolve Intelephense P1006 type mismatch errors in edge controllers ([52334b9](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/52334b971884df3aa8ccf5edd4fb08e9abdd8020))
* **application:** resolve strict type errors in hash_hmac and substr functions ([3ebe198](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/3ebe198a9bc86ddb1db8c6b0e3e431752016cec7))
* **application:** validate license plates at the application boundary to enforce fail-fast ([a91aaa4](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/a91aaa4cd5ead40418d188072f2c5cf638ffb91e))
* **core:** close validation bypass during permit request modification ([0e1fe73](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/0e1fe7371b3320d5985cab18197422cda350ebc3))
* **core:** Relax license plate validation to support international formats ([00b957f](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/00b957f7301658f6e5e70ccf43749954c892a230))
* **core:** Resolve Intelephense P1006 type mismatch in BankImportService ([a978598](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/a9785982e6de55ecdcd7c6924261454ab91539fc))
* **core:** Resolve strict type errors and object-as-array-key bugs across application ([ce5afe4](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/ce5afe49d47af55869311ea8883425d172abf000))
* **domain:** enforce max_plot_number business logic boundary during voucher generation ([82204fe](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/82204fe2f6ab3604febf8f2ad45158063f502241))
* **domain:** enhance VO validation for LicensePlate fraud and PlotNumber limits ([5722ce3](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/5722ce35dda1b589123a564a629f7302c38682fa))
* **domain:** implement self-healing for legacy template keys ([f92fd89](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/f92fd89691ab48cae9d2b4f1b4125588f90ee6bb))
* **domain:** implement strict anatomical blueprint validation for LicensePlates ([87e0756](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/87e0756ec32c769f744cb77f88d22f012a5a8c54))
* **error-handling:** resolve JSON spew on form submission and harden type safety ([1e72f87](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/1e72f87e9bdf90705e69c13c9a2bac2638014e33))
* **frontend:** Sync relaxed license plate validation to JS handlers ([106f48f](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/106f48fab9cb2639e213c4fc8e34f6951f33b13f))
* **infrastructure:** handle legacy anonymized data gracefully during hydration ([5904e21](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/5904e218ce68a1355deef25f9583ebf24fe388a0))
* **infrastructure:** Resolve UI breakage and MAC CSV compatibility in Bank Import ([b799a2c](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/b799a2c769b7903efc75d8084ab87b324816cf46))
* **infrastructure:** satisfy strict TemplateKey requirement in MailQueueService ([00dddb5](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/00dddb50a4d7a72c0e0622bb29fdf34445391e85))
* **presentation:** preserve admin login credentials on authentication failure ([7978be1](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/7978be16d897fd504e4fd5c75e0ad0a2aaff5518))
* **presentation:** preserve form input data when Value Object validation fails ([75fd76a](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/75fd76ac7fcca2bf92526a490b79b187e98e2100))
* **presentation:** resolve TypeError on VoucherCode array indexing in dashboard ([0586617](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/0586617630a228d76593a69d9ad1aa9f8b093ecd))
* **scripts:** prevent deletion of PHP 8 attributes in token optimizer ([29f6fd9](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/29f6fd97bdd628fbc7830c12458e29105d7c24d3))
* **security:** resolve CSRF timeouts and retain form data on session expiry ([569928a](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/569928a2c3195850bbe701749ee792d38b53c762))

### ⚙️ Refactoring

* **api:** implement dedicated lightweight session heartbeat endpoint ([212664d](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/212664dffc3c01e6c55c4f9045c8c677eec4b558))
* **config:** normalize template keys to underscores universally ([4da40a6](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/4da40a6bcc568291782ccb58e4ed2eacbc5f39b7))
* **core:** integrate Value Objects into domain services ([c9a47ce](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/c9a47cebc42ba475a6892cf82a15bf3afe6a9417))
* **core:** migrate PlotNumber to pure integer with automated schema update ([e365518](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/e365518b8ce2a8480982f998c663f7f3f0266ba7))
* **core:** Modernize PHP syntax, enforce strict typing and align code style ([d689c32](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/d689c323e28b5b2bc059afed52671fbec2ead61a))
* **domain:** enforce strict DDD validation on existing Value Objects ([ad9c89d](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/ad9c89d49c1b51d836cdf3b4a34413f858879a7e))
* **domain:** enforce Value Objects across all Domain Entities and Core DTOs ([b35f746](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/b35f746b007f8822a608fcbeaaa2f66c2c91cebb))
* **domain:** introduce new Value Objects to eliminate primitive obsession ([a6b2d81](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/a6b2d816790b46e3a91f3418aaa669e3118fa547))
* **infrastructure:** complete phase 5 by mapping Value Objects to storage layers ([53f5974](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/53f5974237913458f98025781008edff56e948fd))

### 🏗️ Build System

* **deps:** bump actions/checkout from 7.0.0 to 7.0.1 ([cce8558](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/cce8558f36b80ab063adcaecb9fd5d8af73b9f53))
* **deps:** bump actions/setup-node from 6.4.0 to 7.0.0 ([12f679b](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/12f679bf49223c0bb770c200cd506ee1b6ba740b))
* **deps:** bump softprops/action-gh-release from 3.0.1 to 3.0.2 ([98be978](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/98be978e4bd23c42409344e265f70bd96c1b2a3d))
* migrate release-it pipeline to ES modules and update changelog generator dependencies ([fdb026f](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/fdb026f03618303cbd8cec07a1ea35327ef0c305))

## [0.55.4](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.55.3...v0.55.4) (2026-07-07)

### ⚙️ Refactoring

* **architecture:** enforce dependency inversion and ... ([3e5d805](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/3e5d805b340482b9e529cbbb0c0048159da18a8f))
* **architecture:** fix layer violations and optimize deptrac ruleset ([53327a0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/53327a0ee03f5c5e66aadb73e45bf398d2d7123a))
* **core:** remove dead code and unify authentication middleware ([b08a040](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/b08a040d83d218e8bc766072ac5a1c74d802c8f5))
* **view:** remove legacy TemplateRenderer and enforce single source of truth ([706dca7](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/706dca73375a22f0559e37286f4198b6315b9c24))

### 🏗️ Build System

* **architecture:** fix invalid regex pattern in deptrac ruleset ([d23b395](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/d23b395b248ffbdc5e915a0056ddd6e7d01c715d))

## [0.55.3](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.55.2...v0.55.3) (2026-07-06)

### 🐛 Bug Fixes

* **bootstrap:** resolve fatal error on static call to non-static JsonHelper ([e5a8ecc](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/e5a8ecc3c33c9fb4976e8d484de704400243903c))

### ⚙️ Refactoring

* **architecture:** enforce clean architecture by decoupling application from infrastructure ([d6fd8b7](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/d6fd8b7b41d656cbb2f8640077c3e483bfedcab7))
* **bootstrap:** sort infrastructure provider and update architecture ruleset ([659d3ab](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/659d3ab4e15eb9db5e40ebd6df0e55674f7c3a6b))
* **storage:** enforce dependency injection for JsonHelper across all repositories ([dd2ef41](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/dd2ef411d782b83cb78e9c3537c363f2b288adb1))

## [0.55.2](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.55.1...v0.55.2) (2026-07-04)

### 🐛 Bug Fixes

* **dashboard:** resolve execution order bug preventing archives from appearing in tabs ([2bee4e0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/2bee4e01923a3a1e96c2ff965f106127c8160a22))

## [0.55.1](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.55.0...v0.55.1) (2026-07-04)

### 🐛 Bug Fixes

* **templates:** add missing PHPDoc annotations for template variables ([78bfd60](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/78bfd6079173ac726f3a841f85232b402cc29cfc))

## [0.55.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.54.2...v0.55.0) (2026-07-04)

### 🚀 Features

* **dashboard:** integrate lazy-loaded archive stats and implement semantic sorting ([5dd9baa](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/5dd9baa776ea6b0da51e14e4500d5b28fcf269f6))

## [0.54.2](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.54.1...v0.54.2) (2026-07-04)

### 🐛 Bug Fixes

* **config:** implement auto-heal for missing storage configurations and add audit_logs to backups ([9a644dc](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/9a644dcdddf92dd9161e1a279086cfd04b1b8167))
* **maintenance:** patch missing tables in backup loop and migration UI ([21b1c8e](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/21b1c8ea31251ed7afe6595321ba1237705eabbc))

## [0.54.1](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.54.0...v0.54.1) (2026-07-03)

### 🐛 Bug Fixes

* **audit:** add logging for session extension and plot owner logouts ([5d73aec](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/5d73aecfd6ff91aad0032a897ea3c521976f7a19))
* **audit:** allow logging of public user actions and remove restrictive admin-only condition ([a1933fe](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/a1933feba917b8c2e1476c809cd42ed4f7b692cc))

## [0.54.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.53.0...v0.54.0) (2026-07-03)

### 🚀 Features

* **security:** implement comprehensive Audit Log for administrative actions ([57b834e](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/57b834e6bf5cc350517b103262fe6fda3975c2e8))

## [0.53.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.52.0...v0.53.0) (2026-07-03)

### 🚀 Features

* **security:** implement comprehensive Audit Log for administrative actions ([651b4b0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/651b4b0aaeb742a873e5210164e9c7ce696e614f))

## [0.52.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.51.5...v0.52.0) (2026-07-03)

### 🚀 Features

* **finance:** add bulk payment approval and fix UI/UX issues ([984db8f](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/984db8f3a196942d3a0a34a983ec69ea27c4aeb4))

### ⚙️ Refactoring

* **routing:** implement automated action routing via PHP Attributes and Universal Factory ([d30a7a3](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/d30a7a3659b54dea2842a51555c4c8e0b50b26ce))

## [0.51.5](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.51.4...v0.51.5) (2026-07-03)

### 🐛 Bug Fixes

* **api,core:** bypass API CSRF for GET requests and resolve Enum type safety issues ([e6a64fb](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/e6a64fbb236a5d9007866ad1debd8e7765766658))

### ⚙️ Refactoring

* **core, ui:** complete migration to Post-Redirect-Get PRG pattern, enforce strict type safety ([5b3e4ad](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/5b3e4ad1418c4479274c5393825f125fec6b2e12))
* **core, ui:** complete PRG migration, enforce strict type safety, and patch dynamic SQL bugs ([cdf2cd5](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/cdf2cd5df1c3fd0a725885c77f58421a24b31c58))

## [0.51.4](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.51.3...v0.51.4) (2026-06-29)

### 🐛 Bug Fixes

* **api:** bypass CSRF validation for GET requests to unblock external cron jobs ([27c32f8](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/27c32f85b25a64c43174568c5fe4d836e1b0eb80))

### 📚 Dokumentation

* **repo:** overhaul project documentation, architecture guidelines, & define proprietary licensing ([955633a](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/955633a386b23f71f95d87eb912887f88c3bca58))

## [0.51.3](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.51.2...v0.51.3) (2026-06-28)

### ⚙️ Refactoring

* **core:** deploy DynamicSqlTrait across all MySQL repositories and purge concrete DI bindings ([8038b9b](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/8038b9b01526951dc192631620558739d10812f8))

## [0.51.2](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.51.1...v0.51.2) (2026-06-28)

### 🐛 Bug Fixes

* **storage:** resolve PDO HY093 exception during permit creation and persistence ([7e7329e](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/7e7329e3113db2355ef5a1a1d378ef4549a1c679))

### ⚡ Performance

* **mail:** implement 10-tier priority queue and split batch limits for web and cli processing ([d8c5533](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/d8c5533686fc77e5c8d50775324ed1bfd3768b82))

### ⚙️ Refactoring

* **core:** implement dynamic SQL generation and background session heartbeat ([e6d4c09](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/e6d4c09bb0979753c56bac3ace197333a133e2f9))
* **mail:** externalize hardcoded mail queue processing limits to JSON configuration ([98b0489](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/98b04899dd1b9d3facc7b1c38d033b9e04bc045d))

## [0.51.1](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.51.0...v0.51.1) (2026-06-28)

### 🐛 Bug Fixes

* **core:** resolve PHP 8+ parameter deprecation in UpdateMigrationService ([fa8c6ca](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/fa8c6ca7145f8eacd54c301bef03167c7fca8db7))

## [0.51.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.50.1...v0.51.0) (2026-06-28)

### 🚀 Features

* **core:** implement permit cancellation logic, anonymization and archiving ([c9352cd](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/c9352cd37dc6b93f49229eb713cd3fb616c24838))
* **core:** introduce dedicated storage and dashboard tab for cancelled permits ([28d2da4](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/28d2da4fc0d7dbe5fde0696c2ea42374c8cb04f5))
* **core:** prepare domain, database and mailing infrastructure for payment reminders ([c9ac252](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/c9ac252c561b79f7b8e0836df8d9b1d590bc89a8))
* **cron:** dispatch automated payment reminders via pseudo-cron scheduler ([a133045](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/a13304593bc837438b83725a059adf01778a7a06))
* **frontend:** implement user-facing permit cancellation in history tab ([5113cca](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/5113cca461c75a912988230353c9874f627d1f53))
* **payment:** implement dynamic due date calculation for permits ([d14ed8b](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/d14ed8bb301187126c1253867369a931145d2426))

### 🐛 Bug Fixes

* **schema:** apply safe array access to prevent migration crashes and optimize reminder index ([da25088](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/da25088e8d096a4807a60d01b1d97443709b7ab6))

### ⚙️ Refactoring

* **storage:** migrate configuration to JSON and centralize schema definitions ([340f0a3](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/340f0a32b7fd6d9dbae420bea57529ba18a4feac))

### 📚 Dokumentation

* **config:** update system manual and enhance JSON metadata descriptions ([60e6067](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/60e60678b4a959ac0275e2b0f5ac4d31e4530125))

## [0.50.1](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.50.0...v0.50.1) (2026-06-26)

### ⚙️ Refactoring

* **dashboard:** dashboard sorted ([d22bb6b](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/d22bb6b58c4d3e58cf44d4a565025d7b969d36b0))

## [0.50.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.49.14...v0.50.0) (2026-06-24)

### 🚀 Features

* **finance:** add dynamic data row preview to banking import layout wizard ([3a0c43b](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/3a0c43b8f8c4a340ec578c3f0f535945476571df))
* **finance:** implement multi-payment bank statement import ([4dbb0f0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/4dbb0f082abcf7c392a8062d60190d95a7fd0614))
* **finance:** introduce automated banking statement import engine... ([000cb24](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/000cb248745362511aa04daf26c9ec8c20f3050b))

## [0.49.14](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.49.13...v0.49.14) (2026-06-24)

### 🐛 Bug Fixes

* **pricing:** add missing sharing vehicle pricing to prevent 0 euro calculation ([6635ead](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/6635ead7f98e8aa0f87efe386a24c20dcba6ec2a))

## [0.49.13](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.49.12...v0.49.13) (2026-06-24)

### 🐛 Bug Fixes

* **architecture:** resolve ADR leaks, enforce DTOs, decouple infrastructure from Domain ([66d6763](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/66d6763dee4551238ba946b60f1bf1ce64ff0ae9))

## [0.49.12](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.49.11...v0.49.12) (2026-06-24)

### 🐛 Bug Fixes

* **auth:** prevent 500 error on profile password change and gracefully handle token mismatches ([ccfe6f9](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/ccfe6f94cc9840804b34fc338a17a671c2c811cb))

### ⚙️ Refactoring

* **architecture:** enforce strict DTO boundaries and eliminate dead dependencies ([f74bdb0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/f74bdb00804e2bb956eece71075f5b3602bb52bb))
* **core:** encapsulate session state and delegate business rules to domain services ([2321851](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/2321851b319cb547e432339339f9a3c78031f2a6))

## [0.49.11](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.49.10...v0.49.11) (2026-06-23)

### 🐛 Bug Fixes

* **auth:** prevent idle timeout from resetting guest CSRF tokens and expose swallowed auth errors ([248780e](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/248780e708804b43ec55f57aac54b495671d486d))

## [0.49.10](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.49.9...v0.49.10) (2026-06-23)

### 🧹 Chore / Maintenance

* **maintenance:** add migration script 007 to clean up obsolete core configuration files ([c5256bc](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/c5256bcca7f9b00207ae7a32b4e3ac82b6ced681))

## [0.49.9](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.49.8...v0.49.9) (2026-06-23)

### 🐛 Bug Fixes

* **json:** implement bulletproof JSONC comment parser to prevent string corruption ([616566b](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/616566bb4cfc982cc7ad35738c905d8955a77a06))

## [0.49.8](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.49.7...v0.49.8) (2026-06-23)

### ⚙️ Refactoring

* **core:** decouple infrastructure logic, implement JSON state settings, secure bootstrap ... ([924e3c8](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/924e3c8348582745f37b39a40aec733b85d90013))

## [0.49.7](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.49.6...v0.49.7) (2026-06-23)

### ⚙️ Refactoring

* **bootstrap:** decouple HTTP logic from app.php and extract into ADR middlewares ([72d860a](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/72d860a8240ee043648c954889a9970fc8eae8a1))

## [0.49.6](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.49.5...v0.49.6) (2026-06-23)

### ⚙️ Refactoring

* **storage:** final hybrid repositories and map MailQueue/LoginAttempts to Domain Entities ([06fbac7](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/06fbac7a4b5d1b858fd25d9b087577055af659bf))

## [0.49.5](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.49.4...v0.49.5) (2026-06-23)

### 🐛 Bug Fixes

* **maintenance:** resolve undefined property error and complete missing LoginAttempt entity ([8ca184a](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/8ca184afdc0cb352f9fcc8bb49a88aa798c21136))

### ⚙️ Refactoring

* **architecture:** execute final SRP audit, clear dead code, & externalize infrastructure URLs ([0a61b73](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/0a61b7334230649cb97a54ed2e92dce22adcd419))

## [0.49.4](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.49.3...v0.49.4) (2026-06-23)

### ⚙️ Refactoring

* **routing:** apply RequiresPermissionInterface to remaining admin actions ([ab95182](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/ab951820765ae53ac9bec6347cc6dde838f0e217))
* **routing:** harmonize API and Changelog controllers with interface-based permission mapping ([69ff820](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/69ff820bc881836ca7582d7d20be32d6e006ec9e))
* **routing:** replace procedural permission mapping with Action-Level interfaces ([84b4058](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/84b4058740c70d46817e504d46b5ca355b482b07))

## [0.49.3](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.49.2...v0.49.3) (2026-06-22)

### 🐛 Bug Fixes

* **core:** cast array keys to string in PermitService to resolve type warnings ([79de918](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/79de91848c6ad1dae630a0d1bdb6b749f30f12dc))
* **core:** ensure Value Objects are passed to entity constructors in PermitService ([03182b4](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/03182b449160625a80a0b0cd955a3104f60101ad))
* **storage,maintenance:** resolve Intelephense type warnings and ensure safe FQCN instantiations ([fcadc34](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/fcadc3454ea8f6673c7e6d473350bf50bf44e676))

### ⚙️ Refactoring

* **actions:** extract procedural array logic into strictly typed DTOs ([f765938](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/f765938f9ec331371088e71eb26a44ffda641618))
* **core:** introduce Value Objects to mitigate primitive obsession ([242bbe8](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/242bbe8367b4486246b4693c6d7c548aa7938f2e))
* **core:** replace raw arrays with Domain Entities for MagicLink and MailLog ([e0849db](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/e0849db6e08af4b38358b77598991981635e3e59))
* **core:** replace raw arrays with Domain Entities for Vouchers and resolve Linter warnings ([0ba2b12](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/0ba2b12aa98d789622d7e69ab5cf13e54905b49c))
* **core:** replace raw arrays with Domain Entity for Pending Verifications ([31c631f](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/31c631faec1d8775f877de49a70adbced3806454))
* **maintenance:** depower MigrationService and delegate data import to repositories ([b4a4bc9](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/b4a4bc967666167842bd9d47301cff9abb2b414b))
* **storage:** split GroupRepository into MySQL and JSON implementations ([97638e0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/97638e08618b41c1fd1f60eb311500df49c08373))
* **storage:** split remaining repositories into MySQL and JSON implementations ([29b7b33](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/29b7b33545d830c737a0e5d4f4caad4811bc9db7))
* **storage:** split UserRepository into MySQL and JSON specific implementations ([5759408](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/5759408f72821f363b352877e11a17fe05f1a4f4))

## [0.49.2](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.49.1...v0.49.2) (2026-06-21)

### 🐛 Bug Fixes

* **analytics,config:** enforce GDPR consent, fix GA4 sessions and add sharing vehicle type ([acd8c7b](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/acd8c7ba01f49e0220c987a99bc4c262d087953a))

## [0.49.1](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.49.0...v0.49.1) (2026-06-21)

### 🐛 Bug Fixes

* **updater,core:** patch destructive ZIP root resolution and prevent autoloader crashes ([8908605](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/8908605bc88a4728b26849cbbe2ea13666af470c))

### ⚙️ Refactoring

* **ui:** open print views in new tabs to preserve scroll state ([29ebb56](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/29ebb563f272b272e5b3f98962aafb0756f51357))

## [0.49.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.48.0...v0.49.0) (2026-06-21)

### 🚀 Features

* **updates,security:** bind manual update polling and secure tenant histories ([3a6c607](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/3a6c607187f25035126414564f79bca5baa3211e))

### 🐛 Bug Fixes

* **ui:** refine update banner ([cc82a73](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/cc82a73d515feee7d423084be9ba3e009164f9c4))

## [0.48.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.47.10...v0.48.0) (2026-06-21)

### 🚀 Features

* **infrastructure,ui:** introduce mass-migration operations, manual backups, expand session secure ([20833d7](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/20833d7319a1fb55ccfa9b23e1a71707582a3722))

### 🐛 Bug Fixes

* **core,ui:** prevent interval underflow, catch migration exceptions, and patch modal buttons ([cf55e39](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/cf55e39f236d969440b58e1581654e1ac08e9b72))
* **core:** prevent swallowed exceptions by explicitly routing action errors to the system logger ([9fc8392](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/9fc8392d7d27bc9b4c898fa64835eb7ec77d2733))
* **cron,ui:** compensate for 24h cron drift, enforce daily DSGVO purge, enhance tenant session UX ([67a7821](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/67a7821afd8200a7975547ab7598038c4dce0c90))
* **db:** resolve migration PK collision and append missing GDPR column ([c148b4b](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/c148b4b176780da8ce07fb7de389262b64884f0d))
* **infrastructure:** resolve migration path errors and type-safety in permit archiving ([5e153c2](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/5e153c2438cd3a41f1a80f9f57703acb99c3f160))
* **migration,ui:** patch missing SQL mappers, repair marker inserts and fix button layout ([b041e8e](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/b041e8ed422eba364677d13079be289698ec5a9f))
* **ui,migrations:** correct flex layout rendering and harden directory resolution for updates ([22d03ca](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/22d03caf7c37b386c38a26143aaccfd96c6ad0a0))
* **ui,migrations:** use dynamic config for 00x scripts and patch button grids ([31ef6a1](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/31ef6a1749ee218458d7003a05a7690141cc27aa))

## [0.47.10](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.47.9...v0.47.10) (2026-06-21)

### 🐛 Bug Fixes

* **core,ui:** resolve print-view crashes, enforce session expiration, and patch container cloning ([93081a7](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/93081a7e5430e91da003a5fc3c1dfa47c5d37997))
* **database,storage:** resolve schema drift by adding missing 'agreements' column to MySQL ([e543c6f](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/e543c6fed10c8bccdb5f8ce3fd549a648e425719))
* **security,ui:** implement interactive session timeout and refine updater garbage collection ([42c8999](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/42c899960107baafdbc5c03b7475ff0f96b8bc5f))
* **updater,arch:** implement dynamic manifest parsing and GitHub API rate limit caching ([c849714](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/c849714add3e21fd69123b42dc4bc29d51acd4f0))

### ⚙️ Refactoring

* **sec,ui:** optimize idle tracking events and synchronize backend timeout ([160168d](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/160168d9e875b8bdb752dfcbcd018f553089567f))

## [0.47.9](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.47.8...v0.47.9) (2026-06-21)

### ⚙️ Refactoring

* **di,core:** implement reflection-based autowiring container and eradicate boilerplate ([7440d29](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/7440d29b954eb2e4a3b775744ae92cb8e3618ae3))

## [0.47.8](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.47.7...v0.47.8) (2026-06-20)

### ⚙️ Refactoring

* **api,routing:** eradicate API hard-exits & extract routing intelligence from action factories ([81b670c](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/81b670cbd1310ff425ac726883dedc30412dda10))
* **core,arch:** implement PermitFilterService, inject ClockInterface, secure template rendering ([296fedd](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/296fedd9ce9c37f6fac5ee4cbda669e48da9dd68))
* **http,core:** introduce PSR-7 inspired ServerRequest, purge superglobal leaks, and ... ([b2794c3](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/b2794c3cdc464c0b4f0f5f51208bcf12c936e892))
* **security,core:** harden architecture, rotate CSRF tokens, & extract image processing service ([fca36b1](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/fca36b1d6c0629d62b281a8447d9f069ed929d1e))

## [0.47.7](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.47.6...v0.47.7) (2026-06-19)

### ⚙️ Refactoring

* **core,arch:** eradicate persistent leaky abstractions and solidify domain decoupling ([6545e0b](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/6545e0b92f0834b7f031e2880ca828227506e2e4))
* **core,middlewares:** introduce robust HTTP response abstraction & dynamic permission routing ([7e5d692](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/7e5d69299e1c6512cf1033df9455be52e59af1bb))

## [0.47.6](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.47.5...v0.47.6) (2026-06-19)

### 🐛 Bug Fixes

* simplify license headers ([857c6a2](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/857c6a2a2d0640652885a7799dcfe016f353a102))

### 🧹 Chore / Maintenance

* add license cleanup commits to .git-blame-ignore-revs ([5826268](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/58262689e7977ae9491c4951712d091e0e1c6171))
* simplify license headers ([736858b](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/736858b7f7dfe2a6bacd17b6a71222aaa4e6c0a8))

## [0.47.5](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.47.4...v0.47.5) (2026-06-19)

### ⚙️ Refactoring

* **actions,middlewares:** eradicate procedural security logic from business actions ([d4fadec](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/d4fadeca7d1d8a1d92cca7dbc515fd9983fcb3e8))
* **bootstrap,middleware:** eradicate infrastructure leak and encapsulate server-side tracking ([bc346e6](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/bc346e6cc68cfa91b64520f3506798a7084f33ab))
* **core,arch:** introduce domain entities and psr-7 inspired response abstraction ([4c86251](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/4c862514d9ae0102b3e5ea66a30a6879b59d28de))
* **core,dto:** eradicate global array access in read-only View Actions ([54e04e7](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/54e04e754298c81f2ab8fc343e2989e02f9b830c))

## [0.47.4](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.47.3...v0.47.4) (2026-06-19)

### 🐛 Bug Fixes

* **actions:** correct request payload access in frontend view actions ([8845db7](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/8845db7455c63cf6dd5a59e33895347ab558b477))

### ⚙️ Refactoring

* **core,arch:** encapsulate global state mutations and eliminate god-closures ([dc10e4f](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/dc10e4fbf73b496e273c04c6abb7cd740a323d3c))
* **core,arch:** resolve DIP violations and isolate domain logic from infrastructure ([86e38b6](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/86e38b6d3ac2e0236a855d85dfec3c41e7eea19e))
* **core,types:** enforce strict return types on closures for static analysis ([64e737a](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/64e737ace5cec787b9ff7bbea4bf80fac1614383))
* **public,adr:** obliterate entry-script duplication and strictly route via controllers ([0038b52](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/0038b52e4b8594daff3f6136c3d9c5e7fda4d650))

## [0.47.3](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.47.2...v0.47.3) (2026-06-18)

### ⚙️ Refactoring

* **api,dto:** decouple HTTP methods from actions and enforce strict maintenance DTOs ([42ebe6a](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/42ebe6ae98d8c93c048ef9c4acf94322a496d93b))
* **controllers,adr:** enforce pure middleware pipelines and extract procedural checks ([9494729](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/94947290045081495dc985d172849cec64ea2c8a))

## [0.47.2](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.47.1...v0.47.2) (2026-06-18)

### ⚙️ Refactoring

* **controllers,adr:** purge procedural logic from entrypoints and enforce middleware pipelines ([214bf74](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/214bf7441c1f4f8e2857c7e91e45c81f2347d361))
* **core,dto:** secure file uploads and client IPs via strict DTO encapsulation ([684ca84](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/684ca84d873796b78f459a66d398ab03fd71e58e))
* **core,types:** eradicate dead code dependencies and enforce strict typing rules ([060658c](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/060658c27f596b74872e5b802f6744c750f99bbf))

## [0.47.1](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.47.0...v0.47.1) (2026-06-18)

### 🐛 Bug Fixes

* **api,actions:** resolve JSON decoding errors and Linter warnings in API endpoints ([6b590e2](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/6b590e2ccf26c6a86da9142e2e7e9c75ef7e4f80))
* **core,provider:** remove invalid argument from EventServiceProvider binding ([ae10053](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/ae10053d2a79cf709ad92dc0b46cc8d9ddccc378))

### ⚙️ Refactoring

* **api,adr:** migrate all raw API scripts to central ApiController and middleware pipeline ([adde28e](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/adde28e1efd1538b93c7201ac9bc69b3bbd7889c))
* **core,arch:** eradicate dead code and resolve critical SRP violation in PermitSubmitAction ([b947be7](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/b947be74741bd252eeea2849bd0da479df7ae78f))
* **core,di:** remove ghost dependencies of MailServiceInterface after EDA migration ([0be2ae9](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/0be2ae97ed4ac4c546d9bd6a0f239209b6082bcf))
* **core,dto:** resolve leaky abstractions and encapsulate global state accesses ([2d084fa](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/2d084faa00dccf39a8c9e484cc643a58896d2296))
* **core,events:** decouple PermitService from notification logic via Domain Events ([5421ee3](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/5421ee3578b656282b32694e466294e4e2d84ed8))
* **core,events:** fully complete event-driven decoupling across all domains ([fca7c1b](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/fca7c1b2077308cc9565bda62a78c5607720b05f))
* **core,views:** decouple infrastructure orchestration and eliminate view leaks ([872dbda](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/872dbdab77fe4c679da5c62b2f2b7fda9bc6b88a))

## [0.47.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.46.15...v0.47.0) (2026-06-18)

### 🚀 Features

* **core,middleware:** implement explicit middleware pipeline for route protection ([4cf87e2](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/4cf87e2353c11362ece86dccf48534a78d90ba25))

### 🐛 Bug Fixes

* **core,dto:** resolve leaky DTO abstractions in status toggle actions ([9ba8772](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/9ba8772dc085d0711c1c8b8082c33fbe563589cc))

### ⚙️ Refactoring

* **admin,actions:** rename admin action classes to enforce domain-specific prefixes ([3673359](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/3673359eee4c143818eb4820dbe5f64416c436a6))
* **core,dto:** conclude DTO migration for all remaining mutation actions ([ff98b94](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/ff98b9434a219bd9c3bde524e7c3f66572e5dfbc))
* **core,dto:** finalize DTO integration for all remaining mutation actions ([d58bacd](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/d58bacd15f6d9d3f6bc6ca09f606e0d4d2c372ee))
* **core,dto:** implement Data Transfer Objects for major data mutation actions ([abf2272](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/abf227216f87a7351fc2aecfcc540530f63ef856))
* **core,dto:** implement DTOs for 6 additional mutation actions ([6d917b0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/6d917b0ddb80f7e547f1b2102daab988cff2f17a))
* **core,middleware:** apply middleware pipelines to all front controllers and harden login ([b248b2d](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/b248b2db5724c70ccc1eeca4e4937e5d2aa083af))
* **profile,dto:** implement DTOs for profile update actions ([a2b6c74](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/a2b6c74ea9a2737edf0a3685869f48bbf79e00c8))
* **users,dto:** introduce DTO for UserSaveAction to enforce strict request validation ([4b733c2](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/4b733c2f521c043a22b4a350ed6ceac98cae3cf6))

## [0.46.15](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.46.14...v0.46.15) (2026-06-17)

### ⚙️ Refactoring

* **check,adr:** convert CheckController to dedicated CheckPermitAction ([8a1892f](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/8a1892f5913d0e0c2b1410868abd4e1285daa1ba))
* **checkout,adr:** convert CheckoutController to dedicated CheckoutAction ([ee803ec](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/ee803ecc4687d4a227a848dcac686d6377dc373c))
* **checkout,adr:** convert SuccessController to dedicated SuccessAction ([900724f](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/900724f3b394e1cf804b14c0c94ba5fa18b42376))
* **history,adr:** dismantle God Controller into isolated ADR actions via factory ([9ed6d70](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/9ed6d70be3505b5ad50d1e50f1359ecc8332fac1))
* **legal,adr:** split LegalController into dedicated ADR actions ([72c5e31](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/72c5e3188d6113795d46e32e5625b239922d835f))
* **payment,adr:** convert PaymentController to dedicated CapturePaymentAction ([4ae7d63](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/4ae7d63960e65dacf794f04dfd50781a26cffab8))
* **permits,adr:** dismantle PermitController into dedicated ADR actions and enforce PRG pattern ([a44fd44](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/a44fd449d0681151609255d9e118c6f1774ded6f))
* **users,adr:** completely dismantle UserController into 15 isolated ADR actions ([997ae64](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/997ae64af2e9ac1e5de5738cfd6da2f240bd2939))
* **verification,adr:** dismantle VerificationController into ADR actions via factory ([09ff0c9](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/09ff0c94ec233eb876b7ec827c7043676549ee13))

## [0.46.14](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.46.13...v0.46.14) (2026-06-17)

### ⚙️ Refactoring

* **admin,actions:** finalize ADR extraction for data actions and remove legacy routing ([3ae5805](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/3ae5805c69d256cde646a6f03e32c94e6f6c6e68))
* **admin,auth:** extract login and logout logic to ADR actions ([8995ad2](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/8995ad24d747d52de7d852650f7d442bf9a1785b))
* **admin,auth:** unify login and logout under standard action field ([b81255d](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/b81255d336ea3f035a4113a708b60db75f4ecf6c))
* **admin,maintenance:** extract system maintenance logic to ADR actions ([bc79760](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/bc79760dc6b7cf426fd9d95447cee0931def80c6))
* **admin,permits:** extract permit lifecycle logic to ADR actions ([9d62a13](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/9d62a13b90ec5dd3cc3cd159c8af30a507256968))
* **admin,routing:** implement explicit ADR pattern with lazy-loading factory ([988cee7](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/988cee7fcb59fd9d91105caa371d6fd242a03d80))
* **admin,vouchers:** extract complete voucher logic to ADR actions ([6b13185](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/6b131851438ef6238f14def513a5eca6dbb2e47b))
* **admin,vouchers:** extract delete voucher logic to dedicated action class ([6066708](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/606670845ef1ddf3a5df87247538eca5505107db))

## [0.46.13](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.46.12...v0.46.13) (2026-06-16)

### ⚙️ Refactoring

* **core,di:** implement service provider pattern for DI container ([c35d47b](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/c35d47b96ffea72f0fe5e957d759476277ee25e5))

## [0.46.12](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.46.11...v0.46.12) (2026-06-14)

### ⚙️ Refactoring

* **core,infra:** enforce domain encapsulation, fix Deptrac violations, and abstract I/O locking ([26f6963](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/26f696315d031bffaa54de9d3807fff37b4a1b03))
* **core,ui:** rename ambiguous $p variables to domain-specific identifiers ([6b387a5](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/6b387a5f9564c32fe4b17fb0ff0447d9bd2faaf0))
* **core,views:** extract DateRangeHelper and enforce Tell-Don't-Ask entity encapsulation ([279e2bb](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/279e2bb78cdbf33d59d19f82ee57ae032796b3f8))
* **core,views:** extract DateRangeHelper and enforce Tell-Don't-Ask entity encapsulation ([424b728](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/424b7289c4650e0807fe6df2c00420bf17b0209a))

## [0.46.11](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.46.10...v0.46.11) (2026-06-14)

### 🐛 Bug Fixes

* **mail:** resolve lingering path boilerplate and race condition in mail logger ([e1685a8](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/e1685a88f3bfbb6b3077e8e6ee0a758b3048ca25))

### ⚙️ Refactoring

* **core:** eradicate boilerplate via DRY extraction (JSON locking, paths, CSRF) ([c2ab758](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/c2ab758fec9297d2d455e96b6ece1ce11fe47237))
* **core:** eradicate boilerplate via DRY extraction (JSON locking, paths, CSRF) ([cf5608f](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/cf5608fdb4aa4811071a56bcd31d0e2bd456d93a))
* **storage:** apply centralized path resolution in StorageFactory ([52d9ee3](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/52d9ee36fbdb162ac1abeaa8ceca3530fe69b89a))
* **storage:** strictly centralize storage path resolutions ([9624d56](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/9624d56170e24afdd2a31e493e8e3697c114f183))

## [0.46.10](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.46.9...v0.46.10) (2026-06-14)

### ⚙️ Refactoring

* **arch:** realign maintenance services to domain core and enforce strict deptrac boundaries ([d93189e](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/d93189e12cb51041f89feb18053bad64c17b2365))
* **di:** extract complex instantiation logic from Container to dedicated Factories ([3e4d397](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/3e4d39741b8bdf8c12c08d93fe8021fc4b14994a))

### 🧹 Chore / Maintenance

* **di:** finalize container categorization and purge dead legacy code ([8c27988](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/8c279882472f76583c5b694bf3651153108fb7d4))
* **di:** restructure and document dependency injection container ([f4232c9](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/f4232c992369aebbdcf5323541a78b26b99ec46e))

## [0.46.9](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.46.8...v0.46.9) (2026-06-14)

### 🐛 Bug Fixes

* **stats:** resolve undefined method crash and harden optional template dependencies ([6daf278](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/6daf278cef1d651eb70a19305b6895f5a29f7b09))

### ⚙️ Refactoring

* **core:** extract CSV/JSON data formatting logic from AdminController to ExportService ([0167e92](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/0167e925f3d1b5d02c19232abfb69f1df834faf3))
* **view:** consolidate template rendering and extract HTML presenters (DRY/SoC) ([aa1e3c6](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/aa1e3c6e55f5514e045b5f64287b966d463d53e4))

## [0.46.8](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.46.7...v0.46.8) (2026-06-13)

### 🐛 Bug Fixes

* **di:** resolve residual proxy references and inject missing repositories ([ba20a81](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/ba20a81b281613eb759e4af5c3523edd6f74852b))

### ⚙️ Refactoring

* **core:** decouple identity proxies and enforce strict repository injection ([c0efe06](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/c0efe062d96b4f919c5b406b459ac6b4e8a415ef))
* **di:** decouple Law of Demeter violations from PermitService ([7d43fb0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/7d43fb071d2a8735c649d102e4682c85bec031f4))
* **mail:** apply interface segregation to purge final proxy methods ([65b7c50](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/65b7c501f51a013a8021ae985a6f0fd5349d58cb))
* **permits:** purge data proxies from PermitService and route via direct repositories ([11a8820](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/11a882098811d2627af34b00114b2f4a317579b5))
* **storage:** seal abstraction leaks and enforce persistence ignorance in PermitService ([a9c656b](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/a9c656bccfc70edce74feb6392962478bc0f86da))

## [0.46.7](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.46.6...v0.46.7) (2026-06-12)

### ⚙️ Refactoring

* **mail,print:** modernize a4 permit layout and resolve rendering scope collision ([1f7ef18](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/1f7ef187b09ec85a106dcf30eab18ff9ed77cfbb))

## [0.46.6](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.46.5...v0.46.6) (2026-06-12)

### 🐛 Bug Fixes

* **ui,auth:** restrict changelog and bug report visibility to authorized administrators ([c5bb404](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/c5bb404aedac26cf1bccf6fc6c0c569df85842ed))

## [0.46.5](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.46.4...v0.46.5) (2026-06-12)

### 💎 Styling

* **ui,mail:** unify email template layouts and improve contextual subject lines ([de1e1f9](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/de1e1f947c0361a7d1257190d0e418629fa05f32))

## [0.46.4](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.46.3...v0.46.4) (2026-06-12)

### 🐛 Bug Fixes

* **schema:** resolve mysql syntax exception on boot by stripping invalid auto_increment ([bb3789e](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/bb3789e90205241ed9bd6178439ce4ba0dddd2b5))

## [0.46.3](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.46.2...v0.46.3) (2026-06-12)

### 🐛 Bug Fixes

* **bootstrap,logging:** redirect php error logs to storage directory ([acac5bb](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/acac5bb9f587ecc7bdf8b142af0ab392919baee4))

## [0.46.2](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.46.1...v0.46.2) (2026-06-12)

### 🐛 Bug Fixes

* **ui,core:** repair paypal checkout integration and unblock mail queue rendering ([b44c39b](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/b44c39b64a3889e2d65169fc98a69be399a12fa4))

## [0.46.1](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.46.0...v0.46.1) (2026-06-12)

### ⚙️ Refactoring

* **core,updater:** decouple core config update logic via dynamic manifest injection ([461a49a](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/461a49a0144291c17a883c6d1a137a45b55e631b))

## [0.46.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.45.1...v0.46.0) (2026-06-12)

### 🚀 Features

* **sec,core:** deploy CSP, halt json bloat, and formally enforce magic link single-use ([82d9008](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/82d9008c2b8c87ff41a4375e9ac2f9b39f8f3d8f))
* **sec,core:** mitigate XSS, path traversal, user enumeration, and stat cache race conditions ([fc8c647](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/fc8c6473995263f8390e94f6811d19a7e217374a))

### 🐛 Bug Fixes

* **api,sec:** neutralize critical IDOR data extraction vectors and secure OTA APIs ([f857f35](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/f857f35b8dfedb96417e8da7b08e4954df9ce606))
* **auth,core:** eradicate IDOR vectors, enforce RBAC execution locks, and restore voucher deletion ([3cda72b](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/3cda72b3800b310aade1ab98d72248df97779bba))
* **auth,sec:** harden session lifecycle, eliminate duplicate accounts, and enforce api csrf ([68a4957](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/68a4957afddf9fdbc095652875c5f3613f15b9f0))
* **core,api:** resolve 100% voucher crash, fix mysql auto-backups, and patch update telemetry ([1df49be](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/1df49be41d4facb95d6598402b63cb0ae42fc85a))
* **core,sec:** prevent CSV injection, fix migration schema types, and harden session destruction ([5a25b1f](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/5a25b1f9a93ad0eefd5055b27f10d7dab5bfd292))
* **core,sec:** resolve TOCTOU race conditions, atomic cron locks, and timezone desync ([eb2dd9c](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/eb2dd9c972ad8bba6338bb8cdac6c37dc47629b9))
* **core,ui:** case-insensitize voucher validation, fix mail error mapping, and ensure cron dir ([cee506b](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/cee506bdd503d823a8dbc3c79fc190323a1f0d6f))
* **core:** implement robust collision prevention for auto-generated user and group IDs ([29f719b](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/29f719b464ad79478e36b0220229dc3c22718036))
* **core:** mitigate orphaned permissions, time divergence, fail-safe writes, and secure configs ([8a6d30c](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/8a6d30c3eb45edb18cbeab4b2678435cced96857))
* **queue,cron:** resolve concurrent file contention and tighten bootstrapping latency ([cf7881c](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/cf7881c38f2e6c638c6c8e1068f2d5ba1e571ffc))
* **sec,api:** implement HMAC signatures, halt brute-forcing, and sanitize development artifacts ([f51783c](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/f51783c88a704ae4371d7df04885d6d6c5e40bf9))
* **sec,core:** implement state-aware RBAC, patch secret bypass, and halt mail bomber vector ([881e374](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/881e374562cd5c171d2f58c46fea872a846de373))
* **sec,core:** neutralize clickjacking, halt CRLF injection, and block JSON parsing corruption ([061022f](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/061022f18627ad4299c625a67d1701342042ee3a))
* **sec,core:** neutralize json storage bloat during asymmetric brute-force attacks ([8148751](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/8148751452d3fbcfa4864e3d48401512d406bd25))
* **sec,core:** neutralize timing attacks, host poisoning, and cryptographic entropy vulnerabilities ([7b83044](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/7b8304406fb9c649f9a98e43b0185588780befad))
* **sec,core:** patch IDOR vulnerabilities, secure cookie parameters, and mitigate timing attacks ([7165480](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/71654805af3588c5e29372ce8e784674db5a3112))
* **sec,logic:** prevent SSRF updates, patch currency spoofing, and halt OTP brute-forcing ([f9b3561](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/f9b356123358b5c3b3c0d2820425784ae0b9a139))
* **sec,net:** restricted curl dispatchers to HTTPS-only protocols to prevent SSRF file exfiltration ([b277d70](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/b277d707175e57c430a75f13f03e679aea4a0a8b))
* **sec,storage:** mitigate proxy DoS, content sniffing, and enforce filesystem thread safety ([26b2c6c](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/26b2c6cfb7db48aec3b0abb510c55d2f9c99ca4b))
* **sec,storage:** patch critical LFI vector, enforce strict json deletes, and block rename collision ([6441297](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/64412974b1e4bfea14aae8185fddd9743c0f077c))
* **sec,ui:** whitelist legitimate external resources in Content Security Policy ([ad6f0f8](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/ad6f0f8532d0bffdb59deb8210ba28b40143c6d5))
* **sec,updater:** neutralize zip bomb denial of service vectors during release extraction ([7148ea7](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/7148ea756cfd96f681008f566915b57c3bdff28c))
* **storage,api:** prevent silent data destruction, centralize parsing, and secure API payloads ([c32212f](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/c32212fc534f673af5e0d0efeb7bc70a216995e8))
* **storage:** implement acid transactions across volatile database repositories ([2d99661](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/2d99661c5a4703a7375425d4bf38fb4c815da48f))

## [0.45.1](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.45.0...v0.45.1) (2026-06-11)

### ⚙️ Refactoring

* **application:** structurally reorder methods within controllers and global exception handler ([97c90df](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/97c90df3dcbf50ea4db054109fa8d9ff4310a917))
* **core:** structurally reorder domain services for consistency ([853f258](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/853f2585d02951b4a488485877d0daa2bd30a99e))
* **infrastructure:** structurally reorder components and repository layout ([e4e7c53](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/e4e7c539f745b765b9374f917c235050529fdb49))

## [0.45.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.44.0...v0.45.0) (2026-06-10)

### 🚀 Features

* **config:** clean dependencies and formalize system requirements ([97324b7](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/97324b774649506356b06e987b2c79a621d3a17d))
* **environment:** implement central local environment detection ([7ff78e3](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/7ff78e3c7bfbc81221ef187a0c6f8bb595ba9a3a))
* **privacy:** migrate sensitive endpoints to POST and implement server-side analytics ([9585135](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/958513507cb27d6ede3289f1e5a9fff38f63be87))
* **security:** refactor real-time search and layout live-checks to strict POST parameters ([ec9b300](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/ec9b30030493c5c0571123de429d392eae4655de))

### 🐛 Bug Fixes

* **core,perf:** optimize auto-archiving I/O performance and align dashboard status logic ([5edacd3](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/5edacd3890e205f868a3b91468809d6948813048))
* **core,sec:** resolve PDO parameter mismatch, enforce API CSRF, and sanitize UI components ([5d667df](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/5d667dfea6d6d769c5caa60f0294dd84303bcb23))
* **dashboard:** resolve error by replacing deprecated service call with direct repository access ([fb8bdea](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/fb8bdea2390076f554152adbdf9c20b316b9d6a5))

### ⚙️ Refactoring

* **vouchers:** decouple repository reads from voucher service and remove proxy methods ([1b1fedf](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/1b1fedf062c7e859a59b1b6b8c347223b4103ada))

### 📚 Dokumentation

* **core:** finalize comprehensive docblock and type-hint audit across entire codebase ([b675828](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/b675828b357810d9830018846dd3be4ae67b77af))

## [0.44.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.43.1...v0.44.0) (2026-06-08)

### 🚀 Features

* **security:** finalize comprehensive XSS protection and input sanitization ([c0b1f81](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/c0b1f815fd4e5a888a5fcf9431c817c9968ac1be))

## [0.43.1](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.43.0...v0.43.1) (2026-06-08)

### 🧹 Chore / Maintenance

* **branding/naming:** rename application to KGA-Einfahrts-Manager ([78d6ba7](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/78d6ba7fd1c646b9dfeabcf24fa02cc209514cec))

## [0.43.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.42.2...v0.43.0) (2026-06-08)

### 🚀 Features

* **mail/board:** introduce feature toggle for board notification summaries ([045b4ce](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/045b4ced525700963cfdec6260cb2a5a2532193b))

## [0.42.2](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.42.1...v0.42.2) (2026-06-08)

### ⚙️ Refactoring

* **admin/migration:** implement update_migrations database mapping and permission keys ([0da8d08](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/0da8d0859849e4fdb5c8ce365323f57cd1321d1f))

## [0.42.1](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.42.0...v0.42.1) (2026-06-07)

### ⚙️ Refactoring

* **core/updates:** rename migrations storage key to update_migrations for semantic clarity ([e0207db](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/e0207dbd3b99708b0acef279694dac6f5efee50c))

## [0.42.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.41.0...v0.42.0) (2026-06-07)

### 🚀 Features

* **core/updates:** implement two-phase self-updating architecture with manifest parsing... ([894e106](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/894e1066f53799ecca1573c1a9cf18793fad8575))

## [0.41.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.40.1...v0.41.0) (2026-06-07)

### 🚀 Features

* **legal/consent:** implement dynamic data-driven cookie consent banner with lazy-load tracking ([46ac619](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/46ac6197103294e641b12ec72dfedc3e2ddb52fb))
* **legal/routing:** modularize imprint and privacy policies into data-driven config-backed routes ([40688be](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/40688be73734e961aee23bd5072575bdb3e54c8a))

## [0.40.1](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.40.0...v0.40.1) (2026-06-07)

### ⚙️ Refactoring

* **permits/agreements:** extract link parsing and markup generation from template to controller ([6a8c7ed](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/6a8c7edc357a60b50e6e9b8bef87b970ac03f1e4))

### 📚 Dokumentation

* **legal:** add comprehensive gdpr privacy policy and terms of service templates ([77beeb3](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/77beeb3c0d9acc90feeab2cb9b74b1038db4ba87))

## [0.40.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.39.0...v0.40.0) (2026-06-07)

### 🚀 Features

* **permits/agreements:** implement multi-option agreements and tracking system ([8fcfd72](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/8fcfd72dd371173029065ca9f75bbcff8fd17e0a))

## [0.39.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.38.2...v0.39.0) (2026-06-07)

### 🚀 Features

* **calendar/seasons:** implement dynamic seasonal opening hours system across all interfaces ([fdb011a](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/fdb011a6ce14478b7d35b9aef50f8f5d8dcdcbd6))

### 🐛 Bug Fixes

* **config/ui:** restructure maintenance settings and harden permission management ([cc5620d](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/cc5620d727495e11b3b36b6842504100f0a065f4))

## [0.38.2](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.38.1...v0.38.2) (2026-06-06)

### 🐛 Bug Fixes

* **infrastructure:** add optional port support to MySQL connection configuration ([5248f50](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/5248f50331a9c4889118243a3c55e9fcf9234834))

## [0.38.1](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.38.0...v0.38.1) (2026-06-06)

### 🧹 Chore / Maintenance

* **security:** implement granular update permissions in configuration and dashboard ([dc28679](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/dc2867920e1f2bba2cc0e49f693aada70776406d))

## [0.38.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.37.2...v0.38.0) (2026-06-06)

### 🚀 Features

* **build:** implement CSS minification with source maps and refactor build process ([706b44b](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/706b44bb9a8c765a325ef557f216c880eb9d36f6))

### ⚙️ Refactoring

* **build:** remove unminified CSS source files after minification ([e4c1017](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/e4c10170754cbe6d72a31acfb69861e8e4fc21ee))

## [0.37.2](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.37.1...v0.37.2) (2026-06-06)

### 🧹 Chore / Maintenance

* **infrastructure:** automate asset compilation in GitHub Actions release workflow ([f5d6820](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/f5d682059eacc80e91d0c5b17f0aaaa77c9ad5e4))

## [0.37.1](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.37.0...v0.37.1) (2026-06-06)

### 🐛 Bug Fixes

* **infrastructure:** add missing backticks to dynamic table identifiers to prevent SQL syntax errors ([b362ff3](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/b362ff3b2c43b8c5f0fa26d1c2688e3189ae447e))

## [0.37.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.36.8...v0.37.0) (2026-06-06)

### 🚀 Features

* **ci/core:** automate config cascading via CI and allow strict schema updates ([2bc0bcc](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/2bc0bccf5e2100669547e62e88b1a7af34d68dd0))

### 🐛 Bug Fixes

* **admin:** enhance update banner with version diff and external release links ([a76b537](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/a76b537884aed34e774808cafdbffbe531769dbe))
* **core:** exclude permissions config from cascading and enforce strict overwrite ([19b270f](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/19b270fd2a8b22b6735e2d832960db8ff16a249a))
* **core:** implement robust config cascading architecture for updates ([5727c46](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/5727c4616e6bbcfc7589ce94170e9ecf05d23504))

### 🧹 Chore / Maintenance

* **ci:** adjust release zip creation for default config filtering ([b320440](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/b3204408ff4fb629ce54a9d0d30729bb0fabbe69))

## [0.36.8](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.36.7...v0.36.8) (2026-06-06)

### 🐛 Bug Fixes

* **updater:** enable config directory overwrite and aggregate all custom config overrides ([37c9d7f](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/37c9d7f933032d20685cb407f8c466ebf750df5d))

## [0.36.7](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.36.6...v0.36.7) (2026-06-06)

### 🐛 Bug Fixes

* **updater:** implement automated configuration snapshotting before system update ([b20fc44](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/b20fc442aec1b0faadc21bc69e4f80a7b789c222))

## [0.36.6](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.36.5...v0.36.6) (2026-06-06)

### 🐛 Bug Fixes

* **ci:** refactor CLA check to show as success for bot PRs ([e08e861](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/e08e861165a2c4401c10043a76e7875a1e5f0584))
* **ci:** update CLA check with explicit token and environment configuration ([f323177](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/f323177b15f2c9c65360deb54a542cf41035ba08))

## [0.36.5](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.36.4...v0.36.5) (2026-06-06)

### 🐛 Bug Fixes

* **core:** update GitHubUpdaterService to support versioned release assets ([139f031](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/139f031f64acfc617635e41363dec555edd4928c))

## [0.36.4](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.36.3...v0.36.4) (2026-06-06)

### 🐛 Bug Fixes

* **ci:** exclude dependabot from CLA check to reduce noise and API usage ([0e85b75](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/0e85b758a6eddd0104ec0e2ae8799cabc25f9592))
* **ci:** resolve CLA check 403 error by providing explicit token and fixing event trigger ([4a1bee1](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/4a1bee18301865b2a40de1c9845a3af783567e50))

## [0.36.3](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.36.2...v0.36.3) (2026-06-06)

### 🐛 Bug Fixes

* **ci:** correct pull\_request\_target event type and ensure required permissions ([1679f93](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/1679f937fc6defef78e9c2a535f6215fb1e506b5))

## [0.36.2](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.36.1...v0.36.2) (2026-06-06)

### 🐛 Bug Fixes

* **ci:** optimize release workflow with versioned assets and modern Node.js runtime ([b01d24e](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/b01d24eba8e4099be561fefcf89199cb6a96c253))
* **ci:** update action versions and standardize workflow syntax ([b8b140e](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/b8b140eecb5f5e0cd76e8f121c42498a1d5ae882))

## [0.36.1](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.36.0...v0.36.1) (2026-06-06)

### 🐛 Bug Fixes

* **ci:** grant write permissions to GitHub Actions to allow release asset uploads ([79c93d8](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/79c93d8f90b2bb101619deb7ded976c6647804e0))

## [0.36.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.35.1...v0.36.0) (2026-06-06)

### 🚀 Features

* **system:** implement robust 1-click GitHub ZIP updater with whitelist protection ([586066b](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/586066b20e8a1c92867f7b30a8933eabb5e7e50a))

## [0.35.1](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.35.0...v0.35.1) (2026-06-05)

### 🐛 Bug Fixes

* **history:** resolve undefined variable `$config` in print view ([e3151ee](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/e3151ee68cc0136b735d1b8dd1b41eb31d0dbce2))

## [0.35.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.34.0...v0.35.0) (2026-06-05)

### 🚀 Features

* **admin/stats:** integrate monthly chart toggle and restore historic KPI cards ([b70ee9d](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/b70ee9db3c11a0dfb792a5b8f329db63bc8aecc4))
* **checkout:** implement dedicated checkout flow, sticky forms and correction loop ([5006b31](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/5006b310f68c9476a97bc18dbf4e5dab20428fe5))
* **public/changelog:** render markdown changelog securely via marked.js and DOMPurify ([ccb8fa0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/ccb8fa0c11d434069eb3212bc4f6f3372dd5c5d9))

### ⚙️ Refactoring

* **admin/vouchers:** implement lazy-loading modal for QR codes ([c18de4f](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/c18de4f4c05e7d02320753d038401c5ca15ec382))

### 💎 Styling

* **public/changelog:** add responsive padding to markdown body for better readability ([7abf14a](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/7abf14aeb1ef19bd2dcd79c0c61ace2503ab285d))

## [0.34.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.33.0...v0.34.0) (2026-06-04)

### 🚀 Features

* **admin/dashboard:** implement configurable smart pagination across all data tabs ([f14bce3](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/f14bce330ab109bf047011166a4383b99d3a6ab9))
* **core/exception:** implement global error handling and centralized logging ([78cae60](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/78cae600c5b28af7f95816de8e3945cb851db7fd))
* **maintenance/cron:** implement hybrid cron scheduler for automated archiving and backups ([94e56f5](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/94e56f56966d0fd6f9c1c083bff32ceb3748efe1))
* **security/auth:** implement brute-force protection and IP rate limiting for admin login ([d56f4c3](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/d56f4c3527830afe4662041b52364d00d39bb490))
* **security/csrf:** enforce global CSRF protection across all controllers and templates ([1e98c5a](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/1e98c5a7f5bbdebfe4bdced67339991a49dd6d6b))
* **storage/archive:** implement single-archive strategy and GDPR-compliant data anonymization ([dd5444a](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/dd5444a2fc07edaab214ec0206518dd121e3f2ff))

### 🐛 Bug Fixes

* **maintenance/backup:** resolve parameter mismatch and restore functional auto-backup rotation ([139f4be](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/139f4be463fc9c430616920cfb82c1064537a884))

### ⚙️ Refactoring

* **admin/dashboard:** implement server-side search and HTML-over-the-Wire pagination ([823a91e](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/823a91e1dc91185b6b16b401189af472b5fd5013))
* **core/service:** decouple formatting logic to adhere to Single Responsibility Principle ([4867629](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/486762976317e37e2815de61a7eee0b0fd314a27))
* **maintenance/backup:** integrate auto-backup with hybrid cron scheduler and migrate logs ([cd073dc](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/cd073dca74d019061009cc655b0e64d44ad4dc64))

## [0.33.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.32.1...v0.33.0) (2026-06-02)

### 🚀 Features

* **admin/migration:** complete dashboard targets, add dedicated mappers and update permissions ([70f280d](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/70f280d9fefdfa6fd132b3a426bd46d1e6a4dbaa))

### ⚙️ Refactoring

* **api/controllers:** implement JsonResponse standardization and purge residual I/O from ... ([6e7acda](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/6e7acda82db23c465cf2dea207dbe5f5dc51d346))
* **core/architecture:** implement repository pattern, relocate maintenance services ([090757b](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/090757b1a5e2381e5bee02d9460296e65ab156e8))
* **core/auth:** apply repository pattern to AuthService and relocate to Core layer ([fb52661](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/fb52661addb4c2d3c2f39c842624d735a99f4a7e))
* **storage/schema:** upgrade to native JSON and DATETIME types with on-the-fly data healing ([b282a9c](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/b282a9cc3e5fb5dcc5b8192fe46750f6eacbf32b))

### 📚 Dokumentation

* **core/infrastructure:** implement missing DocBlocks ([1bf1c11](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/1bf1c115ef161818edc2404d7b1be00a715b51b0))

### 🧹 Chore / Maintenance

* update composer.lock and vendor packages ([c18da0f](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/c18da0f86fe2a2550670eb598a6b4a4989cee6fd))

## [0.32.1](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.32.0...v0.32.1) (2026-05-28)

### 🐛 Bug Fixes

* **migration/backup:** correct backup directory listing and implement targeted engine truncation ([29cadfe](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/29cadfeb4a248dbcc4a6a590683bb1beb8d79833))

### ⚙️ Refactoring

* **architecture/bootstrap:** decouple initial storage bootstrapping from migration service ([a6c5a18](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/a6c5a1806b3420fb2d4e3b220f4ad2ea1828e83f))
* **core/admin:** finalize JSON decoding, extract reporting logic, and introduce system tools ([fdaae9c](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/fdaae9c790567d6a991f4e84c44d8497c7da8ecd))
* **core/application:** enforce global snake_case properties and purge dead code ([a772483](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/a7724837cfc9330a89fdf5813241143b7e206ca5))
* **storage/migration:** harmonize schema mapping and enforce rigid cross-engine data migration ([fa1f835](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/fa1f8355bbc7811386627a12946f7f34673f34b8))
* **ui/migration:** redesign backup history list into a responsive card grid ([e32f7e0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/e32f7e0c258192e18582f1c626ef8ead17733224))

## [0.32.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.31.1...v0.32.0) (2026-05-27)

### 🚀 Features

* **core:** dynamic holiday calculation with custom overrides and state support ([077db34](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/077db34f83e673b21aba434ddd1d95668fc55b1e))
* **db:** implement automated MySQL database and schema installation ([67feb2d](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/67feb2da4954d1a9a06aa21fec815221ed20dd35))
* **holiday/ui:** implement smart grouping for opening hours ([110746d](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/110746d8067a64ba002b8d50af1464b6dbe0484c))
* **holiday/ui:** optimize opening hours grouping and template rendering ([b80d890](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/b80d890641a7caa529098d574f5967c197149c92))
* **holiday:** implement date range grouping and conditional prefixing ([5f8088b](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/5f8088be86ad0ebf99d07665405b295966b3ce2c))
* **mail/admin:** fix recipient tracking and implement email resend functionality ([ab85b85](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/ab85b853cac53207a36c58585d5a60176a51f922))
* **migration:** implement robust bidirectional storage bootstrap and resource management ([550a2f4](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/550a2f4c89f513656e7644e22358bca6f5951df6))
* **permit/config:** fix configuration loading and introduce optional short permit codes ([786d721](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/786d72197db24a7fc0da751708520699d8b96482))
* **permit/status:** rename 'wartend' to 'offen' and implement strict payment validation ([6f70642](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/6f70642af7fd115a6e37d4ddb5a259e012e644e4))
* **permit/validity:** introduce strict payment-based validation and confirm-dialogs ([75dadc6](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/75dadc694ce6cf149f70acc6d13b11bbd58af608))
* **scripts:** implement token-optimized file collector for LLM context injection ([09850d1](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/09850d16f290939b635fe3c954243d3413e33005))
* **security:** remove API secret from frontend and implement CSRF protection ([4e7b549](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/4e7b5490f921d673a7b1fdded0667f5a6555bffd))
* **ui/admin:** introduce drag-and-drop file uploads for profile and group avatars ([be8bd39](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/be8bd39251b769b84aa592b869d3b4ab02acad39))
* **ui/check:** reveal suspension reasons within administrative and public detail views ([c553cc7](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/c553cc722d30c687afe25d0411661c73eac3a7db))
* **ui/dashboard:** introduce permit type filtering and expand suspension actions ([1035f49](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/1035f4952ea29cf767012899808f1a8dc4fb6474))
* **ui/history:** elevate tenant history list to dashboard standards ([9842894](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/98428945da383aa347bb3ef1752bcec2c7ba4a80))
* **ui/layout:** implement global dynamic footer with software branding and version tracking ([04a0b98](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/04a0b988d25ffe944c7c1f05eb6c1d9104dd2092))
* **ui/navigation:** implement global public navigation bar and unify routing access ([2237b06](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/2237b06e72b9a2586ffad818ee3ba204dcc55646))
* **ui/tables:** implement interactive 3-state column sorting for all data grids ([7af793d](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/7af793d93cde849d66172a7975261b199887bca9))
* **ui:** conditional display of voucher activation link ([148f131](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/148f13195766bf51c89f69f30e99608fb490620d))
* **ui:** display dynamic holiday warnings directly in issue forms and summary ([3877d62](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/3877d62e348b696d4ffdfdac057bc28501630339))

### 🐛 Bug Fixes

* **api/vouchers:** synchronize frontend price calculation with manual voucher suspension ([ecf8bff](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/ecf8bffe8feb5cdef9109aae26b1f435413a2685))
* **auth:** implement post-login redirect to check view and resolve auto-backup offset crash ([7e7b0b5](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/7e7b0b55ad3d8ad03c7dbfbe26c38964af37c1fb))
* **auth:** implement post-redirect-get (PRG) pattern for user profile updates ([f839a98](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/f839a98df140f89fb866082d69d8a548ae7a3eb4))
* **config/sql:** complete schema synchronization and harden archiving logic ([37776f4](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/37776f46bf0b42959b5831b6476400c726ed5122))
* **controller/paths:** unify template rendering and modernize session data access ([6a9957f](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/6a9957fba395ff2b76003aa412c8e95b370fc05d))
* **controller/ux:** align admin identity strings and normalize template pathing ([4b7e589](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/4b7e589abd473707d61f412eb9518813122f5e9d))
* **core/architecture:** resolve variable collisions, path errors, permission tree anomalies ([9895a82](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/9895a82cc8fba8be10abf4e30edc0f74bc8efe06))
* **core/path:** resolve path concatenation errors and enhance archiving robustness ([aebb7c8](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/aebb7c86e7cf025f1cf3231ac1883ef9080d7ee5))
* **core/paths:** resolve template inclusion errors and harden archiving logic ([9a1d800](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/9a1d8002c50f1ad5b587e7f60245f10a3387f805))
* **core/services:** implement resilient vehicle-type mapping and windows-safe path normalization ([4b980d1](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/4b980d1fd820232a1332ee57cb207b3e2325b149))
* **core:** move system initialization and data seeding before authentication gate ([e364a04](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/e364a0493f0af969289f3e7d17d6667c9c23d990))
* **core:** prevent hash_equals length warnings and apply chronological sorting to history ([d2d9922](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/d2d9922d0773a0709847b53434aa6b2060971f01))
* **dashboard/ui:** harmonize asset pathing and activate administrative action triggers ([ba79974](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/ba79974746069e553b8ee61a72ea8f04bc654822))
* **database/seeding:** synchronize core database seeds with granular system-ID schemas ([a255ac7](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/a255ac7cf53a54b55237315e8c65898beb99cbd6))
* **db:** resolve seeding crash on empty database and refactor default payloads ([7d820cb](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/7d820cb7aad0b61f056b0d79fd22b1e41709d7a7))
* **emails:** unify variable mapping for dual-use templates and harden A4 logic ([16356c0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/16356c062c5e619ae866305dcb14099f587aba12))
* **history:** resolve undefined variable error in permit list view ([6bcd5de](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/6bcd5debfdacaec5b0d7e9cc13550620a89f9df4))
* **infrastructure/mail:** achieve full path consistency across all logging operations ([397fd4c](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/397fd4c33998aceaf63d6716d550c60b13b40d11))
* **infrastructure:** standardize path normalization and harden storage operations ([ef8799f](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/ef8799f4537a58c2db6465e5421f54e3f66221f0))
* **js/ui:** synchronize license plate formatting and voucher validation states ([be4bf74](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/be4bf7485aeec058551d456c89de3d14a1756061))
* **logic/database:** refine temporal validation and complete SQL archive schema ([31a7cd6](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/31a7cd63604007bf309519fc82eb5e80e74d607e))
* **public/entry:** synchronize mail queue thresholds and enhance maintenance resilience ([ed579a4](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/ed579a4ab2ba41b7b92c087770e733b78f6af6d5))
* **security/auth:** remove deprecated legacy level checks from migration endpoints ([adf134e](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/adf134ec348a86c86bb4fc4b162bdb03b30e5177))
* **templates/api:** harden asset detection and synchronize pricing UI ([9563af5](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/9563af5fac525a7b763ac821a8c71f821f9b4a21))
* **templates/history:** modernize magic-link login and unify print document mapping ([d627781](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/d62778190271bfe619a1376ccf9ed56e577c87f8))
* **templates/ui:** unify sub-inclusion paths and encapsulate session access ([d8a50cf](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/d8a50cfbdf108ad2dfdb80c7d70da3ec57e43ec6))
* **ui/history:** recover and modernize history list layout and enhance form navigation ([1c04ce7](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/1c04ce7ca38ef8ca6bcbcf17db4a45087c701e62))
* **ui/ux:** resolve group label inconsistencies and finalize media-ID synchronization ([0c9cb2d](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/0c9cb2df686f3dadaeafdd02d6268d4461384f6c))

### ⚡ Performance

* **scripts:** append minimized suffixes to output files and mirror directories ([59c0b17](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/59c0b177ee1f6d96558eddcd193e1971cb1e805f))

### ⚙️ Refactoring

* **admin:** fix dashboard filter, export handling, migration lifecycle and email notification ([6411e92](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/6411e9275ab62b09784c590acade2aec2950be00))
* **auth/media:** implement failsafe native image pipeline and consolidate ID-based management ([86a16d2](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/86a16d2d309230f389c83b394e95b062d75dc085))
* automate codebase modernization via Rector ([cc081bf](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/cc081bf048c5fd2b749bb8eaf668ab806a46ea8f))
* **config:** add project-wide code formatting and style configuration ([6d84976](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/6d849767e138a463e74ec47b8b52f19bd839577b))
* **config:** decouple domain-specific settings from core technical configuration ([af13646](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/af136463e2ee4a9b8a1756b7495f1a8bf8671f10))
* **config:** decouple internal reasons into dedicated config file and enforce history sorting ([b54e9a2](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/b54e9a24b91a8e290946fe806d548760b5825962))
* **entities:** enforce global immutability and strict typing for domain models ([3a18336](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/3a183363aaf4a54302a368060ccb6c80970ae5b0))
* **js/admin:** implement event delegation for administrative actions ([a7edf63](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/a7edf6322ec5da32b0000ee49278da5c80660345))
* **js:** resolve linting warnings in form-handler and table-sorter ([dfb2494](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/dfb24944545aa003fc387b50e6eac0f4491595da))
* **mail/print:** unify data keys and standardize temporal formatting ([e4e530b](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/e4e530bc5cabb2c6be57c6c37d6f7c53789c48f8))
* **profile/media:** remove deprecated GD functions and resolve template diagnostic errors ([a30c510](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/a30c510576ffe9b84a927966ce7c9a794e126a49))
* resolve coding standard violations and improve code quality ([4ac580b](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/4ac580bcbe4800ad0f8e4727a5d596f235669950))
* **security/ux:** persistent ID architecture and hierarchical recursive permission engine ([a04419f](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/a04419f784fa1f86456d0138213d2f2e3d55e5d6))
* **storage/media:** align MySQL schema with ID-architecture and stabilize image pipeline ([675d69e](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/675d69ef81a06c9f81b9c8e2ec23517f57df6fd9))
* **storage:** global SQL schema capitalization and defensive architecture refactoring ([6b6b7a4](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/6b6b7a495074eefacbaec106aa560f6bd6208131))
* **style:** address PSR12 and coding standard violations ([4f0f2df](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/4f0f2dfc876f26f1eb50c5db677574b8718914f9))
* **templates/emails:** optimize a4 permit document and integrate dynamic opening hours ([d933c38](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/d933c386838df04128b35337c7049741bd124838))
* **ui/admin:** modernize the administrative login interface ([a58624a](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/a58624a2b457d8cddeac86be3a8ac877837dcf86))
* **vouchers:** centralize validation logic into VoucherService ([b753e6c](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/b753e6c9969f15dd2e13cdba9ce42ceb95699b2f))

### 💎 Styling

* **ui:** optimize print layouts and update global CSS styles ([6815ac2](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/6815ac2e764dd3b0087b9f7347bc30dcde735403))

### 🧪 Tests

* **core/services:** validation of auxiliary services and final path integrity check ([003f998](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/003f99883d08adb6ce7637189b941a58fe6ca08a))

### 🧹 Chore / Maintenance

* **templates:** add standardized file headers and licensing information to all phtml templates ([9384f80](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/9384f8022acf6de038e416cc2886d36569c547d4))

## [0.31.1](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.31.0...v0.31.1) (2026-05-16)

### 🐛 Bug Fixes

* **auth:** ensure logout works globally by routing to central admin controller ([c12f786](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/c12f786da07154527f7cf3016421f38bcc035956))

## [0.31.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.30.0...v0.31.0) (2026-05-16)

### 🚀 Features

* **mail/ux:** consolidate queue stability and enhance user data summary ([ca136b2](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/ca136b2ea530b3be1773307fd17eeda65cb75561))
* **mail:** implement asynchronous mail queue and optimized success UI ([1d6740a](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/1d6740ae776d0af692667a72efa59a9e41bbf7c7))

## [0.30.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.29.0...v0.30.0) (2026-05-15)

### 🚀 Features

* **core:** implement intelligent auto-setup and cross-storage data seeding ([8466837](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/8466837f9393565a152eaa7bbe5ff9b1279f9cc8))
* **migration:** implement granular backup management and restore engine ([f448d0c](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/f448d0c46e469e9325eab0aec2cfa51e9cb09b37))

### 🐛 Bug Fixes

* **auth:** implement deny-first priority and live storage permission checks ([4fa1033](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/4fa10335b4d76da7da4505994f49d129c6f8b7d0))

## [0.29.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.28.0...v0.29.0) (2026-05-14)

### 🚀 Features

* **profile:** add personal profile management and self-service password updates ([be018c8](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/be018c8ca363509b56d59418a4811e753c90449e))

## [0.28.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.27.1...v0.28.0) (2026-05-14)

### 🚀 Features

* **auth:** complete overhaul and migration to granular permission matrix system v0.28.0 ([44651e2](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/44651e254b45d8fdf644ab05d8ca54a37d8b17f4))

## [0.27.1](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.27.0...v0.27.1) (2026-05-12)

### 🐛 Bug Fixes

* **ui:** resolve array conversion error and filter inactive vehicles ([edafa55](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/edafa5589dc8093c3bc971bf3caef2810e71f9d0))

### ⚙️ Refactoring

* **core:** implement agnostic vehicle metadata system ([b53fc9b](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/b53fc9bb54c8efccecf4b98daccc7e4372f8a6af))
* **stats:** implement legacy vehicle fallback and active filtering ([fd0b7a9](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/fd0b7a997fb14913ec5dab2b4262afeb5573d118))

### 🧹 Chore / Maintenance

* **env:** upgrade dev-env-blueprint to v0.26.0 ([a26278b](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/a26278b464b1e60cd06cbe3d633d5c9f4b3ab365))

## [0.27.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.26.0...v0.27.0) (2026-05-08)

### 🚀 Features

* **logs:** redesign mail log and implement detailed error reporting ([c064113](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/c064113aa9e0265b251ed3df81bfe61bf39f185d))

## [0.26.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.25.0...v0.26.0) (2026-05-08)

### 🚀 Features

* **stats:** add last used name to ranking and fix table alignment ([51d9d0d](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/51d9d0da95cb59615462043b84aafad1187f4cba))
* **stats:** enhance plot ranking with revenue and email tracking ([4e2b920](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/4e2b9204ebbd4c0a4040a7cdf0760f54f2ffa653))

### ⚙️ Refactoring

* **admin-ui:** global dashboard overhaul and functional unification ([bf2e197](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/bf2e197dfec05431601f7da2d401477531f03c79))

### 💎 Styling

* **admin-ui:** display entry counts for future permits tab ([678fae2](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/678fae259fbab657b87d33a31f469b19d9218644))

## [0.25.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.24.2...v0.25.0) (2026-05-08)

### 🚀 Features

* **stats:** implement comprehensive financial reporting and yearly archives ([9b8b6fe](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/9b8b6fe6c8cb931aa7a5f5f221cfb135446cfab7))

## [0.24.2](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.24.0...v0.24.2) (2026-05-08)

### 🐛 Bug Fixes

* **core:** resolve PHP syntax errors and JS bridge synchronization ([704809a](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/704809a2e2b825d84bc6f487be0b2ebcf06d76fa))
* **form-ui:** restore missing alert styles and add navigation footer ([3e8168f](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/3e8168f4656dab1c2a4487f5e5e0f34d1eec0719))
* **mail:** implement SMTP response code validation and debugging ([aa8b2d6](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/aa8b2d67770f25439150fd1e59ffe3349ac45398))

### 💎 Styling

* **public-ui:** enhance form feedback and implement auto-redirect ([9967f67](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/9967f673963e1fadffc5cd8cf7f65333b84a0810))

### 🧹 Chore / Maintenance

* **release:** v0.24.1 ([ec47e7c](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/ec47e7cff152e91cd9434888a1dcd5b481cc00fb))

## [0.24.1](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.24.0...v0.24.1) (2026-05-08)

### 🐛 Bug Fixes

* **core:** resolve PHP syntax errors and JS bridge synchronization ([704809a](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/704809a2e2b825d84bc6f487be0b2ebcf06d76fa))
* **form-ui:** restore missing alert styles and add navigation footer ([3e8168f](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/3e8168f4656dab1c2a4487f5e5e0f34d1eec0719))
* **mail:** implement SMTP response code validation and debugging ([aa8b2d6](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/aa8b2d67770f25439150fd1e59ffe3349ac45398))

### 💎 Styling

* **public-ui:** enhance form feedback and implement auto-redirect ([9967f67](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/9967f673963e1fadffc5cd8cf7f65333b84a0810))

## [0.24.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.23.0...v0.24.0) (2026-05-07)

### 🚀 Features

* **config:** rename permit storage files for semantic consistency ([f3cd62b](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/f3cd62bce14df4a99a8ee811ec4da31d2b5b586b))

### 🐛 Bug Fixes

* **admin:** dynamicize export extensions and cleanup mail log retrieval ([94c528c](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/94c528c3d135f338a9cee7288d8c75ab5e12faa9))
* **admin:** resolve hardcoded opening hours in admin print view ([10d558e](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/10d558eedf249624f5af0d717c6547b584472c05))
* **api:** clean up legacy code and unused variables in endpoints ([5fff9c6](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/5fff9c6b6be74d3e6e6160ae530695339da922bf))
* **api:** replace manual storage access with service delegation ([bbf3c77](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/bbf3c77ab26912127c2f1c1ef53a41d37c51ce69))
* **arch:** eliminate remaining hardcoded paths and fix dependency injection ([3ea9c22](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/3ea9c22d49a98af20f36c2ea6a2ef160717675b3))
* **arch:** move opening hours formatting to HolidayService ([ddf40ad](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/ddf40adc06d16511cdf0ee7373c4c1afd9467bb9))
* **auth:** unify access level detection and username retrieval ([946f263](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/946f2636678b6338576b7f87c860ca9948273749))
* **check:** dynamicize API and asset paths in public status view ([db13ae3](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/db13ae385f75f4bf9fe9b6909f9245697464e155))
* **config:** dynamicize archive lookup and clean up redundant variables ([aa9f0ac](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/aa9f0ac2680ec3f4d2ff7bf4d14f85cc960fbbd6))
* **config:** eliminate last hardcoded storage paths in container and service ([deffc85](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/deffc8568d13de2a8655700d27313e0430ba25f4))
* **controller:** provide base_url to User and Verification views ([0443195](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/04431955b689b3e415593dbd7f963854d86a8855))
* **core:** dynamicize migration backups and globalize config bridge ([482b8d2](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/482b8d2205308afe5343bdcdd8b82650c7a2dcd4))
* **core:** resolve critical price snapshot ([3b997b3](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/3b997b357e0b1137986b051c321541b1f44588f4))
* **core:** resolve verification redirect bug ([5a235c1](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/5a235c18428e33a5dd104e87a1e9494ec5eda820))
* **frontend:** restore form stability and fix asset path resolution ([574262b](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/574262b26af594a74fbb78358e737c529267a11a))
* **icon:** upload missing icon ([29970c7](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/29970c7e72f9391519f4845dd40fdb39218f6875))
* **maintenance:** resolve base_url detection and asset path errors ([23dfcb1](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/23dfcb19f4fddc5b40165e6b190cc834b2ae7d2e))
* **view:** align variable names for opening hours in admin print preview ([32ce2dc](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/32ce2dc38958fefdfd4129ccdb6b9aeb31150325))
* **view:** resolve remaining magic strings and hardcoded paths in templates ([9e86d46](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/9e86d465be267730d09aa1e763782d2591c2dcb4))

## [0.23.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.22.0...v0.23.0) (2026-05-06)

### 🚀 Features

* hybrid MySQL/JSON storage architecture, migration engine & sync v0.23.0 ([29c2a54](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/29c2a541fd929f1c69239cc44e9438a12d159d3e))

### ⚙️ Refactoring

* finalize hybrid storage and fix strict typing errors ([f9143bf](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/f9143bf50efb23784cb656ac5976a108a42f49ed))

## [0.22.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.21.0...v0.22.0) (2026-05-05)

### 🚀 Features

* **core:** add dedicated admin maintenance mode ([c74fc09](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/c74fc090336cc03bee8ab33ea74acb5a1a836e71))
* **core:** implement maintenance mode via central bootstrap ([e9653c8](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/e9653c834a9a7c36473f1deba2f068612fca1592))

### 🐛 Bug Fixes

* resolve P1014 and P1037 diagnostic errors ([df1ee08](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/df1ee08e4029d52c08b1ec1406eef284ac620052))
* restore corrupted core files after license header update ([3a429d8](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/3a429d8faa2b0bfef7d6650cae2d4ae38cae28af))

### ⚙️ Refactoring

* **core:** use internal include for maintenance mode instead of redirect ([d63c853](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/d63c853b813557183884a413a2e536ce74d65543))

## [0.21.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.20.0...v0.21.0) (2026-05-05)

### 🚀 Features

* **history:** implement dual-auth login and PRG pattern v0.21.0 ([66081ec](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/66081ecfc12a40eb6054f608709b1421904e478d))
* **verify:** implement 6-digit short code for double opt-in v0.22.0 ([5201e5e](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/5201e5eac0eb4f87de0316c8a5b41742c3b098b3))

### ⚙️ Refactoring

* **api:** migrate all API endpoints to central bootstrapper ([04bd341](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/04bd3412f38182577596be83f260841a164499e8))
* **bootstrap:** centralize app initialization and config merging ([c648931](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/c648931a47ea49a01c05e7fcbb4a60dafe7056d1))

### 📚 Dokumentation

* add proprietary license headers to all source files ([15ebb61](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/15ebb61ceeb7036a3279e55ccb031cebc497c73d))
* add proprietary license headers to all source files ([362a0d7](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/362a0d72d089b9a7a1632ca74a09e9ef57b1f1f2))

# Changelog



## [0.20.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.19.0...v0.20.0) (2026-05-05)

### 🚀 Features

* **admin:** advanced voucher engine and issuance workflow v0.20.0 ([0542357](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/054235722675770c91c78dd1e4d5a224b4645f3e))

## [0.19.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.18.0...v0.19.0) (2026-05-04)

### 🚀 Features

* **admin:** enhance universal generator with dynamic pricing and form restructuring ([8d51a4e](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/8d51a4efd9ded79c6c0ab48bee7c07582bb8387a))
* **admin:** finalize universal generator with 4-step layout and dynamic pricing ([919c643](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/919c643ea2fac6b50e12fea6a64b77b8519ba7b6))

### 💎 Styling

* **assets:** add WebP system icons to public/assets/img/icons ([3c83be9](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/3c83be9af18d33be333aff732b2183acadc068a9))

## [0.18.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.17.0...v0.18.0) (2026-05-04)

### 🚀 Features

* **admin/core:** finance monitoring, status fallback & form submission fix ([94093a1](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/94093a1839f9df0f53088b324306b391a079b1bd))
* **config:** make mail log storage and display limits configurable ([1238589](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/12385894482d84dd0841fcce95e43aaa57784279))

### 🐛 Bug Fixes

* **admin:** implement status fallback in detailed check view ([3a3563d](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/3a3563d1cc29d365f6276666cf56d5bc5c021002))
* **core:** enforce global uniqueness for permit IDs across all archives ([0497f5a](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/0497f5a790182696dc675d0001ee0c5402d50aed))
* **voucher:** ensure absolute uniqueness for generated voucher codes ([9b4c9f6](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/9b4c9f680f26bb6ef16d69236068d5194fc64838))

# Changelog



## [0.17.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.16.0...v0.17.0) (2026-05-03)

### 🚀 Features

* **admin:** add direct action buttons to manual permit success message ([bedd7b6](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/bedd7b6e7ba02734e55ac63dd760321143794b64))
* **admin:** finalize universal generator with optional email and advanced validation ([672cef4](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/672cef41a8dc93eb7c28821b3a6d1ae2e8a2a27b))
* **admin:** implement finance monitoring and unify unpaid status display ([c7edbd9](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/c7edbd909d67f7c1850831d98bbf81f5c1245903))
* **admin:** make email optional in manual permit generation ([7387841](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/7387841766cbc3631bb0b2360b835af9816bb98e))
* **check:** add ability to verify permits by license plate number ([4306cbc](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/4306cbcc47577d09c268ec9331aacbf5cdca15c1))

### 🐛 Bug Fixes

* **admin:** align detailed check view logic with public rest period behavior ([5d206b3](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/5d206b34c49dc3bb031ddd36da824ffba8f6c95f))
* **check:** implement smart next-available-slot detection for rest periods ([17a5738](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/17a57386dee6a06c3e308c6e506a05abf0e13d6f))
* **check:** resolve conflicting "today/tomorrow" labels in rest period view ([bb64c62](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/bb64c6295799e72e73e7881ca9890714059fca28))
* **core:** support electric (E) and historical (H) license plate suffixes ([f2dde07](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/f2dde07d8d5ca121b1afb148152bdcc6096e3bae))
* **ui:** synchronize public rest period banner with enhanced controller logic ([4eb0a00](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/4eb0a0093241c8e9154403b63a6406a36d2639d7))

### 💎 Styling

* **admin:** replace text emojis with WebP icons in admin tools tab ([88ae211](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/88ae211e870528c8ff5f82fa12c10a3c14a973fe))
* **admin:** synchronize table columns for future and expired tabs ([9d53554](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/9d53554af868f97b56b04dd7e3c0ae595097e330))
* **ui:** implement full-page status backgrounds and admin status banner ([b7a9bcd](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/b7a9bcdadd256599e83e067e760665d0e95a85b1))

## [0.16.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.15.3...v0.16.0) (2026-05-03)

### 🚀 Features

* **public:** synchronize bidirectional date logic and auto-formatting to public form ([feae62e](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/feae62efa33b37cfc71dac668782163c475918ca))

### 🐛 Bug Fixes

* **admin:** implement bidirectional date synchronization and minimum duration lock ([f72d024](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/f72d024277d000009496b547fd14d716c16a2195))
* **admin:** improve dashboard button symmetry and tool input validation ([e45fd7a](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/e45fd7a2187668e745c19271884787190f33ec41))
* **admin:** resolve mail rendering errors and prevent duplicate form submissions ([75b9b3e](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/75b9b3e74d66fb66befdaafc7a4af7f68cf9d9ad))
* **core:** enhance license plate formatting with manual hyphen override ([64e69ea](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/64e69eabaca66e67b1f022db7e49a32ea09bc079))

### ⚙️ Refactoring

* **check:** transform legacy check pages into structured premium UI ([50969d2](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/50969d2f73d7832322d0a3e6a81e9823f9370a8b))

### 💎 Styling

* **admin:** enhance success alert design and center notifications ([d2a2227](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/d2a2227e7b86d88f37557cdce09a3d5eedce8cc4))
* **admin:** relax date filter constraints and implement soft-sync logic ([e441b73](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/e441b7338ff21f437a1e36cf4b7d6cb10a7fd1fb))
* **ui:** replace emojis with custom webp icons and fix button rendering ([42193dd](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/42193dd36f81bdbdcc455bfe5de9e83a816d0c2f))

## [0.15.3](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.15.2...v0.15.3) (2026-05-03)

### ⚙️ Refactoring

* **admin:** standardize session variables and unify user management UI ([a350f7f](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/a350f7feb448b7fa97ae9076a845050333c43e76))

### 💎 Styling

* **admin:** modernize user management UI and implement role badging ([31aa72e](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/31aa72ee3dbd97ab102734444d881827ba229cbb))

## [0.15.2](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.15.1...v0.15.2) (2026-05-03)

### 💎 Styling

* **admin:** make dashboard navigation menu responsive ([7e280ed](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/7e280edd1123b9e78aac9514d1d99837aecaccbe))
* **ui:** rename "Gutscheincode" to "Aktivierungscode" ([63b36bc](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/63b36bc0f6a2f3d470683ee88f494b04231394d9))

## [0.15.1](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.15.0...v0.15.1) (2026-05-03)

### ⚙️ Refactoring

* **public:** finalize premium application form with dynamic vehicle logic ([130bf1d](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/130bf1dd0731d116ff3ddc6d4a7149df677e0bc0)), closes [#price-display](https://github.com/RaptorXilef/kga-einfahrgenehmigung/issues/price-display)

## [0.15.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.14.0...v0.15.0) (2026-05-03)

### 🚀 Features

* **dashboard:** centralize filters and exports into dedicated tab with iconography ([c07accd](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/c07accd13a3066b7bd0a5b0e5fcac19bb87dd2e0))
* **dashboard:** migrate statistics and ranking to dedicated tabs ([bd705fe](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/bd705febbd9b708b0a16eb2b5cca9412dd10fd14))
* **public:** enhance form UX by hiding redundant fields and highlighting fees ([e9f04d6](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/e9f04d699e1b0694356e4a004fc8263d8df0fc3a)), closes [#price-display](https://github.com/RaptorXilef/kga-einfahrgenehmigung/issues/price-display)
* **public:** improve voucher UX and dynamic pricing display ([a60f36d](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/a60f36d88d6c128e3b882d5969db8ebfe6bf2ec4))
* **ui:** implement bi-directional date binding and safety constraints in admin tools ([dec6703](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/dec6703d2d1191d76bb15c0149ace53527baac22))
* **ui:** unify admin tools into a smart universal permit generator ([687a18b](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/687a18b75099aef7102445249d5ba29b81e0f27b))

### 🐛 Bug Fixes

* **ui:** restore global navigation and filter aesthetics while maintaining premium tools ([f44a171](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/f44a171d60162717575abcc743171f66aa44bdb2))

### ⚙️ Refactoring

* **admin:** unify permit generator with bi-directional dates and conditional fields ([2cce7e8](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/2cce7e81b46194c948e75cbdc9113d1bcf194871))
* **backend:** consolidate payload naming convention for admin tools ([6f3eea6](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/6f3eea622ab96e3f18284cb98fd7c22e17b0c002))
* **dashboard:** elevate global filters to dedicated control bar ([3d5c887](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/3d5c8877bf101a170038b6396cc2075d0cbc0f3c))
* **public:** align application form with premium design system ([2d08bf8](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/2d08bf87438edd8a0a8f12ce39b127c7b291c7f9))
* **view:** complete dashboard modularization and component migration ([bded9d0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/bded9d0de10ce430fa13e265953f53599252bb1f))
* **view:** extract active permits tab to standalone partial ([91abe6a](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/91abe6aec9a5dcd844ee5b067fec01e40bdc165c))
* **view:** modularize remaining dashboard tabs for future, expired and vouchers ([06c86a2](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/06c86a2ee99c6dd0ae47b00ff3970b66afd4cf1c))

### 💎 Styling

* **admin:** achieve pixel-perfect symmetry and isolated layout logic ([e6a3cea](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/e6a3cea40bb8763a095766e72bf1ddf367de8cd7))
* **admin:** finalize dashboard UI with pixel-perfect symmetry and adaptive containers ([2df7472](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/2df747246ebfb40802ff08d59b16e816e1f5f8f5))
* **admin:** fix heading alignment, restore badge colors and unify export UI ([bc8c03a](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/bc8c03a75d0bd7a03de7970cbd28644b4c06a579))
* **admin:** overhaul universal generator with premium UI and custom purpose logic ([f878d4d](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/f878d4dbcdeffbec3dbcc3f83a48ae57bd5589eb))
* **admin:** synchronize export tab with premium action card design ([dd2cf15](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/dd2cf154346f0f3c2015426cf40a7bad39c1ec05))
* **admin:** upgrade navigation to modern segmented control and unify export UI ([e694615](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/e694615d13b4af83bec09019dc9e197f6044fec8))
* **dashboard:** center navigation and fix absolute icon positioning ([4ac40ff](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/4ac40ff60cd5b5b1de867dd2ba077bbc5704bcee))
* **dashboard:** finalize polishing of stats, vouchers, and log tabs ([fda3915](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/fda3915b3f4e0608d4fad24c6c98794e6cab928d))
* **dashboard:** finalize styling for active, future, expired, tools, and export tabs ([d6d3fda](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/d6d3fda92e7e16a347ea889cf441159dd6d53777))
* **dashboard:** implement responsive wrapping grid for export actions ([0327673](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/032767378e63dd94453d1a945edca505231c3424))
* **dashboard:** implement unified design system and content centering ([095fdfa](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/095fdfa6688d99d4b7c86519a4ae359bc74fbadb))
* **dashboard:** upgrade export UI and fix search input display ([3a0533e](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/3a0533e5d3ec60d0cc7979d23f1164d53c74ec34))
* **public:** final centering and typography polish for application form ([0ff33d4](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/0ff33d4ff8a3166f6f2c908efa9fefed76601b70))
* **public:** relocate price display to final summary position ([841e38d](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/841e38da7df0e007118876da3b0f23a3cdbb2d42)), closes [#price-display](https://github.com/RaptorXilef/kga-einfahrgenehmigung/issues/price-display)
* **ui:** align global header and test indicator with new design system ([1eacaa0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/1eacaa0b1b7a27062505fd46e031d1cf4367c2b3))
* **ui:** animate test mode indicator with marching stripes ([6c4388a](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/6c4388a83e7d0781e209fd164266df1c1fb979b0))

### 🧹 Chore / Maintenance

* **arch:** design new template partial architecture ([d41e19e](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/d41e19e7809161c064851bb2b5b743c8be649992))

## [0.14.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.13.0...v0.14.0) (2026-05-02)

### 🚀 Features

* **admin:** implement voucher management and permit suspension ([3cabc2c](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/3cabc2c542ac3f2cab785cec42015037ca35cbd2))
* **permits:** implement template engine for flexible durations and types ([21cbe2b](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/21cbe2bb5659b2e1fefa5e130ff0fa818f980469))
* **storage:** implement yearly archiving and incremental history loading ([148af21](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/148af21bfaf7ec5a92d9f7460fc6313ab6d48fdd))
* **vouchers:** implement advanced voucher types with pre-filled data and QR codes ([5b783e1](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/5b783e177562b59fe49f29d664311d2ceebc8530))
* **vouchers:** implement multi-template support for permanent and custom permits ([dd0366c](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/dd0366c661a4c88623b4cb8bca79e1222b9aeee1))
* **vouchers:** implement pre-filled vouchers with QR and field locking ([591bce3](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/591bce380f603b0da04b3a136cb9a461ac94e8ee))
* **vouchers:** implement pre-filled vouchers with QR and self-deletion ([8bea118](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/8bea118b5b879414a6c68af6f8d114923720947c))

### 🐛 Bug Fixes

* **arch:** resolve static analysis findings and stabilize view rendering ([211a2ee](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/211a2ee5146d84de56068a46fcc03001b7b3906b))
* **core:** finalize controller-service integration and resolve rendering issues ([4730877](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/47308770e2e1797a16609c397d972177a6d06faa))

### ⚙️ Refactoring

* **core:** finalize Value Object integration and restore payment mail logic ([85b4232](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/85b4232745fc332ed81a526320c70e337e96b1b4))
* **core:** migrate to controller-service architecture and implement features ([44cba7d](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/44cba7da5ba864cccc272e4caeb0f39dc044646e))
* **domain:** finalize Value Object architecture and cross-layer integration ([c73ce29](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/c73ce29517078fd23d000d27c71047e6e10e1bde))
* **storage:** resolve code duplication via StorageMapperTrait ([ba34a51](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/ba34a51c35924107ddc118a65c7ec6581de8d0a4))

## [0.13.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.12.0...v0.13.0) (2026-05-01)

### 🚀 Features

* **history:** implement document re-print for verified tenants ([3bcc65b](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/3bcc65b89c522f662aede6949337c7ce0a14e4d8))
* **history:** implement Magic Link service for tenant access ([08d4cfb](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/08d4cfb7ca23bb9c87fbc9f2ddef7596a1eff303))
* **history:** implement tenant portal with passwordless magic links ([f3b76c2](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/f3b76c2b4fb4943b4938d4897a6502652765d22c))

### 🐛 Bug Fixes

* **qa:** resolve complexity and type-hinting issues in history portal ([4aa553c](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/4aa553c80786322727829319af5de15171a13497))
* **qa:** resolve final PHPMD ElseExpression in HistoryController ([ea9609f](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/ea9609fcba7ff85a885f3824b5ab9d663d169bab))

## [0.12.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.11.0...v0.12.0) (2026-05-01)

### 🚀 Features

* **admin:** implement tools tab for manual bookings and vouchers ([2b740b6](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/2b740b68773a409d08419eb1b9417f21ec4b2002))
* **api:** complete 2-stage verification and payment finalization ([e30ff96](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/e30ff962c1b7e81d9fffad2eabe6292435490877))
* **api:** implement paypal order creation for verified permits ([58c9971](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/58c99715db0cb92e49883c0e5a076795e758924b))
* **core:** implement voucher service and internal comment persistence ([11bc186](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/11bc186fdb940f9d272929050659f2006a5fd3d5))
* **logic:** implement public voucher redemption and fix service access ([c81e99a](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/c81e99a571f97f629cc3575cf36ff0ba79447062))
* **workflow:** enforce email verification before payment or voucher usage ([f54cfb8](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/f54cfb8f352c745f084da0210e03bf083d8dcb70))
* **workflow:** implement 2-stage pending system for improved data quality ([7e12daa](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/7e12daa20804c03e172d6eeb1ea68731c4e0e1b3))

### 🐛 Bug Fixes

* **controller:** resolve dependency errors and refactor verified request access ([bc4a534](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/bc4a5342cb727cd027e32e76af3f3f710dbf6674))
* **qa:** ensure identifier uniqueness and resolve PHPMD/PHPStan violations ([8976bea](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/8976bea7d2008b9b581fcaf62ea3eb7057cc97da))
* **qa:** resolve phpcs violations and scale identifier for 1400 plots ([339a826](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/339a82642d5720732e67e21eddb994d466ac782f))

### 🧹 Chore / Maintenance

* **cleanup:** remove legacy paypal logic and unused dependencies ([66f37ec](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/66f37ecb2ee350788004907dc7e577c25326e9ca))

## [0.11.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.10.0...v0.11.0) (2026-04-29)

### 🚀 Features

* **admin:** implement email logging and dashboard history tab ([b4aff46](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/b4aff46ba425b6305e815e99e90745566fc80f62))
* **check:** add granular validity states for rest periods ([df10c15](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/df10c15d85dc2e78ad6a2532be0537af873c9cd6))
* **logic:** implement overdue tracking and granular opening hours matrix ([cf7fb59](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/cf7fb5920efcf1fc6cc46afeae3f82ba3131e578))
* **logic:** implement temporal overlap validation for parcel permits ([e492366](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/e492366204ad0a5a5ae722062f4a42addbfbbe12))
* **logic:** implement two-stage overdue escalation and matrix-based holiday check ([5f0670d](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/5f0670d5dda82bcef9be6c56c7f431bbc31b0353))

### 🐛 Bug Fixes

* **container:** resolve dependency mismatches for HolidayService and CheckController ([566207e](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/566207e35068c8acea1167ae07a72652d78a0b61))
* **qa:** resolve static analysis violations and stabilize template context ([1fed181](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/1fed18150bd681e3ad5ba53de72a61500d1ddc68))

### ⚙️ Refactoring

* **storage:** enforce immutable request timestamp across all layers ([6d4d943](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/6d4d9432286c8c307885b63280c18456c31b6b2b))

## [0.10.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.9.6...v0.10.0) (2026-04-29)

### 🚀 Features

* **auth:** enable user creation for admins and fix template variable scope ([060a5c0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/060a5c05bd1ffee42fb54d6c5279872e24875662))
* **auth:** implement hierarchical user management and permission matrix ([d8fb652](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/d8fb652fd8816e092633177c801e0fd49126d591))

### 🐛 Bug Fixes

* **ui:** finalize v0.9.7 identity system and eliminate template warnings ([c164e68](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/c164e68a12a99a7c80c6c3d5c9ca614c418e594e))

### ⚙️ Refactoring

* **user:** reduce cyclomatic complexity and eliminate else expressions ([86ababc](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/86ababcebb01f22624b1ce665ce20e3be17838f4))

### 🧹 Chore / Maintenance

* **release:** v0.9.7 - implement user management system and 4-tier RBAC ([37519e7](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/37519e73549de28579b68357aebd7024865da9d1))
* **update:** update php-js-dev-env-blueprint to version 0.25.1 ([d690b7f](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/d690b7f6c58db6dc645e052c8d46256ca6bed309))

## [0.9.6](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.9.5...v0.9.6) (2026-04-28)

### 🧹 Chore / Maintenance

* **release:** v0.9.6 - achieve zero PHPStan violations on level 6 ([521a5c0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/521a5c0e744b8e7cc769468dc4008b6ae83041ca))
* **release:** v0.9.6 - complete generic type coverage and fix container parsing ([666958b](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/666958b7463a98d21d6758f9b801d7abad7f0442))
* **release:** v0.9.6 - implement PHPDoc generics for array types ([18863e8](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/18863e888abaa9cb35762283b8da8683ca5f185c))

## [0.9.5](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.9.4...v0.9.5) (2026-04-28)

### 🐛 Bug Fixes

* **arch:** register AuthService in container and restore full admin logic ([efa35b1](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/efa35b1d963a3023d25bf2b205de00b305f359bd))
* **release:** v0.9.5 - fix template scope and unused controller parameters ([e8a4eff](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/e8a4eff78caca526525fae0434e9878691019512))

### 🧹 Chore / Maintenance

* **arch:** harmonize view rendering and eliminate unused variable warnings ([4afb686](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/4afb686ea9c0d0bcec19ace37a8cdfacde7ca50d))
* **arch:** implement view-render pattern to eliminate linter noise ([ecfb009](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/ecfb0092cd568e8a3fb6a7605712504051c0f00e))
* **release:** v0.9.5 - complete application migration to controller-based architecture ([fd13bfc](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/fd13bfccb11bde9b0c97d9967f0a49e3740af798))
* **release:** v0.9.5 - complete public directory logic migration ([a84e30a](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/a84e30a4bb941d9f594d2d490af7a619dda15e28))
* **release:** v0.9.5 - eliminate exit expressions and reduce complexity ([11ce95a](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/11ce95acb0fefeb64866e3a19f75fc905f84d9eb))
* **release:** v0.9.5 - migrate admin logic to namespaced controller ([2f9d30a](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/2f9d30ab43a5a9cd0dbd66e1d2072592e523a012))
* **release:** v0.9.5 - migrate email verification to VerificationController ([dd0bcfd](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/dd0bcfd1efbc7949a14253228cc1e845164c62d0))
* **release:** v0.9.5 - migrate payment api to PaymentController ([9e69043](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/9e690433739ec795fda64a1ccc20e93708ad7309))
* **release:** v0.9.5 - migrate permit validation to CheckController ([d39ff60](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/d39ff60cb4c1a83f6b9be64151d0b2e25f490b26))

## [0.9.4](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.9.3...v0.9.4) (2026-04-27)

### 🧹 Chore / Maintenance

* **release:** v0.9.4 - enforce clean architecture and decouple configuration ([216f55c](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/216f55cc68d35f79747695531d30186d0534aa6e))
* **release:** v0.9.4 - finalize dependency inversion in service container ([c9ca4fb](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/c9ca4fba4ebd0faed653533cb3c44ac01412ded0))

## [0.9.3](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.9.2...v0.9.3) (2026-04-27)

### 🧹 Chore / Maintenance

* **qa:** adjust PHPMD rules for architectural requirements ([04fc6bb](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/04fc6bb4932ba164c7227f66827b02a416977c03))
* **release:** v0.9.3 - global FQCN support and file-based authentication ([a10bfdd](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/a10bfdda4e41047d9b55e043e1da3bd06dd8e99c))

## [0.9.2](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.9.1...v0.9.2) (2026-04-27)

### 🧹 Chore / Maintenance

* **release:** v0.9.2 - resolve linter issues and prepare paypal testing ([7677efa](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/7677efa2ac5037650174e1712c67fcb800108dfe))
* **release:** v0.9.2 - satisfy phpcs requirements and modernize payment service ([0a45822](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/0a458229ea6513e9fdf569566c97aff94be1484a))

## [0.9.1](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.9.0...v0.9.1) (2026-04-27)

### 🧹 Chore / Maintenance

* **release:** v0.9.1 - externalize user auth and fix critical API paths ([1e4ee42](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/1e4ee42a106948b2566eb29befb6f305ecd9b8e6))

## [0.9.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.8.0...v0.9.0) (2026-04-27)

### 🚀 Features

* **api:** implement create_pending endpoint and PayPal order generation ([99ecb37](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/99ecb3754be0fac8aed1fe31f2cb76e7fce7ce61))
* **security:** implement double opt-in for bank transfers and paypal flow ([0906c90](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/0906c9002dd24afadb759fe52f35297ea7aa259d))

### 🐛 Bug Fixes

* **core:** resolve variable scope issues and modernize curl usage ([1a21067](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/1a2106750bb3b23ce793d55e809cc2d4f0aeb947))

### 🧹 Chore / Maintenance

* **release:** v0.9.0 - implement double opt-in and live paypal flow ([703dd41](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/703dd413deb486342bd6ce85d4700e9f99a994eb))

# Changelog



## [0.8.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.7.1...v0.8.0) (2026-04-27)

### 🚀 Features

* **core:** implement environment-aware architecture and paypal integration ([e7883ca](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/e7883ca55d2b1d332767800dd22210a96e592ab4))

### 🧹 Chore / Maintenance

* **release:** v0.8.0 - finalize payment architecture and fix template scope ([b966713](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/b9667136c0b217d1dcf5c3963a2e91c3e8ed20b1))

## [0.7.1](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.7.0...v0.7.1) (2026-04-27)

### 🧹 Chore / Maintenance

* **release:** v0.8.0 - architecture refactoring, dev-mode and paypal integration ([e34d90c](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/e34d90ca1573e84fb1435c909ca8a6b135f003d1))

## [0.7.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.6.0...v0.7.0) (2026-04-27)

### 🚀 Features

* **admin/check:** implement dev-mode, manual search, and partial ID matching ([dc5f38c](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/dc5f38cd6ed817b1e9677dadd51d551757749e20))
* **admin:** add real-time dashboard search and refactor JS handler ([0c75ccb](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/0c75ccb15eb4a07102667cef19b5a5ef7102b46f))
* **admin:** complete association dashboard with tabs and print preview ([cde7513](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/cde75133298827a38fa30da652d82a6ddd82c65d))
* **admin:** implement login template, dashboard search and manual activation ([18dfa00](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/18dfa005e3708c18c18dfb92077cadcf236e5cfc))
* **admin:** implement tabbed dashboard view for permit grouping ([67855b9](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/67855b9d345653bf4850fda6a9feb5c094b3b598))

### 🐛 Bug Fixes

* **storage:** update JsonStorage mapping for expanded Permit entity ([7bc0651](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/7bc0651fab053ae519524b257b902eec5e5470d2))

### ⚙️ Refactoring

* **admin:** optimize CSV export for German Excel compatibility ([dc64d46](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/dc64d4648716e69cd16c7836469cd285c64299e1))

### 💎 Styling

* enforce global namespace backslashes for classes ([34be12d](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/34be12dd9cb7f62431819d93728012b4e98d782d))

### 🧹 Chore / Maintenance

* finalize IDE environment and rector modernization ([6cbad2b](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/6cbad2bfc9a1d6cac281ff7afa86791006afcbd1))
* **release:** v0.7.0 - administrative dashboard with search and tabs ([dde15c7](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/dde15c7129b351602bc81f7ef46cfe2ed2f40912))
* **style:** synchronize php-cs-fixer rules with rector and optimize performance ([13bc68c](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/13bc68c5fb8939820492e289dd3ccab6a34361c6))

# Changelog



## [0.6.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.5.0...v0.6.0) (2026-04-26)

### 🚀 Features

* **admin:** implement secure login and multi-level dashboard ([8131e7d](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/8131e7d26ee1f8aeb29e2efe642f2f65129a8d14))
* **admin:** implement statistics, date filtering, and data export ([0f0d64d](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/0f0d64db66047edb1f8bed1350b22f89951ace89))

### 🧹 Chore / Maintenance

* **release:** v0.6.0 ([dd93e34](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/dd93e347bd9068cbdf35ebcf131ac0294522d293))

## [0.5.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.4.1...v0.5.0) (2026-04-26)

### 🚀 Features

* **config:** implement v0.4.0 configuration and session-aware check ([701f2c0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/701f2c0398105f1bcf1c4d510dc8b14fbe321e33))
* **core:** implement unified identifier and EPC-QR payment integration ([b2b63b9](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/b2b63b9780edb198482b42e7cfdb6b528da2a94a))
* **frontend:** implement v0.4.0 form with dynamic fields and JS logic ([d04f469](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/d04f46975e583ce21e32a26d8b3b86386a66804c))
* **mail:** implement professional 3-mail system with v0.5.0 standards ([597f622](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/597f622e82b9318760ed9e7b9146634421af39d5))
* **view:** implement A4 print template and privacy-aware check logic ([8c94f95](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/8c94f950dea1e1996da295bba9f7deb88022750f))

### 🐛 Bug Fixes

* **js:** correct license plate regex and resolve biome linting ([d640524](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/d64052482b6f7ba8ffa0def6ffa22c8b1a594cfa))
* **js:** prioritize Berlin city code in license plate formatting ([9e079c1](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/9e079c1b7770af28be739810f632b111eef6f140))
* **view:** align check views with privacy and admin requirements ([a7e2cd3](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/a7e2cd3a80c6957359e6d572ba0a993533f82ca2))

### ⚙️ Refactoring

* **core:** migrate to v0.4.0 root-architecture and extended permit logic ([d43f83a](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/d43f83aed276dba5e65bc815561c8b3905b27bbc))
* **js:** migrate form-handler to OOP and implement Berlin holiday logic ([947d742](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/947d742e3125dbcf2faff1bbb98a611ac84aaad4))

### 🧪 Tests

* **js:** implement comprehensive Vitest suite for PermitFormHandler ([9a2fb25](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/9a2fb25bcf666aea0828bd1873f3abcf9c3800ca))

## [0.4.1](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.4.0...v0.4.1) (2026-04-26)

### ⚙️ Refactoring

* **arch:** flatten directory structure and optimize path resolution ([ee40888](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/ee408881bbeca8b206b8281b9dd80bf97882ee4e))
* **arch:** flatten directory structure and optimize path resolution ([9954a46](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/9954a46aa04b70d58bf51262446cf33157e9a8fb))

### 🧹 Chore / Maintenance

* **env:** initialize high-end dev-ecosystem via blueprint ([651eb8d](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/651eb8db6f39386af3968e096a1cee977da3cb9d))

## [0.4.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.3.6...v0.4.0) (2026-04-24)

### 🚀 Features

* **workflow:** implement conditional bank transfer and v0.3.0 security enhancements ([4ee9ec1](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/4ee9ec15e54615fcaeba4d8818d2a15152d52c43))
## [0.3.6](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.3.5...v0.3.6) (2026-04-24)

### 🧹 Chore / Maintenance

* **release:** implement hook-based changelog generation and staging ([7e1479f](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/7e1479f648967c4e84e808b0068f5dce61167acc))
* **release:** v0.3.6 ([b98ed1e](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/b98ed1e007786364d8faf2d85d0857fc8636a3be))
## [0.3.5](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.3.4...v0.3.5) (2026-04-24)

### 🚀 Features

* **test:** check if changelog formatting works ([ccd8765](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/ccd8765b2a47fce92630945d46312925e4df22ff))
* **test:** check if changelog formatting works 2 ([2501e81](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/2501e8186d91dd13dbb1c741a3496c83884d7497))
* **test:** check if changelog formatting works 3 ([459d985](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/459d98545b692066e44fb349bb0d5e4ce7c31133))

### 🐛 Bug Fixes

* **changelog:** implement hybrid sync/async config and inline release-it types ([933ad05](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/933ad05225d86aed1752361c0235fe059eba2402))
* package-lock ([b823749](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/b8237491d7148f5a656f85b21725b7d7bb66b4a6))
* **release:** disable internal git-log and force conventional-changelog plugin ([655d4dd](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/655d4dd31f54225611ed1fe6d7b7c24d4ddc8227))
* **release:** inline changelog configuration ([5b791d8](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/5b791d8290f6d598bf5140ffb73fba37e1cb6004))

### 🧪 Tests

* ahhhhh ([458bca8](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/458bca834d7159baa9a63b1e853323e4e5567165))
* i hate it ([93b2f08](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/93b2f08aa1a4c23cf77647c5468ca284cd13250c))
* ich will nicht mehr ([68f118a](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/68f118a25d2bc396a2db5bd4b86bb35aabd41000))
* other releaseit config ([4ece35e](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/4ece35e481c33e925557a679e67f7c681b3dfba3))
* please work ([d4756d5](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/d4756d59551f8b2658904bb18582d8685d719960))
* reset release-it ([ce72bca](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/ce72bca8314b333779d6724135678fe404105685))
* test with script ([2923338](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/2923338b32b63eb7a0726a709e49d0e4954dd637))
* will this work? ([635ddb5](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/635ddb50d05cb16904dacc23ab1003067c691a95))

### 🧹 Chore / Maintenance

* **release:** v0.3.5 ([aa8757e](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/aa8757e042b52ab93dc590b2cb9f9b771ab3e640))
## [0.3.4](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.3.3...v0.3.4) (2026-04-24)

### 🐛 Bug Fixes

* **changelog:** migrate to conventionalcommits preset and fix async config ([625ffe6](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/625ffe6e25a4948806de75a9a0ee1f47a59b8505))

### 🧹 Chore / Maintenance

* **release:** v0.3.4 ([4058d71](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/4058d716bf8ccf14d3ea3dafa09020e166cad137))
## [0.3.3](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.3.2...v0.3.3) (2026-04-23)

### 🐛 Bug Fixes

* **changelog:** rem old changelog ([79a258a](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/79a258ac2a5a18c377860459718c6fc2ff2b8745))

### 🧹 Chore / Maintenance

* **changelog:** rebuild history and fix configuration immutability ([6c59f6f](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/6c59f6f07151023cef519a028d9baa0e6c60ecf7))
* **release:** v0.3.3 ([ee2643f](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/ee2643fbe808b7d4c0e0845ae4ddf7b2b4a4705e))
## [0.3.2](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.3.1...v0.3.2) (2026-04-23)

### 🐛 Bug Fixes

* **changelog:** rem old changelog ([90a1f06](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/90a1f063022532a4e1b721b5c44aaeb2c9ad2324))

### 🧹 Chore / Maintenance

* **release:** v0.3.2 ([2e65282](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/2e652821cb7f4616d03ba42d9badf74e1917479c))
## [0.3.1](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.3.0...v0.3.1) (2026-04-23)

### 🧹 Chore / Maintenance

* **release:** v0.3.1 ([a86a970](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/a86a9706da7dcbd98cd9bca3a029a37a2ef4b2e9))
## [0.3.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.2.0...v0.3.0) (2026-04-23)

### 🚀 Features

* **check:** upgrade to v0.2.0 and optimize check logic ([f0dbe43](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/f0dbe43a53405a2f802f230ea533088adb56d5f5))
* **mail:** implement v0.3.0 permit design with security features ([224271b](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/224271bda067fc5a36f25731c6d2f5d890704f84))
* **security:** implement server-side price matching and dual check views ([8295df9](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/8295df9ddedf360bd6298924a1405cd43d5dcc27))
* **security:** implement strict server-side amount validation for paypal ([0429ed5](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/0429ed5a6dca00270f43f50781c65f775d6eb423))
* **view:** finalize dual-check templates in bem style ([c84ff08](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/c84ff0863c86fed7837b5b228763e0539cfd55b5))
## [0.2.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.1.0...v0.2.0) (2026-04-23)

### 🚀 Features

* **admin:** implement admin view and idempotent service logic ([5f3adf0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/5f3adf0b850b861092b028a6b80fceb789589318))
* **api:** implement secure paypal capture endpoint ([2de5be7](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/2de5be7e99f14094ef3f988186e0a76342c83b97))
* **arch:** unify anchor-system across all entry points ([4f54c21](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/4f54c214324f7363a2f5e6ef88a3f63b6dc1795b))
* **core:** implement permitservice for workflow orchestration ([d7a771a](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/d7a771a29de8d4148ec3923b4557df39d1b102fc))
* **infra:** finalize directory anchoring and tool configurations ([ed60d12](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/ed60d129275a44fe2966aba7c6471580066d8aea))
* **logic:** implement multi-pricing and dual-view check system ([a1b7cb1](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/a1b7cb124fe84ab3f9ff4adda19884a4b7a58a75))
* **mail:** finalize smtpmailservice and container registration ([d894a42](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/d894a429efda03cbb6eb0869f237f5df987fd32f))
* **mail:** implement template-based mail service ([3caadb6](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/3caadb669f989afa19c9230a7ddc05883a5599e5))
* **payment:** implement secure server-side paypal capture ([46fa51c](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/46fa51c61705bd15a8f6660aed2d2232dcc763b4))
* **storage:** implement mysqlstorage and admin migration logic ([1bda1eb](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/1bda1eb88bd728323407b0fa9eb14083b1eda804))

### ⚙️ Refactoring

* **app:** transition to container-based entry point ([8d3d437](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/8d3d43761c92f79cc7b77ce59a255d917e39bdff))
* **arch:** implement path anchoring for deployment flexibility ([fbe2777](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/fbe2777ee2dda9eabdc34d556e7e8052ec336210))
* **infra:** establish independent core composer configuration ([3a160ab](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/3a160abd26cfba11b07d3828954d70f58babd46f))
## [0.1.0](https://github.com/RaptorXilef/kga-einfahrgenehmigung/compare/v0.0.1...v0.1.0) (2026-04-23)

### 🚀 Features

* **core:** implement permit entity and json storage provider ([ae9e23a](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/ae9e23a7a88fec23d08187e118a69a38766681a8))
* **upload:** upload project-base ([6af8f8e](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/6af8f8e893e9f5632670b30b7eb229c71c49685d))

### 🐛 Bug Fixes

* resolve phpcs standards registration and enable fixer ([a960442](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/a960442e37f18ff070cd31e5abc5ddc582441e29))

### 🧹 Chore / Maintenance

* automate phpcs standards path registration ([8e8c5fa](https://github.com/RaptorXilef/kga-einfahrgenehmigung/commit/8e8c5fa2d63b0eda66203cfa8c5545826325e65a))
## 0.0.1 (2026-04-23)
