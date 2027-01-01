<?php

declare(strict_types=1);

namespace App\Permit\Application;

use App\Contracts\Crypto\BlindIndexInterface;
use App\Permit\Domain\PermitBlindIndexContext;
use App\Permit\Domain\PermitCheckEvaluator;
use App\Permit\Domain\PermitCheckStatus;
use App\Permit\Domain\PermitTemplateCatalog;
use App\Permit\Infrastructure\Persistence\Entity\PermitEntity;
use App\Permit\Infrastructure\Persistence\Repository\PermitRepository;
use App\SharedKernel\Domain\ClockInterface;
use App\SharedKernel\Domain\EmailAddress;
use App\SharedKernel\Domain\LicensePlate;
use App\SharedKernel\Domain\PermitCode;
use App\SharedKernel\Domain\PlotNumber;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final readonly class PermitLookupService
{
    public const string FLEXIBLE_VEHICLE_LABEL = 'Wechselndes Fahrzeug';

    public function __construct(
        private PermitRepository $permitRepository,
        private BlindIndexInterface $blindIndex,
        private PermitCheckEvaluator $checkEvaluator,
        private PermitTemplateCatalog $templateCatalog,
        private ClockInterface $clock,
        #[Autowire(param: 'app.max_plot_number')]
        private int $maxPlotNumber = 1270,
    ) {
    }

    public function lookup(string $rawQuery, string $mode = 'auto'): PermitLookupResult
    {
        $trimmed = trim($rawQuery);
        $normalizedMode = in_array($mode, ['auto', 'plate', 'plot', 'code'], true) ? $mode : 'auto';

        if ($trimmed === '') {
            return new PermitLookupResult(
                rawQuery: '',
                mode: $normalizedMode,
                resolvedDirection: null,
                normalizedLabel: null,
                validationError: 'Bitte geben Sie ein Kennzeichen, eine Parzellennummer oder einen Genehmigungscode ein.',
                linkedPlots: [],
                linkedPlates: [],
                matches: [],
            );
        }

        if ($normalizedMode === 'plot') {
            return $this->lookupByPlot($trimmed, $normalizedMode);
        }

        if ($normalizedMode === 'plate') {
            return $this->lookupByPlate($trimmed, $normalizedMode);
        }

        if ($normalizedMode === 'code') {
            return $this->lookupByCode($trimmed, $normalizedMode);
        }

        // Auto detection: numeric / subplot strings (e.g. "20", "0020", "42a", "12/2") -> plot lookup
        if (preg_match('/^\d{1,5}(?:[A-Za-z]|\/\d{1,3})?$/', $trimmed) === 1) {
            return $this->lookupByPlot($trimmed, $normalizedMode);
        }

        $parsedPlate = null;
        try {
            $parsedPlate = LicensePlate::fromString($trimmed);
        } catch (\InvalidArgumentException) {
            $parsedPlate = null;
        }

        $parsedCode = null;
        try {
            $parsedCode = PermitCode::fromString($trimmed);
        } catch (\InvalidArgumentException) {
            $parsedCode = null;
        }

        if ($parsedPlate === null && $parsedCode === null) {
            return new PermitLookupResult(
                rawQuery: $trimmed,
                mode: $normalizedMode,
                resolvedDirection: null,
                normalizedLabel: null,
                validationError: 'Die Eingabe konnte weder als gueltiges Kennzeichen noch als Parzellennummer oder Genehmigungscode erkannt werden.',
                linkedPlots: [],
                linkedPlates: [],
                matches: [],
            );
        }

        $plateIndexes = $parsedPlate !== null
            ? $this->blindIndex->computeAllForLookup(PermitBlindIndexContext::LICENSE_PLATE, $parsedPlate->toNormalized())
            : [];

        $permits = $this->permitRepository->findByLicensePlateBlindIndexesOrCode($plateIndexes, $parsedCode);

        $codeMatched = false;
        if ($parsedCode !== null) {
            foreach ($permits as $permit) {
                if ($permit->getCode() === $parsedCode->value()) {
                    $codeMatched = true;
                    break;
                }
            }
        }

        $resolvedDirection = $codeMatched || $parsedPlate === null ? 'code' : 'plate';
        $normalizedLabel = $resolvedDirection === 'code'
            ? ($parsedCode?->value() ?? strtoupper($trimmed))
            : $parsedPlate->toDisplay();

        return $this->buildResult(
            rawQuery: $trimmed,
            mode: $normalizedMode,
            resolvedDirection: $resolvedDirection,
            normalizedLabel: $normalizedLabel,
            permits: $permits,
        );
    }

    /**
     * Parses a session-stored PII search query into indexed repository criteria (zero SQL LIKE on ciphertext).
     *
     * @return array{plotNumber: ?string, code: ?string, licensePlateBlindIndexes: list<string>, emailBlindIndexes: list<string>, hasAny: bool}
     */
    public function resolveListSearchCriteria(string $rawQuery): array
    {
        $trimmed = trim($rawQuery);
        if ($trimmed === '') {
            return [
                'plotNumber' => null,
                'code' => null,
                'licensePlateBlindIndexes' => [],
                'emailBlindIndexes' => [],
                'hasAny' => false,
            ];
        }

        $plotNumber = null;
        try {
            $plotNumber = PlotNumber::fromString($trimmed, $this->maxPlotNumber)->toNormalized();
        } catch (\InvalidArgumentException) {
            $plotNumber = null;
        }

        $code = null;
        try {
            $code = PermitCode::fromString($trimmed)->value();
        } catch (\InvalidArgumentException) {
            $code = null;
        }

        $plateBlindIndexes = [];
        try {
            $plate = LicensePlate::fromString($trimmed);
            $plateBlindIndexes = $this->blindIndex->computeAllForLookup(
                PermitBlindIndexContext::LICENSE_PLATE,
                $plate->toNormalized(),
            );
        } catch (\InvalidArgumentException) {
            $plateBlindIndexes = [];
        }

        $emailBlindIndexes = [];
        if (str_contains($trimmed, '@')) {
            try {
                $email = EmailAddress::fromString($trimmed);
                $emailBlindIndexes = $this->blindIndex->computeAllForLookup(
                    PermitBlindIndexContext::EMAIL,
                    $email->toString(),
                );
            } catch (\InvalidArgumentException) {
                $emailBlindIndexes = [];
            }
        }

        $hasAny = $plotNumber !== null
            || $code !== null
            || $plateBlindIndexes !== []
            || $emailBlindIndexes !== [];

        return [
            'plotNumber' => $plotNumber,
            'code' => $code,
            'licensePlateBlindIndexes' => $plateBlindIndexes,
            'emailBlindIndexes' => $emailBlindIndexes,
            'hasAny' => $hasAny,
        ];
    }

    public static function maskEmail(?string $email): ?string
    {
        if ($email === null || trim($email) === '') {
            return null;
        }

        $parts = explode('@', trim($email), 2);
        if (count($parts) !== 2) {
            return '***';
        }

        [$local, $domain] = $parts;
        $localLen = mb_strlen($local, 'UTF-8');
        if ($localLen <= 2) {
            $maskedLocal = mb_substr($local, 0, 1, 'UTF-8').'***';
        } else {
            $maskedLocal = mb_substr($local, 0, 2, 'UTF-8').'***'.mb_substr($local, -1, 1, 'UTF-8');
        }

        return $maskedLocal.'@'.$domain;
    }

    private function lookupByPlot(string $trimmed, string $mode): PermitLookupResult
    {
        try {
            $plot = PlotNumber::fromString($trimmed, $this->maxPlotNumber);
        } catch (\InvalidArgumentException) {
            return new PermitLookupResult(
                rawQuery: $trimmed,
                mode: $mode,
                resolvedDirection: null,
                normalizedLabel: null,
                validationError: sprintf(
                    'Ungueltige Parzellennummer "%s". Gueltige Nummern liegen zwischen 1 und %d (optional mit Zusatz wie 42a).',
                    $trimmed,
                    $this->maxPlotNumber,
                ),
                linkedPlots: [],
                linkedPlates: [],
                matches: [],
            );
        }

        $permits = $this->permitRepository->findByPlotNumber($plot);

        return $this->buildResult(
            rawQuery: $trimmed,
            mode: $mode,
            resolvedDirection: 'plot',
            normalizedLabel: 'Parzelle '.$plot->toDisplay(),
            permits: $permits,
        );
    }

    private function lookupByPlate(string $trimmed, string $mode): PermitLookupResult
    {
        try {
            $plate = LicensePlate::fromString($trimmed);
        } catch (\InvalidArgumentException) {
            return new PermitLookupResult(
                rawQuery: $trimmed,
                mode: $mode,
                resolvedDirection: null,
                normalizedLabel: null,
                validationError: sprintf(
                    'Ungueltiges Kennzeichen "%s". Bitte geben Sie ein gueltiges Kfz-Kennzeichen ein (z. B. B-AB 1234).',
                    $trimmed,
                ),
                linkedPlots: [],
                linkedPlates: [],
                matches: [],
            );
        }

        $blindIndexes = $this->blindIndex->computeAllForLookup(
            PermitBlindIndexContext::LICENSE_PLATE,
            $plate->toNormalized(),
        );
        $permits = $this->permitRepository->findByLicensePlateBlindIndexes($blindIndexes);

        return $this->buildResult(
            rawQuery: $trimmed,
            mode: $mode,
            resolvedDirection: 'plate',
            normalizedLabel: $plate->toDisplay(),
            permits: $permits,
        );
    }

    private function lookupByCode(string $trimmed, string $mode): PermitLookupResult
    {
        try {
            $code = PermitCode::fromString($trimmed);
        } catch (\InvalidArgumentException) {
            return new PermitLookupResult(
                rawQuery: $trimmed,
                mode: $mode,
                resolvedDirection: null,
                normalizedLabel: null,
                validationError: sprintf('Ungueltiger Genehmigungscode "%s".', $trimmed),
                linkedPlots: [],
                linkedPlates: [],
                matches: [],
            );
        }

        $permit = $this->permitRepository->findByCode($code);

        return $this->buildResult(
            rawQuery: $trimmed,
            mode: $mode,
            resolvedDirection: 'code',
            normalizedLabel: $code->value(),
            permits: $permit !== null ? [$permit] : [],
        );
    }

    /**
     * @param list<PermitEntity> $permits
     */
    private function buildResult(
        string $rawQuery,
        string $mode,
        string $resolvedDirection,
        string $normalizedLabel,
        array $permits,
    ): PermitLookupResult {
        $now = $this->clock->now();
        $matches = [];

        foreach ($permits as $permit) {
            $checkResult = $this->checkEvaluator->evaluate(
                permit: $permit->toCheckSnapshot(),
                at: $now,
                includeStaffDetails: true,
            );
            $templateLabel = $this->templateCatalog->has($permit->getTemplateKey())
                ? $this->templateCatalog->get($permit->getTemplateKey())->label
                : $permit->getTemplateKey();

            $hasFixedPlate = !$permit->isAnonymized() && $permit->getLicensePlate() !== null;
            $plateDisplay = $permit->isAnonymized()
                ? 'Anonymisiert'
                : ($permit->getLicensePlate() ?? self::FLEXIBLE_VEHICLE_LABEL);

            $matches[] = new PermitLookupMatch(
                permit: $permit,
                checkResult: $checkResult,
                templateLabel: $templateLabel,
                licensePlateDisplay: $plateDisplay,
                hasFixedLicensePlate: $hasFixedPlate,
            );
        }

        usort($matches, static function (PermitLookupMatch $a, PermitLookupMatch $b): int {
            $priorityDiff = self::statusPriority($a->checkResult->status) <=> self::statusPriority($b->checkResult->status);
            if ($priorityDiff !== 0) {
                return $priorityDiff;
            }

            $validUntilDiff = $b->permit->getValidUntil() <=> $a->permit->getValidUntil();
            if ($validUntilDiff !== 0) {
                return $validUntilDiff;
            }

            return $b->permit->getCreatedAt() <=> $a->permit->getCreatedAt();
        });

        $linkedPlots = [];
        $linkedPlates = [];
        $seenPlots = [];
        $seenPlates = [];

        foreach ($matches as $match) {
            $plot = $match->permit->getPlotNumber();
            if ($plot !== null && !isset($seenPlots[$plot])) {
                $seenPlots[$plot] = true;
                $linkedPlots[] = $plot;
            }

            if (!$match->permit->isAnonymized()) {
                $plateLabel = $match->licensePlateDisplay;
                if (!isset($seenPlates[$plateLabel])) {
                    $seenPlates[$plateLabel] = true;
                    $linkedPlates[] = $plateLabel;
                }
            }
        }

        return new PermitLookupResult(
            rawQuery: $rawQuery,
            mode: $mode,
            resolvedDirection: $resolvedDirection,
            normalizedLabel: $normalizedLabel,
            validationError: null,
            linkedPlots: $linkedPlots,
            linkedPlates: $linkedPlates,
            matches: $matches,
        );
    }

    private static function statusPriority(PermitCheckStatus $status): int
    {
        return match ($status) {
            PermitCheckStatus::VALID => 0,
            PermitCheckStatus::REST_TIME => 1,
            PermitCheckStatus::UNPAID => 2,
            PermitCheckStatus::FUTURE => 3,
            PermitCheckStatus::SUSPENDED => 4,
            PermitCheckStatus::EXPIRED => 5,
            PermitCheckStatus::CANCELLED => 6,
            PermitCheckStatus::NOT_FOUND => 7,
        };
    }
}
