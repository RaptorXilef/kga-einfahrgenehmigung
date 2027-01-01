<?php

declare(strict_types=1);

namespace App\SharedKernel\Domain;

final readonly class LicensePlate implements \Stringable
{
    public const int MIN_ALNUM_LENGTH = 2;
    public const int MAX_ALNUM_LENGTH = 15;

    private const string SPAM_WORDS = ' TEST KEIN KEINS AUTO PKW LKW UNBEKANNT XXX DEMO FAKE NULL NONE ';

    private const string KBA_PREFIXES_3 = ' BAR OHV LDS MOL HVL LOS OPR OSL SPN FDS BGL GAP DON DEG CHA REG SAD TIR WUN HAS MSP NES MIL DGF PAN FDB FFB STA EBE MOD OAL BOR BOT COE HAM HER HSK KLE LIP VIE WES BIR BIT COC DAU EMS GER KIB KUS MAY MYK SIM HOM IGB MZG SLS WND HDH MOS SHA SIG TUT MTK MKK LDK HEF PIR MEI ERZ TDO SAW SDL ABI BLK MSH SLK WBS EIC KYF NDH SHK SHL SOK SON WAK MSE LRO LUP NWM AUR CLP CUX DEL EMD FRI HOL LER NOM OHZ OLD ROW SFA STD VEC VER WST WTM BER BRB FRW SEE SRB NAU BSK SFB FOR GUB SPB SDT ANG BEL HEI NMS HAL D'."\u{00DC}".'W K'."\u{00DC}".'N R'."\u{00DC}".'D S'."\u{00DC}".'W T'."\u{00D6}".'L PL'."\u{00D6}".' ';

    private const string KBA_PREFIXES_2 = ' PM TF UM FF EE CB PR HH HB DD DO DU BN BI BO BS KI HL FL OL OS MS MG AC KR NE GL SU EU WI MZ DA OF KS GI MR FD SB KA MA HD FR UL HN PF RT KN VS RO IN KE LA PA SR AM BT CO ER HO SW EF WE GE SN MD PL GR BZ ME RE UN SI SO ST GT PB HX HF MI G'."\u{00D6}".' L'."\u{00D6}".' T'."\u{00DC}".' F'."\u{00DC}".' W'."\u{00DC}".' ';

    private const string KBA_PREFIXES_1 = ' B P M K S H F L N D E A C G W V Z ';

    private function __construct(
        private string $display,
        private string $normalized,
    ) {
    }

    public static function fromString(string $raw): self
    {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            throw new \InvalidArgumentException('License plate must not be empty.');
        }

        if (preg_match('/\p{C}/u', $trimmed) === 1) {
            throw new \InvalidArgumentException('License plate must not contain control characters.');
        }

        if (preg_match('/^[\p{L}0-9 -]+$/u', $trimmed) !== 1) {
            throw new \InvalidArgumentException('License plate contains invalid characters.');
        }

        $upper = mb_strtoupper($trimmed, 'UTF-8');
        $normalized = (string) preg_replace('/[ -]+/', '', $upper);

        $alnumLength = mb_strlen($normalized, 'UTF-8');
        if ($alnumLength < self::MIN_ALNUM_LENGTH || $alnumLength > self::MAX_ALNUM_LENGTH) {
            throw new \InvalidArgumentException(sprintf('License plate must contain between %d and %d alphanumeric characters.', self::MIN_ALNUM_LENGTH, self::MAX_ALNUM_LENGTH));
        }

        if (preg_match('/\p{L}/u', $normalized) !== 1 || preg_match('/[0-9]/', $normalized) !== 1) {
            throw new \InvalidArgumentException('License plate must contain at least one letter and one digit.');
        }

        $lettersOnly = (string) preg_replace('/[^\p{L}]/u', '', $normalized);
        if (str_contains(self::SPAM_WORDS, ' '.$lettersOnly.' ') || preg_match('/^X{3,}$/', $lettersOnly) === 1) {
            throw new \InvalidArgumentException('License plate contains a disallowed placeholder or dummy value.');
        }

        $display = (str_contains($upper, '-') || str_contains($upper, ' '))
            ? self::normalizeExplicitSeparators($upper)
            : self::formatSeparatorless($upper);

        return new self($display, $normalized);
    }

    public function toDisplay(): string
    {
        return $this->display;
    }

    public function toNormalized(): string
    {
        return $this->normalized;
    }

    public function equals(self $other): bool
    {
        return $this->normalized === $other->normalized;
    }

    public function __toString(): string
    {
        return $this->display;
    }

    private static function normalizeExplicitSeparators(string $upper): string
    {
        $clean = (string) preg_replace('/ +/', ' ', $upper);
        $clean = (string) preg_replace('/-+/', '-', $clean);
        $clean = (string) preg_replace('/ ?- ?/', '-', $clean);

        return trim($clean, ' -');
    }

    private static function formatSeparatorless(string $upper): string
    {
        if (preg_match('/^(\p{L}{2,5})([0-9]{1,4})([EH])?$/u', $upper, $matches) !== 1) {
            return $upper;
        }

        $letters = $matches[1];
        $digits = $matches[2];
        $suffix = $matches[3] ?? '';
        $letterLength = mb_strlen($letters, 'UTF-8');

        for ($districtLength = min(3, $letterLength - 1); $districtLength >= 1; --$districtLength) {
            $middleLength = $letterLength - $districtLength;
            if ($middleLength < 1 || $middleLength > 2) {
                continue;
            }

            $district = mb_substr($letters, 0, $districtLength, 'UTF-8');
            if (!self::isKnownKbaDistrict($district, $districtLength)) {
                continue;
            }

            $middle = mb_substr($letters, $districtLength, null, 'UTF-8');

            return sprintf('%s-%s %s%s', $district, $middle, $digits, $suffix);
        }

        return $upper;
    }

    private static function isKnownKbaDistrict(string $district, int $length): bool
    {
        $needle = ' '.$district.' ';

        return match ($length) {
            3 => str_contains(self::KBA_PREFIXES_3, $needle),
            2 => str_contains(self::KBA_PREFIXES_2, $needle),
            1 => str_contains(self::KBA_PREFIXES_1, $needle),
            default => false,
        };
    }
}
