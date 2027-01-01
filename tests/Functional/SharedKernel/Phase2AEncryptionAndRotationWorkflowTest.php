<?php

declare(strict_types=1);

namespace App\Tests\Functional\SharedKernel;

use App\Contracts\Crypto\BlindIndexInterface;
use App\Contracts\Crypto\SecretEncryptorInterface;
use App\Identity\Domain\PermissionCatalog;
use App\Identity\Domain\Username;
use App\Identity\Infrastructure\Crypto\UserTotpSecretRotationParticipant;
use App\Identity\Infrastructure\Persistence\Entity\RoleEntity;
use App\Identity\Infrastructure\Persistence\Entity\UserEntity;
use App\SharedKernel\Infrastructure\Crypto\Aes256GcmSecretEncryptor;
use App\SharedKernel\Infrastructure\Crypto\SecretRotationService;
use App\Tests\Functional\DatabaseWebTestCase;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Uid\Uuid;

final class Phase2AEncryptionAndRotationWorkflowTest extends DatabaseWebTestCase
{
    private const string TEST_ACTIVE_KEY = '000102030405060708090a0b0c0d0e0f101112131415161718191a1b1c1d1e1f';
    private const string NEXT_ROTATION_KEY = '1f1e1d1c1b1a191817161514131211100f0e0d0c0b0a09080706050403020100';

    public function testCliDryRunThenExecuteAndIdempotentSecondRun(): void
    {
        $role = $this->seedAdminRole();
        $legacyUser = $this->createUser('LegacyTotpUser', 'legacy-totp@example.test', $role);
        $currentUser = $this->createUser('CurrentTotpUser', 'current-totp@example.test', $role);
        $noTotpUser = $this->createUser('NoTotpUser', 'no-totp@example.test', $role);

        /** @var SecretEncryptorInterface $encryptor */
        $encryptor = static::getContainer()->get(SecretEncryptorInterface::class);
        $legacyPlainSecret = 'JBSWY3DPEHPK3PXP';
        $currentPlainSecret = 'KRSXG5CTMVRXEZLU';

        $legacyV1Ciphertext = $this->createLegacyV1Ciphertext($legacyPlainSecret, self::TEST_ACTIVE_KEY);
        $currentV2Ciphertext = $encryptor->encrypt($currentPlainSecret);

        $connection = $this->entityManager->getConnection();
        $connection->update('users', ['totp_secret_encrypted' => $legacyV1Ciphertext], ['id' => $legacyUser->getId()]);
        $connection->update('users', ['totp_secret_encrypted' => $currentV2Ciphertext], ['id' => $currentUser->getId()]);

        $commandTester = $this->createRotationCommandTester();

        // 1. Conflicting flags fail cleanly with Command::INVALID.
        self::assertSame(Command::INVALID, $commandTester->execute(['--dry-run' => true, '--execute' => true]));

        // 2. Default dry-run reports 1 record needing rotation and does NOT mutate DB.
        self::assertSame(Command::SUCCESS, $commandTester->execute([]));
        $dryRunOutput = $commandTester->getDisplay();
        self::assertStringContainsString('identity.user_totp_secrets', $dryRunOutput);
        self::assertStringContainsString('Dry-Run erfolgreich: 1 von 2 Eintraegen wuerden rotiert (1 bereits aktuell).', $dryRunOutput);
        self::assertStringNotContainsString($legacyPlainSecret, $dryRunOutput);
        self::assertStringNotContainsString($currentPlainSecret, $dryRunOutput);

        self::assertSame($legacyV1Ciphertext, $this->fetchTotpCiphertext($legacyUser->getId()));
        self::assertSame($currentV2Ciphertext, $this->fetchTotpCiphertext($currentUser->getId()));
        self::assertNull($this->fetchTotpCiphertext($noTotpUser->getId()));

        // 3. --execute upgrades v1 -> v2 while leaving already-current v2 untouched.
        self::assertSame(Command::SUCCESS, $commandTester->execute(['--execute' => true]));
        $executeOutput = $commandTester->getDisplay();
        self::assertStringContainsString('Schluesselrotation abgeschlossen: 1 von 2 Eintraegen rotiert (1 bereits aktuell).', $executeOutput);
        self::assertStringNotContainsString($legacyPlainSecret, $executeOutput);

        $rotatedCiphertext = $this->fetchTotpCiphertext($legacyUser->getId());
        self::assertIsString($rotatedCiphertext);
        self::assertNotSame($legacyV1Ciphertext, $rotatedCiphertext);
        self::assertMatchesRegularExpression('/^v2:[0-9a-f]{8}:/', $rotatedCiphertext);
        self::assertFalse($encryptor->needsReencryption($rotatedCiphertext));
        self::assertSame($legacyPlainSecret, $encryptor->decrypt($rotatedCiphertext));
        self::assertSame($currentV2Ciphertext, $this->fetchTotpCiphertext($currentUser->getId()));

        // 4. Second --execute is 100% idempotent (0 rotations, ciphertexts unchanged).
        self::assertSame(Command::SUCCESS, $commandTester->execute(['--execute' => true]));
        $secondOutput = $commandTester->getDisplay();
        self::assertStringContainsString('Schluesselrotation abgeschlossen: 0 von 2 Eintraegen rotiert (2 bereits aktuell).', $secondOutput);
        self::assertSame($rotatedCiphertext, $this->fetchTotpCiphertext($legacyUser->getId()));
        self::assertSame($currentV2Ciphertext, $this->fetchTotpCiphertext($currentUser->getId()));
    }

    public function testDryRunAbortsBeforeAnyWriteWhenAnyRowIsCorrupted(): void
    {
        $role = $this->seedAdminRole();
        $validUser = $this->createUser('ValidLegacyUser', 'valid-legacy@example.test', $role);
        $corruptUser = $this->createUser('CorruptTotpUser', 'corrupt-totp@example.test', $role);

        $validSecret = 'MFRGGZDFMZTWQ2LK';
        $validV1Ciphertext = $this->createLegacyV1Ciphertext($validSecret, self::TEST_ACTIVE_KEY);
        $corruptCiphertext = 'v1:not-valid-ciphertext!';

        $connection = $this->entityManager->getConnection();
        $connection->update('users', ['totp_secret_encrypted' => $validV1Ciphertext], ['id' => $validUser->getId()]);
        $connection->update('users', ['totp_secret_encrypted' => $corruptCiphertext], ['id' => $corruptUser->getId()]);

        $commandTester = $this->createRotationCommandTester();
        $exitCode = $commandTester->execute(['--execute' => true]);
        $output = $commandTester->getDisplay();

        self::assertSame(Command::FAILURE, $exitCode);
        self::assertStringContainsString('Dry-Run fehlgeschlagen (1 Fehler). Es wurden keine Daten veraendert.', $output);
        self::assertStringContainsString('user:'.$corruptUser->getId(), $output);
        self::assertStringNotContainsString($validSecret, $output);
        self::assertStringNotContainsString($corruptCiphertext, $output);

        // Zero writes must have happened to the valid user row!
        self::assertSame($validV1Ciphertext, $this->fetchTotpCiphertext($validUser->getId()));
        self::assertSame($corruptCiphertext, $this->fetchTotpCiphertext($corruptUser->getId()));
    }

    public function testKeyRingRotationMigratesOldKeyV1AndV2ToNewKeyCleanly(): void
    {
        $role = $this->seedAdminRole();
        $v1User = $this->createUser('OldV1User', 'old-v1@example.test', $role);
        $v2User = $this->createUser('OldV2User', 'old-v2@example.test', $role);

        $oldEncryptor = new Aes256GcmSecretEncryptor(self::TEST_ACTIVE_KEY);
        $secret1 = 'ORSXG5A=';
        $secret2 = 'NB2W45DFOIZA====';

        $connection = $this->entityManager->getConnection();
        $connection->update('users', ['totp_secret_encrypted' => $this->createLegacyV1Ciphertext($secret1, self::TEST_ACTIVE_KEY)], ['id' => $v1User->getId()]);
        $connection->update('users', ['totp_secret_encrypted' => $oldEncryptor->encrypt($secret2)], ['id' => $v2User->getId()]);

        $transitionEncryptor = new Aes256GcmSecretEncryptor(self::NEXT_ROTATION_KEY, self::TEST_ACTIVE_KEY);
        $participant = new UserTotpSecretRotationParticipant($connection, $transitionEncryptor);
        $service = new SecretRotationService([$participant], $connection);

        $dryRunReport = $service->run(false);
        self::assertFalse($dryRunReport->executed);
        self::assertFalse($dryRunReport->hasErrors());
        self::assertSame(2, $dryRunReport->totalRecords());
        self::assertSame(2, $dryRunReport->totalWouldRotate());
        self::assertSame(0, $dryRunReport->totalRotated());

        $executeReport = $service->run(true);
        self::assertTrue($executeReport->executed);
        self::assertFalse($executeReport->hasErrors());
        self::assertSame(2, $executeReport->totalRotated());
        self::assertSame(0, $executeReport->totalAlreadyCurrent());

        // New key alone (without previous keys) must now decrypt both rows cleanly.
        $newOnlyEncryptor = new Aes256GcmSecretEncryptor(self::NEXT_ROTATION_KEY);
        $v1Rotated = $this->fetchTotpCiphertext($v1User->getId());
        $v2Rotated = $this->fetchTotpCiphertext($v2User->getId());
        self::assertIsString($v1Rotated);
        self::assertIsString($v2Rotated);
        self::assertFalse($newOnlyEncryptor->needsReencryption($v1Rotated));
        self::assertFalse($newOnlyEncryptor->needsReencryption($v2Rotated));
        self::assertSame($secret1, $newOnlyEncryptor->decrypt($v1Rotated));
        self::assertSame($secret2, $newOnlyEncryptor->decrypt($v2Rotated));
    }

    public function testBlindIndexServiceIsWiredInContainer(): void
    {
        /** @var BlindIndexInterface $blindIndex */
        $blindIndex = static::getContainer()->get(BlindIndexInterface::class);

        $hash = $blindIndex->compute('license_plate', 'BAB123E');
        self::assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $hash);
        self::assertSame([$hash], $blindIndex->computeAllForLookup('license_plate', 'BAB123E'));
        self::assertTrue($blindIndex->matches('license_plate', 'BAB123E', $hash));
    }

    private function createRotationCommandTester(): CommandTester
    {
        $kernel = static::$kernel;
        self::assertNotNull($kernel);
        $application = new Application($kernel);
        $command = $application->find('app:security:rotate-encryption-key');

        return new CommandTester($command);
    }

    private function seedAdminRole(): RoleEntity
    {
        $now = $this->clock->now();
        $role = new RoleEntity(
            PermissionCatalog::ROLE_ADMIN_ID,
            'Administrator',
            null,
            ['*'],
            true,
            $now,
        );
        $this->entityManager->persist($role);
        $this->entityManager->flush();

        return $role;
    }

    private function createUser(string $username, string $email, RoleEntity $role): UserEntity
    {
        $parsedUsername = Username::fromString($username);
        $user = new UserEntity(
            Uuid::v4()->toRfc4122(),
            $parsedUsername->value,
            $parsedUsername->normalized,
            $email,
            '$2y$04$placeholderhashplaceholderhashplaceholderhashplacehold',
            $role,
            [],
            false,
            true,
            false,
            $this->clock->now(),
        );
        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $user;
    }

    private function fetchTotpCiphertext(string $userId): ?string
    {
        $value = $this->entityManager->getConnection()->fetchOne(
            'SELECT totp_secret_encrypted FROM users WHERE id = :id',
            ['id' => $userId],
        );

        return is_string($value) ? $value : null;
    }

    private function createLegacyV1Ciphertext(string $plaintext, string $hexKey): string
    {
        $binaryKey = hex2bin($hexKey);
        self::assertIsString($binaryKey);
        $iv = random_bytes(12);
        $tag = '';
        $ciphertext = openssl_encrypt($plaintext, 'aes-256-gcm', $binaryKey, OPENSSL_RAW_DATA, $iv, $tag, '', 16);
        self::assertIsString($ciphertext);

        return 'v1:'.base64_encode($iv.$tag.$ciphertext);
    }
}
