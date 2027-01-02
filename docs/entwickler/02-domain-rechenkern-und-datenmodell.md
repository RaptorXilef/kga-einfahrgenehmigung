# 02 - Domain-Rechenkern und Datenmodell (SharedKernel & Permit)

Dieses Dokument beschreibt den in **Phase 2A** eingefuehrten Clean-Room-Domain-Rechenkern unter `src/SharedKernel/Domain/`, den in **Phase 3A** ergaenzten reinen `Permit/Domain`-Rechenkern unter `src/Permit/Domain/` sowie die verbindlichen Datenmodell-Konventionen fuer die Fach-Slices (`Permit`, `Voucher`, `Finance`, `Reporting`).

Alle Klassen in `src/SharedKernel/Domain/` und `src/Permit/Domain/` sind reine PHP-Klassen bzw. Enums/Attribute mit **0 Symfony- und 0 Doctrine-Abhaengigkeiten** (erzwungen durch `deptrac.yaml` und `final readonly class`). Phase 2A benoetigt **0 Datenbank-Migrationen**; Phase 3A fuehrt die Tabellen `permits` und `pending_permit_verifications` ein (`Version20270103000100`).

## Clean-Room-Prinzip: Keine Legacy-Platzhalter in der Domain

Im Vorgaengersystem wurden optionale oder DSGVO-anonymisierte Werte teilweise ueber magische Platzhalter-Strings abgebildet (z. B. `'---'`, `'XXX-XX 9999'`, Parzelle `'0'`). Im Clean-Room-Neubau gilt strikt:

- **Keine Platzhalter in Domain-Value-Objects:** `LicensePlate` und `PlotNumber` lehnen Leerwerte, Null-Parzellen (`'0'`, `'000'`), reine Dummy-Woerter (`TEST`, `KEIN`, `KEINS`, `AUTO`, `PKW`, `LKW`, `UNBEKANNT`, `XXX`, `DEMO`, `FAKE`, `NULL`, `NONE`) sowie Zeichenketten aus drei oder mehr `X` (`/^X{3,}$/`) konsequent mit `\InvalidArgumentException` ab.
- **Explizite Nullability & Anonymisierung im Datenmodell:** Optionale Kennzeichen werden in Persistenz-Entities als `NULL` modelliert. DSGVO-anonymisierte Einfahrgenehmigungen werden ueber ein explizites Flag `is_anonymized = true` und genullte personenbezogene Spalten dargestellt - niemals ueber Fake-Kennzeichen oder Parzelle `'0'`.
- **Saubere Mapping-Grenze in Phase 7:** Die Ueberfuehrung historischer Platzhalterwerte aus v0.83.4 auf `NULL` / `is_anonymized = true` erfolgt ausschliesslich im idempotenten Importer (`app:legacy:import`).

## Value Objects in `src/SharedKernel/Domain/`

Neben `ClockInterface` und dem Marker-Attribut `Attribute\EncryptedField` umfasst der gemeinsame Rechenkern sechs unveraenderliche Value Objects (`final readonly class ... implements \Stringable`):

| Value Object   | Datei                                      | Kerninvarianten & Normalisierung                                                                           | Oeffentliche API                                                                                                                         |
| -------------- | ------------------------------------------ | ---------------------------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------- |
| `PermitCode`   | `src/SharedKernel/Domain/PermitCode.php`   | `trim()` + `strtoupper()`, nicht leer, `strlen <= 50` (`MAX_LENGTH`)                                       | `fromString()`, `value()`, `equals()`, `__toString()`                                                                                    |
| `LicensePlate` | `src/SharedKernel/Domain/LicensePlate.php` | `2..15` alphanumerische Zeichen (`MIN_ALNUM_LENGTH`, `MAX_ALNUM_LENGTH`), Buchstaben + Ziffer, Spam-Filter | `fromString()`, `toDisplay()`, `toNormalized()`, `equals()`, `__toString()`                                                              |
| `PlotNumber`   | `src/SharedKernel/Domain/PlotNumber.php`   | Positiv (`1..$maxPlotNumber`, Default `9999`), max. `16` Zeichen, kein `'0'`, keine Steuerzeichen          | `fromString()`, `fromInt()`, `toDisplay()`, `toNormalized()`, `toLegacyPadded4()`, `equals()`, `__toString()`                            |
| `MoneyCents`   | `src/SharedKernel/Domain/MoneyCents.php`   | Nicht-negativer `int`-Cent-Betrag, Ueberlauf-/Unterlaufschutz, exakte Ganzzahl-Rundung                     | `fromCents()`, `zero()`, `fromEuroDecimalString()`, `cents()`, `add()`, `subtract()`, `applyPercentDiscount()`, `toEuroFormatted()`, ... |
| `EmailAddress` | `src/SharedKernel/Domain/EmailAddress.php` | `trim()`, keine Steuerzeichen, `strlen <= 180` (`MAX_LENGTH`), `FILTER_VALIDATE_EMAIL`, UTF-8-Lowercase    | `fromString()`, `toString()`, `domain()`, `equals()`, `__toString()`                                                                     |
| `VoucherCode`  | `src/SharedKernel/Domain/VoucherCode.php`  | `trim()` + `strtoupper()`, keine Steuerzeichen, `3..50` Zeichen, `/^[A-Z0-9][A-Z0-9_-]*$/`                 | `fromString()`, `value()`, `equals()`, `__toString()`                                                                                    |

### `PermitCode`

Eindeutiger Genehmigungscode (inkl. Kompatibilitaet fuer gedruckte Legacy-QR-Codes unter `GET /check?code=...`). Fuehrende/nachfolgende Leerzeichen werden entfernt und der Code in Grossbuchstaben normalisiert (`MAX_LENGTH = 50`).

### `LicensePlate` (KBA-Erkennung, Separator-Erhalt & Blind-Index-Form)

`LicensePlate` trennt strikt zwischen **Anzeigeform** (`toDisplay()`) und **normalisierter Such-/Blind-Index-Form** (`toNormalized()`):

1. **Zeichen- und Missbrauchspruefung:**
   - Erlaubt ausschliesslich Unicode-Buchstaben (`\p{L}`), Ziffern `0-9`, Leerzeichen und Bindestrich (`-`); Steuerzeichen (`\p{C}`) werden abgewiesen.
   - Nach `mb_strtoupper(..., 'UTF-8')` und Entfernung von Leerzeichen/Bindestrichen muss die Laenge zwischen `2` und `15` Zeichen liegen und mindestens einen Buchstaben sowie eine Ziffer enthalten.
   - Dummy- und Platzhalterwerte (`SPAM_WORDS`: `TEST`, `KEIN`, `KEINS`, `AUTO`, `PKW`, `LKW`, `UNBEKANNT`, `XXX`, `DEMO`, `FAKE`, `NULL`, `NONE` sowie `/^X{3,}$/`) werden abgelehnt.
2. **Explizite Trennzeichen erhalten (`normalizeExplicitSeparators()`):**
   - Enthaelt die Eingabe bereits `-` oder Leerzeichen, bleibt die Struktur erhalten (mehrfache Leerzeichen/Bindestriche werden geglaettet, Leerzeichen rund um `-` entfernt).
3. **Trennzeichenlose Eingabe & Longest-Prefix-KBA-Erkennung (`formatSeparatorless()`):**
   - Passt die normalisierte Eingabe auf `/^(\p{L}{2,5})([0-9]{1,4})([EH])?$/u`, wird der laengste gueltige deutsche KBA-Unterscheidungsbuchstabe (Laenge `min(3, letterLength - 1)` abwaerts bis `1`) mit `1..2` mittleren Buchstaben gesucht:
     - `KBA_PREFIXES_3` (z. B. `BAR`, `OHV`, `LDS`, `MOL`, `HVL`, inkl. Umlaut-Kuerzel wie `DUeW`, `KUeN`, `RUeD`, `SUeW`, `TOeL`, `PLOe`)
     - `KBA_PREFIXES_2` (z. B. `PM`, `TF`, `UM`, `HH`, `HB`, `DD`, inkl. Umlaut-Kuerzel wie `GOe`, `LOe`, `TUe`, `FUe`, `WUe`)
     - `KBA_PREFIXES_1` (`B`, `P`, `M`, `K`, `S`, `H`, `F`, `L`, `N`, `D`, `E`, `A`, `C`, `G`, `W`, `V`, `Z`)
   - **Beispiel Longest-Prefix:** `BARAB123` wird als `BAR-AB 123` erkannt (3-stelliges `BAR` vor 1-stelligem `B`), waehrend `BAB1234` korrekt zu `B-AB 1234` aufgeloest wird.
   - Optionale `E`- und `H`-Suffixe bleiben direkt hinter den Ziffern erhalten (z. B. `BARAB12E` -> `BAR-AB 12E`).
   - **Auslaendische Kennzeichen (Fallback):** Passt kein bekanntes deutsches KBA-Praefix oder das Muster nicht, liefert `toDisplay()` unveraendert die bereinigte Grossschreibung (`$upper`).
4. **Blind-Index-Form (`toNormalized()`):**
   - Liefert die kompakte Grossschreibung ohne Leerzeichen und Bindestriche (z. B. `BARAB123`). `equals()` vergleicht ausschliesslich ueber `toNormalized()`.
   - In Kombination mit `BlindIndexInterface::compute('permit.license_plate', $plate->toNormalized())` wird eine schnelle, datenschutzfreundliche Suche `Kennzeichen <-> Parzelle` ohne Klartext-Index in der Datenbank ermoeglicht.

### `PlotNumber`

Bildet Parzellennummern ohne Legacy-Platzhalter `'0'` ab (`DEFAULT_MAX_PLOT_NUMBER = 9999`, `MAX_LENGTH = 16`):

- **Rein numerisch (`^[0-9]+$`):** Fuehrende Nullen werden entfernt, `0` bzw. reine Null-Folgen werden abgewiesen. `toLegacyPadded4()` liefert die 4-stellige Legacy-Darstellung (z. B. `'42'` -> `'0042'`) fuer den Import/Export-Abgleich in Phase 7.
- **Mit Buchstaben-Suffix (`^[0-9]+[A-Za-z]$`):** Suffix wird kleingeschrieben (z. B. `42A` -> `42a`).
- **Unterparzelle (`^[0-9]+/[0-9]+$`):** Hauptparzelle `1..$maxPlotNumber`, Unterparzelle `1..999` (z. B. `042/03` -> `42/3`).
- `fromInt(int $number, int $maxPlotNumber)` validiert denselben Wertebereich; `maxPlotNumber < 1` wird abgewiesen.

### `MoneyCents`

Ganzzahliger EUR-Cent-Rechenkern ohne Gleitkomma-Rundungsfehler:

- **Konstruktion:** `fromCents(int >= 0)`, `zero()` sowie `fromEuroDecimalString(string)` (akzeptiert optionales Suffix `EUR`, deutsches Tausender-Format wie `1.234,56`, Punkt- oder Komma-Dezimalen mit 1-2 Nachkommastellen sowie reine Ganzzahlen wie `15` -> `1500` Cent). Prueft strikt gegen `PHP_INT_MAX`-Ueberlauf.
- **Arithmetik:**
  - `add()` mit expliziter Ueberlaufpruefung (`$other->cents > PHP_INT_MAX - $this->cents`).
  - `subtract()` lehnt negative Ergebnisse ab.
  - `applyPercentDiscount(int $percent)` fuer `0..100` mit deterministischer kaufmaennischer Rundung (`intdiv(($this->cents * $percent) + 50, 100)`).
- **Ausgabe:** `toEuroFormatted()` / `__toString()` erzeugen das deutsche Format mit Tausenderpunkt und Komma (z. B. `1.234,56 EUR`). Hilfsmethoden: `isZero()`, `isPositive()`, `equals()`.

### `EmailAddress`

- Normalisiert per `trim()` und `mb_strtolower(..., 'UTF-8')`.
- Weist leere Werte, Unicode-Steuerzeichen (`\p{C}`), Laengen ueber `180` Bytes (`MAX_LENGTH`) und ungueltige Formate (`FILTER_VALIDATE_EMAIL`) ab.
- `domain()` liefert den Teil nach dem letzten `@` (z. B. fuer Wegwerf-Mail-Sperrlisten und DNS-MX-Pruefung in Folgephasen).

### `VoucherCode`

- Normalisiert per `trim()` und `strtoupper()`.
- Erzwingt Laenge `3..50` (`MIN_LENGTH`, `MAX_LENGTH`), lehnt Steuerzeichen ab und verlangt ein alphanumerisches Startzeichen gefolgt von `[A-Z0-9_-]*`.

## Attribut `#[EncryptedField]`

`src/SharedKernel/Domain/Attribute/EncryptedField.php` definiert das reine PHP-Property-Attribut `#[\Attribute(\Attribute::TARGET_PROPERTY)]`, mit dem verschluesselte Fachspalten in Entities (seit Phase 3A u. a. `PermitEntity` und `PendingPermitVerificationEntity`, in Folgephasen z. B. `Finance`) deklarativ fuer `DoctrineFieldEncryptionListener` markiert werden. Details zur Verschluesselung, zum Key-Ring und zur Ausnahme `UserEntity::$totpSecretEncrypted` stehen in [03 - Sicherheit, Authentifizierung und Verschluesselung](./03-sicherheit-authentifizierung-und-verschluesselung.md).

## Reiner `Permit/Domain`-Rechenkern (Phase 3A)

Alle Klassen und Enums unter `src/Permit/Domain/` haben **0 Symfony- und 0 Doctrine-Abhaengigkeiten** und nutzen ausschliesslich PHP-Standardtypen sowie `SharedKernel\Domain` (`ClockInterface`, `AppTimezone`, `MoneyCents`, `PermitCode`, `PlotNumber`, `LicensePlate`). Fehler werden einheitlich als `PermitDomainException` (`extends \DomainException`) geworfen.

### Enums in `src/Permit/Domain/`

| Enum                   | Datei                                        | Cases (Backing-Wert)                                                                       | Hilfsmethoden                                            |
| ---------------------- | -------------------------------------------- | ------------------------------------------------------------------------------------------ | -------------------------------------------------------- |
| `PermitLifecycleState` | `src/Permit/Domain/PermitLifecycleState.php` | `ACTIVE` (`active`), `ARCHIVED` (`archived`), `CANCELLED` (`cancelled`)                    | `label()`, `isActive()`, `isArchived()`, `isCancelled()` |
| `PermitPaymentStatus`  | `src/Permit/Domain/PermitPaymentStatus.php`  | `UNPAID` (`unpaid`), `PAID` (`paid`), `FREE` (`free`), `WAIVED` (`waived`)                 | `isSettled()` (`PAID`/`FREE`/`WAIVED`), `label()`        |
| `VehicleType`          | `src/Permit/Domain/VehicleType.php`          | `PKW` (`pkw`), `LKW` (`lkw`), `SHARING` (`sharing`)                                        | `showsCompany()`, `requiresLicensePlate()`, `label()`    |
| `PermitTemplateType`   | `src/Permit/Domain/PermitTemplateType.php`   | `STANDARD` (`standard`), `PERMANENT` (`permanent`)                                         | `label()`                                                |
| `PermitCheckStatus`    | `src/Permit/Domain/PermitCheckStatus.php`    | `VALID`, `REST_TIME`, `FUTURE`, `EXPIRED`, `UNPAID`, `SUSPENDED`, `CANCELLED`, `NOT_FOUND` | `isEntryAllowed()`, `highLevelCategory()`, `label()`     |

### `PermitTemplate` & `PermitTemplateCatalog`

`PermitTemplate` kapselt `key`, `type`, `label`, `fixedDays` (`null` = freier Spezialzeitraum), `pricesByVehicleType` (vollstaendig fuer alle `VehicleType::cases()` als ganzzahlige `MoneyCents`) und `isPublic`.

- **Inklusive Berliner Enddatums-Regel (`computeEndDate()`):** Start- und Enddatum werden in `AppTimezone::default()` (`Europe/Berlin`) auf `00:00:00` normalisiert. Bei fester Laufzeit gilt `validUntil = validFrom + max(0, fixedDays - 1) Tage` (z. B. 7 Tage ab `01.05.` enden inklusiv am `07.05.`). Bei freier Laufzeit (`fixedDays === null`) ist ein explizites Enddatum `>= validFrom` Pflicht.
- **`PermitTemplateCatalog` (10 Standard-Vorlagen):**

| Key           | Typ         | Bezeichnung                          | Feste Tage | PKW (Cent) | LKW (Cent) | Sharing (Cent) | Oeffentlich |
| ------------- | ----------- | ------------------------------------ | ---------- | ---------- | ---------- | -------------- | ----------- |
| `std_7`       | `standard`  | Ausnahmegenehmigung 7 Tage           | `7`        | `300`      | `1000`     | `300`          | Ja          |
| `std_14`      | `standard`  | Ausnahmegenehmigung 14 Tage          | `14`       | `500`      | `1500`     | `500`          | Nein        |
| `std_30`      | `standard`  | Ausnahmegenehmigung 1 Monat          | `30`       | `1000`     | `2500`     | `1000`         | Nein        |
| `perm_3`      | `permanent` | Dauereinfahrgenehmigung (1 Quartal)  | `90`       | `2000`     | `5000`     | `2000`         | Nein        |
| `perm_6`      | `permanent` | Dauereinfahrgenehmigung (2 Quartale) | `180`      | `3500`     | `8000`     | `3500`         | Nein        |
| `perm_9`      | `permanent` | Dauereinfahrgenehmigung (3 Quartale) | `270`      | `6000`     | `15000`    | `6000`         | Nein        |
| `perm_12`     | `permanent` | Dauereinfahrgenehmigung (Gesamtjahr) | `365`      | `6000`     | `15000`    | `6000`         | Nein        |
| `custom_std`  | `standard`  | Spezialzeitraum (Standard)           | `null`     | `0`        | `0`        | `0`            | Nein        |
| `custom_perm` | `permanent` | Spezialzeitraum (Dauereinfahrt)      | `null`     | `0`        | `0`        | `0`            | Nein        |
| `std_klause`  | `standard`  | Ausnahmegenehmigung Klause           | `null`     | `0`        | `0`        | `0`            | Nein        |

Oeffentliche API: `all()`, `publicTemplates()`, `has(string $key)`, `get(string $key)`, `computeEndDate()`.

### `OpeningHoursAndHolidayResolver` (Computus, Saisons & DST)

Modelle in `src/Permit/Domain/`: `TimeSlot` (`HH:MM`, `start < end`, `contains()`, `toDisplay()`), `SeasonSchedule` (`MM-DD`-Grenzen inkl. jahresuebergreifender Bereiche, ISO-Wochentage `1..7`), `OpeningHoursRule` (`seasons`, `useAutoHolidays`, `customHolidays`), `OpeningHoursPeriodBlock` und `HolidayEntry`.

- **Reiner UTC-Oster-Computus ohne `ext-calendar`:** `computeEasterSundayUtc(int $year)` implementiert den gregorianischen Meeus/Jones/Butcher-Algorithmus fuer Jahre `1583..9999` in UTC (funktioniert auf jedem Shared Hosting auch ohne `ext-calendar`).
- **Berliner Feiertage (`holidaysForYear()`):**
  - Fixe Feiertage: `01-01` (Neujahr), `03-08` (Internationaler Frauentag), `05-01` (Tag der Arbeit), `10-03` (Tag der Deutschen Einheit), `12-25` (1. Weihnachtstag), `12-26` (2. Weihnachtstag).
  - Bewegliche Feiertage relativ zu Ostersonntag: `-2` (Karfreitag), `+1` (Ostermontag), `+39` (Christi Himmelfahrt), `+50` (Pfingstmontag).
  - Konfigurierbare `customHolidays` als `MM-DD` (jaehrlich) oder `YYYY-MM-DD` (jahresspezifisch); `OpeningHoursRule::berlinDefault()` setzt standardmaessig `'12-24' => 'Heiligabend'`.
  - Ergebnisse werden pro Jahr im Resolver gecacht (`$holidaysCache`).
- **Standard-Saisonzeiten (`OpeningHoursRule::berlinDefault()`):**
  - **Sommerzeit (`04-01` bis `09-30`):** Mo-Sa `07:00-13:00` und `15:00-20:00` (Mittagsruhe `13:00-15:00`), So geschlossen.
  - **Winterzeit (`10-01` bis `03-31`, jahresuebergreifend):** Mo-Sa `07:00-20:00` (keine Mittagsruhe), So geschlossen.
  - An Feiertagen liefert `slotsForDate()` eine leere Liste (`isRestrictedDay() === true`).
- **DST-sichere Slot-Suche (`nextAvailableSlot()`):** Normalisiert Ausgangszeitpunkte in `AppTimezone::default()` auf lokale Mitternacht (`00:00:00`), iteriert tageweise bis `$maxDaysAhead` (Standard `14`) und konstruiert jeden Slot-Beginn explizit in der lokalen Zeitzone `Europe/Berlin`. Dadurch bleiben Sommer-/Winterzeit-Umstellungen exakt.
- Weitere Methoden: `isHoliday()`, `holidayName()`, `seasonForDate()`, `isEntryAllowedAt()`, `isQuietHoursAt()`, `openingHoursForDateRange()`, `holidaysInRange()`.

### `PermitFinancialCalculator` & `PermitPricingConfig`

Reine Ganzzahl-Arithmetik auf Basis von `MoneyCents` (keine Gleitkomma-Rundungsfehler). Standardwerte in `PermitPricingConfig::defaults()`: `paymentDueDays = 14`, `paymentDueDaysBeforeValidity = 1`, `paymentDueNotifyDays = 2`, `reminderCooldownDays = 7`, `requirePaymentForValidity = true`, `usagePattern = 'EFG-{{code}}-{{nachname}}-{{vorname}}'`.

- **Preise & Rabatte:** `basePrice()`, `applyDiscount()` (deckelt auf `MoneyCents::zero()`), `applyPercentDiscount()`, `initialPaymentStatus()` (`FREE` bei `0` Cent, sonst `UNPAID`).
- **Faelligkeitsdatum (`calculateDueDate()`):** `max(createdAt + 14 Tage, validFrom - 1 Tag)`, jeweils auf `23:59:59` in `Europe/Berlin` gesetzt.
- **Ueberfaelligkeitsstufen (`overdueLevel()`):**
  - `0`: Zahlung abgeschlossen (`isSettled()`) oder `now <= dueDate`.
  - `1`: `dueDate < now <= dueDate + paymentDueNotifyDays` (Standard `+2 Tage`).
  - `2`: darueber hinaus ueberfaellig.
- **Mahn-Cooldown (`canSendReminder()`):** `false` bei bezahlter/kostenfreier/erlassener Genehmigung; sonst `true`, wenn noch keine Mahnung gesendet wurde oder `now >= lastReminderAt + reminderCooldownDays` (Standard `7` Tage).
- **SEPA-Verwendungszweck (`formatWireTransferReference()`):** Extrahiert das letzte Code-Segment nach `-`, transliteriert deutsche Umlaute (`Ae/Oe/Ue/ae/oe/ue/ss`), entfernt unzulaessige Sonderzeichen (erlaubt `[A-Za-z0-9 .:/-]`), kollabiert Leerzeichen/Bindestriche und begrenzt hart auf `SEPA_MAX_REFERENCE_LENGTH = 140` Zeichen.

### `PermitCheckEvaluator` & Sicherheitsgrenze Public vs. Staff

Eingabe ist ein unveraenderliches `PermitCheckSnapshot`-DTO (oder `null` fuer `NOT_FOUND`). Ausgabe ist `PermitCheckResult` (ausschliesslich typisierte DTOs, **0 rohes HTML**).

- **Auswertungs-Rangfolge (`evaluate()`):**
  1. `$permit === null` -> `NOT_FOUND`
  2. `isSuspended === true` -> `SUSPENDED`
  3. `lifecycleState === CANCELLED` -> `CANCELLED`
  4. `requirePaymentForValidity && !$paymentStatus->isSettled()` -> `UNPAID`
  5. `now < validFrom 00:00:00` -> `FUTURE`
  6. `now > validUntil 23:59:59 || lifecycleState === ARCHIVED` -> `EXPIRED`
  7. `isEntryAllowedAt(now)` -> `VALID`
  8. sonst -> `REST_TIME` (inkl. `nextAvailableSlot` und `expiresBeforeNextSlot`).
- **Strikte Public-vs.-Staff-Sicherheitsgrenze:** Nur bei explizitem `$includeStaffDetails = true` (autorisiertes Personal) wird `PermitStaffCheckDetails` befuellt (`suspensionReason`, `internalComment`, `applicantFullName`, `company`, `email`, `paymentStatus`, `lifecycleState`). Im oeffentlichen Aufruf (`false`) bleibt `staffDetails === null`, sodass Sperrgruende und interne Daten niemals nach aussen gelangen.

### `PermitLifecyclePolicy`, `PermitCodeGenerator` & `PermitBlindIndexContext`

- **`PermitLifecyclePolicy`:** Erzwingt zulaessige Zustandsuebergaenge mit `PermitDomainException`: `assertCanSuspend()`, `assertCanUnsuspend()`, `assertCanMarkPaid()`, `assertCanMarkUnpaid()` (Phase 3C: lehnt `UNPAID`, `FREE`, `CANCELLED` und anonymisierte Genehmigungen ab), `assertCanWaivePayment()`, `assertCanCancel()`, `assertCanArchive()`, `assertCanAnonymize()`, `assertCanEdit()`. Anonymisierte Genehmigungen (`isAnonymized === true`) sperren saemtliche weiteren Mutationen.
- **`PermitCodeGenerator`:** Erzeugt zufaellige Codes mit `random_int()` aus dem eindeutigen 32-Zeichen-Alphabet `ABCDEFGHJKLMNPQRSTUVWXYZ23456789` (ohne verwechselbare Zeichen `0`, `O`, `1`, `I`), Standardlaenge `RANDOM_LENGTH = 8`. Optionales alphanumerisches Praefix (`1..10` Zeichen) oder Legacy-Langformat (`useLongCode = true`: `<PREFIX>-<PLOT4>-<PLATE_OR_TYPE>-<RAND8>`, Standard-Praefix `ZM`).
- **`PermitBlindIndexContext`:** Zentrale Kontext-Konstanten fuer `BlindIndexInterface`: `LICENSE_PLATE = 'license_plate'` und `EMAIL = 'email'`.

### Anti-Bot-, Anti-Spam-, Anti-Fakemail- & `LegacyCompat`-Policies (Phase 3B)

Alle fuenf Policies liegen rein frameworkfrei in `src/Permit/Domain/` (`0` Symfony-/Doctrine-Abhaengigkeiten):

| Klasse                    | Datei                                           | Aufgabe & Kerninvarianten                                                                                                                                                                                                                                                                                                                                                                                                                                                             |
| ------------------------- | ----------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `BotProtectionPolicy`     | `src/Permit/Domain/BotProtectionPolicy.php`     | Honeypot-Auswertung (`isHoneypotTriggered()`) sowie Ausgabe und Verifikation signierter HMAC-SHA256-Zeitstempel-Tokens (`<issuedAt>.<nonce16>.<sig64>`, `issueFormToken()`, `verifyFormToken()`). Erzwingt `minSubmitSeconds` (Default `3`) und `DEFAULT_MAX_AGE_SECONDS = 7200` gegen zu schnelles oder abgelaufenes Absenden; liefert `null` oder nicht-PII Reason-Codes (`missing_bot_token`, `malformed_bot_token`, `invalid_bot_token`, `expired_bot_token`, `min_submit_time`). |
| `ProofOfWorkChallenge`    | `src/Permit/Domain/ProofOfWorkChallenge.php`    | Selbst gehostete SHA-256 Proof-of-Work-Challenge (`MIN_DIFFICULTY = 1`, `MAX_DIFFICULTY = 24`, `DEFAULT_TTL_SECONDS = 900`). Signiert `salt\|expiresAt\|difficulty` via HMAC-SHA256 (`kga-pow:`), prueft Signatur zeitkonstant, Ablauf, Mindest-Difficulty und fuehrende Null-Bits (`countLeadingZeroBits()`), erzeugt den Replay-Schluessel (`replayKey()`) und bietet einen deterministischen `solve()`-Helfer fuer Tests.                                                          |
| `ContentSpamFilter`       | `src/Permit/Domain/ContentSpamFilter.php`       | Prueft Freitext-Antragsfelder (`checkField()`, `checkApplicantFields()` fuer `firstName`, `lastName`, `company`) auf Steuerzeichen (`spam_control_chars`), HTML-/BBCode-Markup (`spam_markup`), URL-Schemata (`spam_url`) und nackte Domains (`spam_bare_domain`).                                                                                                                                                                                                                    |
| `EmailDomainPolicy`       | `src/Permit/Domain/EmailDomainPolicy.php`       | Normalisiert Domains (`normalizeDomain()`), erzeugt Subdomain-Kandidaten bis zur 2-Label-Basisdomain (`candidateDomains()`, z. B. `a.sub.mailinator.com` -> `a.sub.mailinator.com`, `sub.mailinator.com`, `mailinator.com`) und wertet Sperrregeln (`isBlocked()`) mit strikter Prioritaet aus: explizites `allow` schlaegt `sync`- und `builtin`-Blocklisten (`BUILTIN_BLOCKED_DOMAINS`, 8 Fallback-Domains).                                                                        |
| `LegacyBoardHmacVerifier` | `src/Permit/Domain/LegacyBoardHmacVerifier.php` | Isolierter, rueckbaubarer `LegacyCompat`-Pruefer fuer historische Vorstands-HMAC-Links (`GET /check?code=...&token=...`). Aktiv nur wenn `enabled === true && secret !== ''` (`isEnabled()`), prueft 64-stelligen Hex-HMAC-SHA256 zeitkonstant via `hash_equals()`.                                                                                                                                                                                                                   |

## Vereinheitlichtes Clean-Room-Datenmodell (`permits`, `pending_permit_verifications` & `disposable_email_domains`)

Phase 3A legt die beiden Kern-Tabellen des Permit-Slices an (`Version20270103000100`, MariaDB 10.4+ & SQLite parity):

### `permits` (`PermitEntity`)

Zentrale Tabelle fuer Einfahrgenehmigungen ohne Legacy-Platzhalter:

- **Identitaet & Status:** `id` (`VARCHAR(36)` PK), `code` (`VARCHAR(50)` UNIQUE), `lifecycle_state` (`active|archived|cancelled`), `payment_status` (`unpaid|paid|free|waived`), `is_suspended` (Boolean, Default `0`), `is_anonymized` (Boolean, Default `0`), `anonymized_at` (`DATETIME NULL`, UTC).
- **Genehmigung & Zeitraum:** `template_key` (`VARCHAR(40)`), `vehicle_type` (`pkw|lkw|sharing`), `purpose` (`VARCHAR(120)`), `valid_from` (`DATE`, Berlin), `valid_until` (`DATE`, Berlin), `price_cents` (`INT`, Default `0`), `voucher_code` (`VARCHAR(50) NULL`), `discount_cents` (`INT`, Default `0`), `agreements_json` (`JSON`/`CLOB NULL`).
- **Verschluesselte PII- & Notizspalten (`#[EncryptedField]`, alle nullable):** `suspension_reason`, `first_name`, `last_name`, `email`, `phone`, `company`, `license_plate`, `internal_comment`. Optionale Kennzeichen (z. B. bei `lkw`/`sharing`) werden als echtes `NULL` gespeichert.
- **Suchspalten & Blind-Indizes:** `plot_number` (`VARCHAR(20) NULL`), `license_plate_blind_index` (`VARCHAR(64) NULL`), `email_blind_index` (`VARCHAR(64) NULL`).
- **Zeitstempel (UTC):** `paid_at`, `last_reminder_at`, `created_at`, `updated_at`.
- **Irreversible DSGVO-Anonymisierung (`applyAnonymization()`):** Setzt `is_anonymized = true` und `anonymized_at` (UTC) und ueberschreibt saemtliche 8 verschluesselten Spalten sowie `plot_number`, `license_plate_blind_index` und `email_blind_index` mit echtem `NULL` (keine magischen Platzhalter wie `'---'` oder Parzelle `'0'`).
- **Admin-Ergaenzungen (Phase 3C, `0` neue DB-Migrationen):**
  - `PermitEntity`: `markUnpaid(\DateTimeImmutable)` (setzt `paymentStatus = unpaid` und `paidAt = null`), `waivePayment()` setzt `paidAt = null` sowie `updateAdminDetails(...)` zur vollstaendigen Aktualisierung von Vorlage, Fahrzeugtyp, Zweck, Berliner Zeitraum, Preis, Klartext-PII, Blind-Indizes, Parzelle und internem Hinweis.
  - `PermitListFilter`: Erweitert um `validityWindow` (`current|future|expired`), `referenceDate`, `emailBlindIndexes`, `matchAnySearch` (OR-Verknuepfung fuer die Session-Suche) und `forceEmpty` (gibt sofort eine leere Seite zurueck, wenn ein Suchbegriff keinem indizierbaren Kriterium entspricht - **0 `SQL LIKE` auf Chiffraten**).
  - `PermitRepository`: Ergaenzt um `findByLicensePlateBlindIndexesOrCode()` (einzelne indizierte OR-Abfrage) und `getDashboardSummary(\DateTimeImmutable $now)` (eine einzelne Multi-Platform-Aggregatabfrage mit `COUNT(CASE WHEN ... THEN 1 END)` fuer `totalActive`, `activeToday`, `unpaidCount`, `suspendedCount`).
  - `PermitLookupService` (`src/Permit/Application/`): Bidirektionale Schnellsuche (`auto`, `plate`, `plot`, `code`) inkl. `FLEXIBLE_VEHICLE_LABEL = 'Wechselndes Fahrzeug'`, Relevanz-Sortierung, `resolveListSearchCriteria()` fuer die Session-Suche und `maskEmail()`. Liefert `PermitLookupResult` / `PermitLookupMatch`.
  - `PermitAdminService` (`src/Permit/Application/`): Kapselt `createManual()`, `update()`, `updatePaymentStatus()`, `suspend()` (Pflicht-Sperrgrund `<= 500` Zeichen), `unsuspend()`, `archive()`, `cancel()` und `anonymize()` inklusive Blind-Index-Neuberechnung bei Aenderungen, Validierung via `PermitAdminInput` / `PermitAdminValidationException` und nicht-PII-Audit-Logging.
- **Repository (`PermitRepository`):** Bietet `findByCode()`, `existsByCode()`, `findByLicensePlateBlindIndexes()`, `findByPlotNumber()`, `findByEmailBlindIndexes()`, `findByLicensePlateBlindIndexesOrCode()`, `getDashboardSummary()`, `existsOverlappingActivePermitForPlate()` (sicher `false` bei leerer Liste) sowie paginierte Filterung via `findPaginated(PermitListFilter): PermitListPage` (geklemmt auf `perPage` `1..100`).

### `pending_permit_verifications` (`PendingPermitVerificationEntity`)

Staging-Tabelle fuer Double-Opt-In-Pruefungen vor Anlage einer endgueltigen `PermitEntity` (z. B. Phase 3B `/verify`):

- **Tokens (niemals im Klartext):** `token_hash` (`VARCHAR(64)` UNIQUE, SHA-256), `short_code_hash` (`VARCHAR(64)`, SHA-256).
- **Status & Kollisionspruefung:** `stage` (`pending` / `verified`), `plot_number` (`VARCHAR(20)`), `valid_from` (`DATE`), `valid_until` (`DATE`), `license_plate_blind_index` (`VARCHAR(64) NULL`), `email_blind_index` (`VARCHAR(64)`).
- **Verschluesselte Nutzlast:** `payload_encrypted` (`#[EncryptedField]`, `LONGTEXT`/`CLOB NOT NULL`).
- **Lebenszyklus (UTC):** `expires_at`, `verified_at` (`NULL` bis Verifikation), `created_at`. `markVerified()` setzt `stage = 'verified'`, `verified_at` und aktualisiert `expires_at`.
- **Repository (`PendingPermitVerificationRepository`):** `findValidByTokenHash()`, `findValidByShortCodeHash()`, `findValidPendingByShortCodeAndEmailBlindIndexes()` (Phase 3B, rotationssicher via `emailBlindIndexes`), `deleteExpiredBefore()` und `countRecentByEmailBlindIndexes()`.

### `disposable_email_domains` (`DisposableEmailDomainEntity`, Phase 3B)

Tabelle fuer die kombinierte Wegwerf-E-Mail-Sperr- und Ausnahmeliste (`Version20270104000100`, MariaDB 10.4+ & SQLite parity):

- **Spalten:** `id` (`VARCHAR(36)` PK), `domain` (`VARCHAR(191)` `UNIQUE INDEX uniq_ded_domain`, kleingeschrieben/getrimmt), `list_type` (`block` | `allow`, `INDEX idx_ded_list_type`), `source` (`sync` | `manual` | `builtin`, `INDEX idx_ded_source`), `updated_at` (`DATETIME`, UTC).
- **Seed-Daten:** 8 `builtin`-Sperreintraege (`mailinator.com`, `10minutemail.com`, `tempmail.com`, `trashmail.com`, `yopmail.com`, `guerrillamail.com`, `sharklasers.com`, `throwawaymail.com`) werden idempotent angelegt (`INSERT IGNORE` / `INSERT OR IGNORE`).
- **Sync-Semantik (`DisposableDomainSyncService`):** Manuelle Eintraege (`source = 'manual'`, z. B. Admin-`allow`-Overrides) und `builtin`-Zeilen werden bei einem Feed-Sync niemals ueberschrieben oder geloescht; nur veraltete `sync`-Eintraege werden bereinigt.
- **Repository (`DisposableEmailDomainRepository`):** `findByDomains()` (eine einzelne indizierte `IN`-Abfrage fuer exakte + uebergeordnete Kandidaten-Domains ohne N+1), `findAllIndexedByDomain()` und `save()`.

## Reiner `Voucher/Domain`-Rechenkern & Datenmodell (Phase 4A)

Alle Klassen und Enums unter `src/Voucher/Domain/` haben **0 Symfony- und 0 Doctrine-Abhaengigkeiten** (ebenfalls in `infection.json5` erfasst) und nutzen ausschliesslich PHP-Standardtypen, `SharedKernel\Domain` (`MoneyCents`, `VoucherCode`, `AppTimezone`) sowie den Vertragstyp `App\Contracts\Voucher\VoucherQuoteResult`.

### Klassen & Enums in `src/Voucher/Domain/`

| Typ                         | Datei                                              | Aufgabe & Kerninvarianten                                                                                                                                                                                                                                                                                                                                                                                                         |
| --------------------------- | -------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `VoucherDiscountType`       | `src/Voucher/Domain/VoucherDiscountType.php`       | Backed-Enum: `FREE` (`free` -> `Kostenlos (100 %)`), `PERCENT` (`percent` -> `Prozentrabatt` / `%d %% Rabatt`), `FIXED_CENTS` (`fixed_cents` -> `Festbetrag` / `Festbetrag (-%s)`). **Korrektur der Legacy-Benennung:** Die historische Bezeichnung `"Festpreis"` wird explizit zu `"Festbetrag (-X,XX EUR)"` korrigiert.                                                                                                         |
| `VoucherStatus`             | `src/Voucher/Domain/VoucherStatus.php`             | Backed-Enum fuer berechnete Zustandsbadges: `ACTIVE` (`active`, `Aktiv`), `INACTIVE` (`inactive`, `Deaktiviert`), `SCHEDULED` (`scheduled`, `Geplant`), `EXPIRED` (`expired`, `Abgelaufen`), `EXHAUSTED` (`exhausted`, `Aufgebraucht`).                                                                                                                                                                                           |
| `VoucherDomainException`    | `src/Voucher/Domain/VoucherDomainException.php`    | Fachliche Domain-Exception (`extends \DomainException`).                                                                                                                                                                                                                                                                                                                                                                          |
| `VoucherRuleSnapshot`       | `src/Voucher/Domain/VoucherRuleSnapshot.php`       | Unveraenderliches `readonly`-DTO fuer die rahmenfreie Bewertung (`voucherId`, `code`, `discountType`, `discountValue`, `maxUses`, `usedCount`, `validFrom`, `validUntil`, `allowedTemplateKey`, `isActive`).                                                                                                                                                                                                                      |
| `VoucherDiscountCalculator` | `src/Voucher/Domain/VoucherDiscountCalculator.php` | Wertet Einloesbarkeit (`evaluate()` -> `VoucherQuoteResult`), Rabattbetrag (`calculateDiscountAmount()` mit Deckelung `min($fixedCents, $basePrice->cents())` bzw. `MoneyCents::applyPercentDiscount()`), abgeleiteten Status (`resolveStatus()`) sowie Konfigurationsinvarianten (`validateConfiguration()`, z. B. `maxUses >= usedCount`, `validUntil >= validFrom`, `free => 0`, `percent => 1..100`, `fixed_cents >= 1`) aus. |
| `VoucherCodeGenerator`      | `src/Voucher/Domain/VoucherCodeGenerator.php`      | Erzeugt eindeutige Codes (`<PREFIX>-<XXXX>-<XXXX>`) mittels `random_int()` aus dem 32-Zeichen-Alphabet `ABCDEFGHJKLMNPQRSTUVWXYZ23456789` (ohne `0`, `O`, `1`, `I`). `MAX_BATCH_SIZE = 50`, `MAX_PREFIX_LENGTH = 20`, Standard-Praefix `V`; `generateBatch()` vermeidet Kollisionen gegen `existingCodes`.                                                                                                                        |

### Tabellen `vouchers` und `voucher_redemptions` (`Version20270105000100`)

- **`vouchers` (`VoucherEntity`):**
  - **Identitaet & Regelwerk:** `id` (`VARCHAR(36)` PK), `code` (`VARCHAR(50)` `UNIQUE INDEX uniq_vouchers_code`), `discount_type` (`VARCHAR(20)`), `discount_value` (`INT`/`INTEGER`, Default `0`), `max_uses` (`INT`/`INTEGER NULL` = unbegrenzt), `used_count` (`INT`/`INTEGER`, Default `0`).
  - **Zeitfenster & Einschraenkungen:** `valid_from` (`DATE NULL`, Berlin), `valid_until` (`DATE NULL`, Berlin), `allowed_template_key` (`VARCHAR(40) NULL`), `is_active` (`TINYINT(1)`/`BOOLEAN`, Default `1`, `INDEX idx_vouchers_is_active`).
  - **Metadaten:** `note` (`LONGTEXT`/`CLOB NULL`), `created_by_user_id` (`VARCHAR(36) NULL`), `created_at` (`DATETIME`, UTC, `INDEX idx_vouchers_created_at`), `updated_at` (`DATETIME`, UTC).
  - **Immutabilitaet:** `VoucherEntity::updateSettings()` erlaubt ausschliesslich Aenderungen an `isActive`, `maxUses`, `validFrom`, `validUntil`, `allowedTemplateKey` und `note` - `code` sowie `discountType`/`discountValue` bleiben fuer eine lueckenlose Abrechnung unveraenderlich.
- **`voucher_redemptions` (`VoucherRedemptionEntity`):**
  - **Spalten:** `id` (`VARCHAR(36)` PK), `voucher_id` (`VARCHAR(36)` FK -> `vouchers(id)` mit `ON DELETE CASCADE`, `INDEX idx_vr_voucher_id`), `permit_id` (`VARCHAR(36)` `UNIQUE INDEX uniq_vr_permit_id`), `discount_cents` (`INT`/`INTEGER`, Default `0`), `redeemed_at` (`DATETIME`, UTC, `INDEX idx_vr_redeemed_at`).
  - **Datenschutz:** `voucher_redemptions` enthaelt **keinerlei Klartext-PII** der Antragsteller (nur technische UUIDs, Rabattbetrag in Cent und UTC-Zeitstempel).
  - **Anti-Doppel-Einloesung:** `uniq_vr_permit_id` garantiert auf Datenbankebene, dass pro Genehmigung hoechstens ein Gutschein verbucht werden kann.

## Self-Service-Verlauf `/history` & `history_access_tokens` (Phase 4B)

Das Self-Service-Magic-Link-Portal ist vollstaendig im bestehenden Bounded Context `src/Permit/` untergebracht (**0 zusaetzliche Cross-Slice-Kopplungen** in `deptrac.yaml`):

- **Tabelle `history_access_tokens` (`HistoryAccessTokenEntity`, Migration `Version20270105000200`):**
  - `id` (`VARCHAR(36)` `PRIMARY KEY`)
  - `token_hash` (`VARCHAR(64)` `NOT NULL`, `UNIQUE INDEX uniq_hat_token_hash`, SHA-256-Hex des rohen 64-Hex-Einmal-Tokens - Klartext-Tokens werden niemals persistiert)
  - `email_blind_index` (`VARCHAR(64)` `NOT NULL`, `INDEX idx_hat_email_bi`, gebunden an den aktiven bzw. gefundenen HMAC-Blind-Index der E-Mail-Adresse)
  - `expires_at` (`DATETIME NOT NULL`, UTC, `INDEX idx_hat_expires_at`, Standard TTL `30` Minuten)
  - `consumed_at` (`DATETIME DEFAULT NULL`, UTC, gesetzt beim atomaren Einmal-Verbrauch)
  - `created_at` (`DATETIME NOT NULL`, UTC)
- **`HistoryAccessTokenRepository` (`src/Permit/Infrastructure/Persistence/Repository/HistoryAccessTokenRepository.php`):**
  - `save(HistoryAccessTokenEntity $token)`: persistiert und flusht einen neuen Einmal-Token.
  - `consumeAtomically(string $tokenHash, \DateTimeImmutable $now): ?string`: fuehrt ein bedingtes DBAL-`UPDATE` (`WHERE token_hash = :tokenHash AND consumed_at IS NULL AND expires_at > :nowUtc`) aus und liest `email_blind_index` nur bei `(int) $affectedRows === 1`.
  - `deleteExpired(\DateTimeImmutable $now): int`: entfernt abgelaufene Tokens (`WHERE expires_at <= :nowUtc`).
- **`PermitRepository`-Erweiterungen (Phase 4B):**
  - `findNonAnonymizedByEmailBlindIndexes(array $blindIndexes): array`: laedt alle nicht anonymisierten Genehmigungen in einer einzelnen indizierten Query (`ORDER BY createdAt DESC, id DESC`, 0 N+1 auf `/history/overview`).
  - `findDistinctEmailBlindIndexesForNonAnonymized(array $blindIndexes): array`: prueft rein ueber `SELECT DISTINCT p.emailBlindIndex` ohne PII-Entschluesselung, ob nicht anonymisierte Genehmigungen existieren.
- **`PermitHistoryService` (`src/Permit/Application/PermitHistoryService.php`):**
  - Konstanten: `TOKEN_TTL_MINUTES = 30`, `SESSION_BLIND_INDEXES_KEY = '_kga_history_email_blind_indexes'`, `SESSION_EXPIRES_AT_KEY = '_kga_history_expires_at'`.
  - `requestMagicLink()`: prueft rotationssicher via `computeAllForLookup()`, bereinigt abgelaufene Tokens (`deleteExpired()`), erzeugt 32 Zufallsbytes (`bin2hex(random_bytes(32))`), speichert nur den SHA-256-Hash, rendert HTML (`templates/emails/history_magic_link.html.twig`) + Klartext-Alternative, versendet per `MailerInterface` und protokolliert `history.link_sent`.
  - `consumeTokenAtomically()`: validiert das 64-Hex-Format, verbraucht atomar ueber `HistoryAccessTokenRepository::consumeAtomically()` und protokolliert abgelehnte Versuche als `history.access_denied`.
  - `grantSession()`, `resolveActiveSessionBlindIndexes()`, `resolveSessionExpiresAt()`, `clearSession()`, `logout()`: verwalten den kurzlebigen Session-Grant ueber `ClockInterface` und `app.history_session_ttl_seconds` (`APP_HISTORY_SESSION_TTL_SECONDS`, Mindestwert `60` s, Default `1800` s) inkl. `$session->migrate(true)`.
  - `assertAuthorizedPermitOwnership()` & `auditPdfDownloaded()`: fail-closed Eigentuemerpruefung (`hash_equals()`, lehnt leere Session, anonymisierte Genehmigungen und `NULL`/leeren `email_blind_index` ab) sowie Audit-Event `history.pdf_downloaded`.

## Reiner `Reporting/Domain`-Rechenkern & Zeitzonen-Strategie (Phase 5A)

Alle Klassen unter `src/Reporting/Domain/` sind `final readonly class` ohne Symfony- oder Doctrine-Abhaengigkeiten (erfasst in `deptrac.yaml` unter `ReportingDomain` und in `infection.json5`).

### Klassen in `src/Reporting/Domain/`

| Klasse / DTO                 | Datei                                                 | Aufgabe & Kerninvarianten                                                                                                                                                                                                                                                                                                                                                        |
| ---------------------------- | ----------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `RevenueAnalyticsCalculator` | `src/Reporting/Domain/RevenueAnalyticsCalculator.php` | Aggregiert bezahlte, nicht stornierte `FinanceRevenueRowDto`-Eintraege strikt in ganzzahligen `MoneyCents`. Wandelt jedes `paidAt` explizit nach `AppTimezone::default()` (`Europe/Berlin`) um (exakte Jahreswechsel-Zuordnung: `2026-12-31 22:30 UTC` -> `2026-12`, `2026-12-31 23:15 UTC` -> `2027-01`), schaltjahr- und monatslueckenfrei (`12` Monate Zero-Fill `Jan..Dez`). |
| `RevenueAnalyticsReport`     | `src/Reporting/Domain/RevenueAnalyticsReport.php`     | Ergebnis-DTO mit `selectedYear`, `availableYears`, `monthlyBuckets` (exakte Paritaet `sum(months) === selectedYearSummary.revenue`), `selectedYearSummary`, `yearlySummaries`, `byTemplate` und `byVehicleType` (sortiert absteigend nach Umsatz, Tie-Break per Key).                                                                                                            |
| `MonthlyRevenueBucket`       | `src/Reporting/Domain/MonthlyRevenueBucket.php`       | Monatswert (`year`, `month`, `monthKey` `YYYY-MM`, `shortLabel`, `fullLabel`, `revenue`, `discount`, `paidCount`).                                                                                                                                                                                                                                                               |
| `YearlyRevenueSummary`       | `src/Reporting/Domain/YearlyRevenueSummary.php`       | Jahreswert (`year`, `revenue`, `discount`, `paidCount`, `averageRevenue` via `intdiv()`).                                                                                                                                                                                                                                                                                        |
| `BreakdownRevenueItem`       | `src/Reporting/Domain/BreakdownRevenueItem.php`       | Aufschluesselung nach Vorlage oder Fahrzeugtyp (`key`, `label`, `revenue`, `discount`, `paidCount`).                                                                                                                                                                                                                                                                             |
| `RevenueChartViewBuilder`    | `src/Reporting/Domain/RevenueChartViewBuilder.php`    | Berechnet reine Integer-SVG-Koordinaten (`viewBox 720x260`, Plot `76..700`, Baseline `216`, `4` Rasterlinien mit dynamischer "Nice Scale", Mindest-Balkenhoehe `4px`, Null-Balken `2px`, ohne Division durch Null bei reinen `0,00 EUR`-Jahren) fuer `buildMonthlyChart()` und `buildYearlyChart()`.                                                                             |
| `SvgBarChartView`            | `src/Reporting/Domain/SvgBarChartView.php`            | Unveraenderliches View-DTO (`title`, `description`, `viewBoxWidth/Height`, `plotLeft/Right`, `baselineY`, `maxScaleCents`, `gridLines` als `SvgGridLine`, `bars` als `SvgBarItem`, `hasPositiveValues`).                                                                                                                                                                         |
| `CsvFormulaSanitizer`        | `src/Reporting/Domain/CsvFormulaSanitizer.php`        | Neutralisiert Tabellenkalkulations-Formelinjektionen (`sanitize()`, `sanitizeRow()`) durch Praefix `'` vor gefaehrlichen Startzeichen (`=`, `+`, `-`, `@`, `\t`, `\r`, `\n`) - geprueft sowohl am ersten Zeichen als auch nach `ltrim(" \t\r\n\v\0")`.                                                                                                                           |
| `EmailMasker`                | `src/Reporting/Domain/EmailMasker.php`                | Maskiert E-Mail-Adressen deterministisch zu `<erstes Zeichen>***@<domain>` (UTF-8-sicher via `mb_substr()`; `null`/leer -> `-`; ohne `@` oder `@` an Position `0` -> `***`).                                                                                                                                                                                                     |

**Wichtige Fachinvarianten:**

- **Anonymisierte Genehmigungen bleiben erhalten:** `RevenueAnalyticsCalculator` filtert ausschliesslich auf `paymentStatus === 'paid' && paidAt !== null && lifecycleState !== 'cancelled'`. DSGVO-anonymisierte Genehmigungen bleiben in den Umsatz- und Zaehlersummen vollstaendig enthalten.
- **Exakte Summenparitaet & Schaltjahr-Sicherheit:** Alle Berechnungen laufen ueber Integer-`MoneyCents` (`sum(monthlyBuckets) === selectedYearSummary.revenue`).
- **Indizierung:** `PermitEntity` fuehrt seit Phase 5A zusaetzlich den Komposit-Index `idx_permits_payment_paid_at (payment_status, paid_at)` (Migration `Version20270106000100`).

### UTC-Hydration-Normalisierung & Gepuffertes Query-Fenster (`PermitFinanceAdapter` & `PermitRepository`)

Doctrine `DATETIME_IMMUTABLE` speichert Zeitstempel ohne Zeitzonen-Offset und hydriert sie in der PHP-Default-Zeitzone statt garantiert in UTC. Deshalb gilt eine zweistufige Absicherung:

1. **Verbot von SQL-`YEAR()`/`MONTH()`-Funktionen:** `PermitRepository::findFinanceRevenueScalarRows(?int $selectedYear)` und `PermitRepository::findForFinanceCsvExport(int $year, string $scope)` nutzen ein bewusst um mindestens **`+/-1 Tag` gepuffertes UTC-Fenster** (`%04d-12-30 00:00:00` bis `%04d-01-02 23:59:59`). Die exakte `Europe/Berlin`-Monats- und Jahreszuordnung findet ausschliesslich in PHP statt (`RevenueAnalyticsCalculator` bzw. `PermitFinanceAdapter`). Dadurch verhalten sich MariaDB und SQLite an Silvester/Neujahr identisch.
2. **Explizite UTC-Normalisierung bei Doctrine-Hydration:** In `PermitFinanceAdapter` normalisiert `asUtc(\DateTimeImmutable $dateTime)` (analog zu `AuditLogEntity::getOccurredAtUtc()`) jedes Doctrine-hydrierte `DATETIME_IMMUTABLE`-Objekt ueber `new \DateTimeImmutable($dateTime->format('Y-m-d H:i:s'), new \DateTimeZone('UTC'))`. Skalarabfragen (`findFinanceRevenueScalarRows`, `findOpenReceivablesScalarRows`, `findFinanceCandidateMetadata`) nutzen `parseUtcDatetime($raw, $utcTz)` bzw. `parseBerlinDate($raw, $berlinTz)`.
3. **Zero-Decryption-Vorabfragen:** `findFinanceRevenueScalarRows()` und `findOpenReceivablesScalarRows()` sowie `findFinanceCandidateMetadata()` projizieren ausschliesslich nicht-personenbezogene Spalten per DBAL; `findByIdsPreservingOrder()` laedt anschliessend nur die aktuell angezeigte Seite (`<= 25` Entities) in einer einzelnen Query.

## Reiner `System/Domain` E-Mail-Vorlagen-Rechenkern & `email_templates` (Phase 5B)

Alle Klassen unter `src/System/Domain/` fuer die E-Mail-Vorlagen-Engine haben **0 Symfony- und 0 Doctrine-Abhaengigkeiten** (`SystemDomain` in `deptrac.yaml`, erfasst in `infection.json5`).

### Klassen in `src/System/Domain/`

| Klasse                         | Datei                                                | Aufgabe & Kerninvarianten                                                                                                                                                                                                                                                                                                                    |
| ------------------------------ | ---------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `EmailTemplateCatalog`         | `src/System/Domain/EmailTemplateCatalog.php`         | Zentrale Definition der 4 System-Vorlagen (`permit_verification`, `history_magic_link`, `payment_confirmed`, `payment_reminder`) inkl. deutscher Bezeichnung, Beschreibung, Standard-Betreff, Standard-Text und erlaubten Platzhaltern. API: `all()`, `has(string $key)`, `get(string $key)`.                                                |
| `EmailTemplateDefinition`      | `src/System/Domain/EmailTemplateDefinition.php`      | Unveraenderliches `readonly`-DTO (`key`, `label`, `description`, `defaultSubject`, `defaultBody`, `placeholders`) mit `allowedPlaceholderNames()` und `sampleValues()`.                                                                                                                                                                      |
| `EmailTemplatePlaceholder`     | `src/System/Domain/EmailTemplatePlaceholder.php`     | Unveraenderliches `readonly`-DTO (`name`, `description`, `sampleValue`).                                                                                                                                                                                                                                                                     |
| `EmailTemplateRenderer`        | `src/System/Domain/EmailTemplateRenderer.php`        | Pure PHP Validierung (`validate()`) und Single-Pass-Substitution via `strtr()` (`render()`). Limits: `MAX_SUBJECT_LENGTH = 200`, `MAX_BODY_LENGTH = 10000` (UTF-8). Blockiert `\r`/`\n`/`\0` im Betreff, Nullbytes im Text, Twig-Steuerzeichen (`{%`, `%}`, `{#`, `#}`), verschachtelte/unvollstaendige Klammern und unbekannte Platzhalter. |
| `RenderedEmailContent`         | `src/System/Domain/RenderedEmailContent.php`         | Unveraenderliches `readonly`-DTO (`subject`, `textBody`, `paragraphs`).                                                                                                                                                                                                                                                                      |
| `EmailTemplateDomainException` | `src/System/Domain/EmailTemplateDomainException.php` | Fachliche Domain-Exception (`extends \DomainException`).                                                                                                                                                                                                                                                                                     |

### Tabelle `email_templates` (`EmailTemplateEntity`, `Version20270106000200`)

Speichert ausschliesslich **benutzerdefinierte Overrides**. Ist fuer einen `template_key` keine Zeile vorhanden, greift automatisch der Standardtext aus `EmailTemplateCatalog` (Clean-Fallback, Reset = `DELETE`).

- **Spalten:**
  - `template_key` (`VARCHAR(64) NOT NULL`, `PRIMARY KEY`)
  - `subject_template` (`VARCHAR(255) NOT NULL`)
  - `body_template` (MariaDB `LONGTEXT NOT NULL` / SQLite `CLOB NOT NULL`, keine SQL-`DEFAULT`-Klausel)
  - `updated_by_user_id` (`VARCHAR(36) DEFAULT NULL`)
  - `updated_at` (`DATETIME NOT NULL`, UTC; in `EmailTemplateEntity` explizit nach `UTC` normalisiert)
- **Repository (`EmailTemplateRepository`):**
  - `findByKey(string $templateKey): ?EmailTemplateEntity`
  - `findAllIndexedByKey(): array` (einzelne Query `ORDER BY t.templateKey ASC` fuer `0` N+1 auf `/system/email-templates`)
  - `save(EmailTemplateEntity $entity): void`
  - `deleteByKey(string $templateKey): bool` (gibt `true` zurueck, wenn ein Override existierte und entfernt wurde)

## Weiterfuehrende Dokumente

- [01 - Architektur und Vertical Slices](./01-architektur-und-slices.md)
- [03 - Sicherheit, Authentifizierung und Verschluesselung](./03-sicherheit-authentifizierung-und-verschluesselung.md)
- [05 - Entwicklung, Tests, Migrationen und Deployment](./05-entwicklung-tests-migrationen-und-deployment.md)
