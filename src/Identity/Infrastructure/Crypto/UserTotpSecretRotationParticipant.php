<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Crypto;

use App\Contracts\Crypto\CryptoException;
use App\Contracts\Crypto\SecretEncryptorInterface;
use App\Contracts\Crypto\SecretRotationParticipantInterface;
use App\Contracts\Crypto\SecretRotationParticipantReport;
use Doctrine\DBAL\Connection;

final readonly class UserTotpSecretRotationParticipant implements SecretRotationParticipantInterface
{
    public const string PARTICIPANT_NAME = 'identity.user_totp_secrets';

    public function __construct(
        private Connection $connection,
        private SecretEncryptorInterface $encryptor,
    ) {
    }

    public function getName(): string
    {
        return self::PARTICIPANT_NAME;
    }

    public function dryRun(): SecretRotationParticipantReport
    {
        $rows = $this->fetchEncryptedRows();

        $total = 0;
        $wouldRotate = 0;
        $alreadyCurrent = 0;
        $errors = [];

        foreach ($rows as $row) {
            ++$total;
            $userId = (string) $row['id'];
            $ciphertext = (string) $row['totp_secret_encrypted'];

            try {
                $this->encryptor->decrypt($ciphertext);
            } catch (CryptoException) {
                $errors[] = sprintf('user:%s (Entschluesselung fehlgeschlagen)', $userId);
                continue;
            }

            if ($this->encryptor->needsReencryption($ciphertext)) {
                ++$wouldRotate;
            } else {
                ++$alreadyCurrent;
            }
        }

        return new SecretRotationParticipantReport(
            participantName: $this->getName(),
            total: $total,
            wouldRotate: $wouldRotate,
            rotated: 0,
            alreadyCurrent: $alreadyCurrent,
            errors: $errors,
        );
    }

    public function rotate(): SecretRotationParticipantReport
    {
        $rows = $this->fetchEncryptedRows();

        $total = 0;
        $rotated = 0;
        $alreadyCurrent = 0;
        $errors = [];

        foreach ($rows as $row) {
            ++$total;
            $userId = (string) $row['id'];
            $ciphertext = (string) $row['totp_secret_encrypted'];

            try {
                $plaintext = $this->encryptor->decrypt($ciphertext);
            } catch (CryptoException) {
                $errors[] = sprintf('user:%s (Entschluesselung fehlgeschlagen)', $userId);
                continue;
            }

            if (!$this->encryptor->needsReencryption($ciphertext)) {
                ++$alreadyCurrent;
                continue;
            }

            $reencrypted = $this->encryptor->encrypt($plaintext);
            $this->connection->update(
                'users',
                ['totp_secret_encrypted' => $reencrypted],
                ['id' => $userId],
            );

            ++$rotated;
        }

        return new SecretRotationParticipantReport(
            participantName: $this->getName(),
            total: $total,
            wouldRotate: $rotated,
            rotated: $rotated,
            alreadyCurrent: $alreadyCurrent,
            errors: $errors,
        );
    }

    /**
     * @return list<array{id: mixed, totp_secret_encrypted: mixed}>
     */
    private function fetchEncryptedRows(): array
    {
        /** @var list<array{id: mixed, totp_secret_encrypted: mixed}> $rows */
        $rows = $this->connection->fetchAllAssociative(
            "SELECT id, totp_secret_encrypted FROM users WHERE totp_secret_encrypted IS NOT NULL AND totp_secret_encrypted <> '' ORDER BY id ASC",
        );

        return $rows;
    }
}
