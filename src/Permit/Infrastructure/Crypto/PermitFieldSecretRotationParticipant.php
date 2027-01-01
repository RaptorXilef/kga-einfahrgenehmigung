<?php

declare(strict_types=1);

namespace App\Permit\Infrastructure\Crypto;

use App\Contracts\Crypto\BlindIndexInterface;
use App\Contracts\Crypto\CryptoException;
use App\Contracts\Crypto\SecretEncryptorInterface;
use App\Contracts\Crypto\SecretRotationParticipantInterface;
use App\Contracts\Crypto\SecretRotationParticipantReport;
use App\Permit\Domain\PermitBlindIndexContext;
use App\SharedKernel\Domain\EmailAddress;
use App\SharedKernel\Domain\LicensePlate;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final readonly class PermitFieldSecretRotationParticipant implements SecretRotationParticipantInterface
{
    public const string PARTICIPANT_NAME = 'permit.encrypted_fields';

    /** @var list<string> */
    private const array PERMIT_ENCRYPTED_COLUMNS = [
        'first_name',
        'last_name',
        'email',
        'phone',
        'company',
        'license_plate',
        'internal_comment',
        'suspension_reason',
    ];

    public function __construct(
        private Connection $connection,
        private SecretEncryptorInterface $encryptor,
        private BlindIndexInterface $blindIndex,
        #[Autowire(param: 'app.blind_index_key')]
        private string $rawBlindIndexKey = '',
    ) {
    }

    public function getName(): string
    {
        return self::PARTICIPANT_NAME;
    }

    public function dryRun(): SecretRotationParticipantReport
    {
        return $this->process(false);
    }

    public function rotate(): SecretRotationParticipantReport
    {
        return $this->process(true);
    }

    private function process(bool $execute): SecretRotationParticipantReport
    {
        $total = 0;
        $wouldRotate = 0;
        $rotated = 0;
        $alreadyCurrent = 0;
        $errors = [];

        $recomputeBlindIndexes = $this->blindIndexesDeriveFromEncryptionKey();

        foreach ($this->fetchPermitRows() as $row) {
            $permitId = (string) $row['id'];
            $hasEncryptedData = false;
            $rowNeedsUpdate = false;
            $rowHasError = false;
            /** @var array<string, string> $plaintexts */
            $plaintexts = [];
            /** @var array<string, string> $updates */
            $updates = [];

            foreach (self::PERMIT_ENCRYPTED_COLUMNS as $column) {
                $rawValue = $row[$column];
                if (!is_string($rawValue) || $rawValue === '') {
                    continue;
                }

                $hasEncryptedData = true;

                try {
                    $plaintexts[$column] = $this->encryptor->decrypt($rawValue);
                } catch (CryptoException) {
                    $errors[] = sprintf('permit:%s:%s (Entschluesselung fehlgeschlagen)', $permitId, $column);
                    $rowHasError = true;
                    continue;
                }

                if ($this->encryptor->needsReencryption($rawValue)) {
                    $rowNeedsUpdate = true;
                    if ($execute) {
                        $updates[$column] = $this->encryptor->encrypt($plaintexts[$column]);
                    }
                }
            }

            if (!$hasEncryptedData) {
                continue;
            }

            ++$total;

            if ($rowHasError) {
                continue;
            }

            if ($recomputeBlindIndexes) {
                if (isset($plaintexts['license_plate'])) {
                    $expectedPlateBi = $this->computeLicensePlateBlindIndex($plaintexts['license_plate']);
                    $storedPlateBi = is_string($row['license_plate_blind_index']) ? $row['license_plate_blind_index'] : null;
                    if ($expectedPlateBi !== null && $expectedPlateBi !== $storedPlateBi) {
                        $rowNeedsUpdate = true;
                        $updates['license_plate_blind_index'] = $expectedPlateBi;
                    }
                }

                if (isset($plaintexts['email'])) {
                    $expectedEmailBi = $this->computeEmailBlindIndex($plaintexts['email']);
                    $storedEmailBi = is_string($row['email_blind_index']) ? $row['email_blind_index'] : null;
                    if ($expectedEmailBi !== null && $expectedEmailBi !== $storedEmailBi) {
                        $rowNeedsUpdate = true;
                        $updates['email_blind_index'] = $expectedEmailBi;
                    }
                }
            }

            if (!$rowNeedsUpdate) {
                ++$alreadyCurrent;
                continue;
            }

            ++$wouldRotate;

            if ($execute && $updates !== []) {
                $this->connection->update('permits', $updates, ['id' => $permitId]);
                ++$rotated;
            }
        }

        foreach ($this->fetchPendingVerificationRows() as $row) {
            ++$total;
            $verificationId = (string) $row['id'];
            $ciphertext = (string) $row['payload_encrypted'];

            try {
                $plaintextPayload = $this->encryptor->decrypt($ciphertext);
            } catch (CryptoException) {
                $errors[] = sprintf('pending_permit_verification:%s (Entschluesselung fehlgeschlagen)', $verificationId);
                continue;
            }

            $rowNeedsUpdate = false;
            /** @var array<string, string> $updates */
            $updates = [];

            if ($this->encryptor->needsReencryption($ciphertext)) {
                $rowNeedsUpdate = true;
                if ($execute) {
                    $updates['payload_encrypted'] = $this->encryptor->encrypt($plaintextPayload);
                }
            }

            if ($recomputeBlindIndexes) {
                $decoded = json_decode($plaintextPayload, true);
                if (is_array($decoded)) {
                    if (isset($decoded['email']) && is_string($decoded['email']) && trim($decoded['email']) !== '') {
                        $expectedEmailBi = $this->computeEmailBlindIndex($decoded['email']);
                        $storedEmailBi = is_string($row['email_blind_index']) ? $row['email_blind_index'] : null;
                        if ($expectedEmailBi !== null && $expectedEmailBi !== $storedEmailBi) {
                            $rowNeedsUpdate = true;
                            $updates['email_blind_index'] = $expectedEmailBi;
                        }
                    }

                    if (isset($decoded['license_plate']) && is_string($decoded['license_plate']) && trim($decoded['license_plate']) !== '') {
                        $expectedPlateBi = $this->computeLicensePlateBlindIndex($decoded['license_plate']);
                        $storedPlateBi = is_string($row['license_plate_blind_index']) ? $row['license_plate_blind_index'] : null;
                        if ($expectedPlateBi !== null && $expectedPlateBi !== $storedPlateBi) {
                            $rowNeedsUpdate = true;
                            $updates['license_plate_blind_index'] = $expectedPlateBi;
                        }
                    }
                }
            }

            if (!$rowNeedsUpdate) {
                ++$alreadyCurrent;
                continue;
            }

            ++$wouldRotate;

            if ($execute && $updates !== []) {
                $this->connection->update('pending_permit_verifications', $updates, ['id' => $verificationId]);
                ++$rotated;
            }
        }

        return new SecretRotationParticipantReport(
            participantName: $this->getName(),
            total: $total,
            wouldRotate: $wouldRotate,
            rotated: $rotated,
            alreadyCurrent: $alreadyCurrent,
            errors: $errors,
        );
    }

    private function blindIndexesDeriveFromEncryptionKey(): bool
    {
        return trim($this->rawBlindIndexKey) === '';
    }

    private function computeLicensePlateBlindIndex(string $rawPlate): ?string
    {
        try {
            $normalized = LicensePlate::fromString($rawPlate)->toNormalized();
        } catch (\InvalidArgumentException) {
            return null;
        }

        return $this->blindIndex->compute(PermitBlindIndexContext::LICENSE_PLATE, $normalized);
    }

    private function computeEmailBlindIndex(string $rawEmail): ?string
    {
        try {
            $normalized = EmailAddress::fromString($rawEmail)->toString();
        } catch (\InvalidArgumentException) {
            return null;
        }

        return $this->blindIndex->compute(PermitBlindIndexContext::EMAIL, $normalized);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fetchPermitRows(): array
    {
        /** @var list<array<string, mixed>> $rows */
        $rows = $this->connection->fetchAllAssociative(
            'SELECT id, first_name, last_name, email, phone, company, license_plate, internal_comment, suspension_reason, license_plate_blind_index, email_blind_index FROM permits ORDER BY id ASC',
        );

        return $rows;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fetchPendingVerificationRows(): array
    {
        /** @var list<array<string, mixed>> $rows */
        $rows = $this->connection->fetchAllAssociative(
            "SELECT id, payload_encrypted, email_blind_index, license_plate_blind_index FROM pending_permit_verifications WHERE payload_encrypted <> '' ORDER BY id ASC",
        );

        return $rows;
    }
}
