# 02 - Domain-Rechenkern und Datenmodell (SharedKernel)

Dieses Dokument beschreibt den in **Phase 2A** eingefuehrten Clean-Room-Domain-Rechenkern unter `src/SharedKernel/Domain/` sowie die verbindlichen Datenmodell-Konventionen fuer die Fach-Slices (`Permit`, `Voucher`, `Finance`, `Reporting`).

Alle Klassen in `src/SharedKernel/Domain/` sind reine PHP-Value-Objects bzw. Attribute mit **0 Symfony- und 0 Doctrine-Abhaengigkeiten** (erzwungen durch `deptrac.yaml` und `final readonly class`). Phase 2A benoetigt **0 Datenbank-Migrationen**.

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

`src/SharedKernel/Domain/Attribute/EncryptedField.php` definiert das reine PHP-Property-Attribut `#[\Attribute(\Attribute::TARGET_PROPERTY)]`, mit dem verschluesselte Fachspalten in kommenden Entities (z. B. `Permit`, `Finance`) deklarativ fuer `DoctrineFieldEncryptionListener` markiert werden. Details zur Verschluesselung, zum Key-Ring und zur Ausnahme `UserEntity::$totpSecretEncrypted` stehen in [03 - Sicherheit, Authentifizierung und Verschluesselung](./03-sicherheit-authentifizierung-und-verschluesselung.md).

## Weiterfuehrende Dokumente

- [01 - Architektur und Vertical Slices](./01-architektur-und-slices.md)
- [03 - Sicherheit, Authentifizierung und Verschluesselung](./03-sicherheit-authentifizierung-und-verschluesselung.md)
- [05 - Entwicklung, Tests, Migrationen und Deployment](./05-entwicklung-tests-migrationen-und-deployment.md)
