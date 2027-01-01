<?php

declare(strict_types=1);

namespace App\Tests\Functional\Permit;

use App\Contracts\Crypto\BlindIndexInterface;
use App\Contracts\Crypto\SecretEncryptorInterface;
use App\Permit\Domain\OpeningHoursAndHolidayResolver;
use App\Permit\Domain\PermitBlindIndexContext;
use App\Permit\Domain\PermitCheckEvaluator;
use App\Permit\Domain\PermitCheckStatus;
use App\Permit\Domain\PermitLifecycleState;
use App\Permit\Domain\PermitPaymentStatus;
use App\Permit\Domain\VehicleType;
use App\Permit\Infrastructure\Crypto\PermitFieldSecretRotationParticipant;
use App\Permit\Infrastructure\Persistence\Entity\PendingPermitVerificationEntity;
use App\Permit\Infrastructure\Persistence\Entity\PermitEntity;
use App\Permit\Infrastructure\Persistence\Repository\PendingPermitVerificationRepository;
use App\Permit\Infrastructure\Persistence\Repository\PermitListFilter;
use App\Permit\Infrastructure\Persistence\Repository\PermitRepository;
use App\SharedKernel\Domain\EmailAddress;
use App\SharedKernel\Domain\LicensePlate;
use App\SharedKernel\Domain\PermitCode;
use App\SharedKernel\Domain\PlotNumber;
use App\SharedKernel\Domain\Time\AppTimezone;
use App\SharedKernel\Infrastructure\Crypto\Aes256GcmSecretEncryptor;
use App\SharedKernel\Infrastructure\Crypto\HmacBlindIndexService;
use App\SharedKernel\Infrastructure\Crypto\SecretRotationService;
use App\Tests\Functional\DatabaseWebTestCase;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Uid\Uuid;

final class Phase3APermitPersistenceAndRotationTest extends DatabaseWebTestCase
{
    private const string TEST_ACTIVE_KEY = '000102030405060708090a0b0c0d0e0f101112131415161718191a1b1c1d1e1f';
    private const string NEXT_ROTATION_KEY = '1f1e1d1c1b1a191817161514131211100f0e0d0c0b0a09080706050403020100';

    public function testEncryptedFieldsRoundTripZeroPrefixBypassAndBlindIndexLookups(): void
    {
        /** @var PermitRepository $permitRepo */
        $permitRepo = static::getContainer()->get(PermitRepository::class);
        /** @var PendingPermitVerificationRepository $verificationRepo */
        $verificationRepo = static::getContainer()->get(PendingPermitVerificationRepository::class);
        /** @var BlindIndexInterface $blindIndex */
        $blindIndex = static::getContainer()->get(BlindIndexInterface::class);
        /** @var SecretEncryptorInterface $encryptor */
        $encryptor = static::getContainer()->get(SecretEncryptorInterface::class);

        $tz = AppTimezone::default();
        $now = $this->clock->now();
        $plate = LicensePlate::fromString('bab123');
        $email = EmailAddress::fromString('Max.Test@Example.Test');
        $plot = PlotNumber::fromString('42');

        $plateBi = $blindIndex->compute(PermitBlindIndexContext::LICENSE_PLATE, $plate->toNormalized());
        $emailBi = $blindIndex->compute(PermitBlindIndexContext::EMAIL, $email->toString());

        // Intentional "v2: ..." plaintext inputs MUST still be encrypted unconditionally!
        $permit = new PermitEntity(
            id: Uuid::v4()->toRfc4122(),
            code: 'EFG3A001',
            lifecycleState: PermitLifecycleState::ACTIVE,
            paymentStatus: PermitPaymentStatus::PAID,
            templateKey: 'std_7',
            vehicleType: VehicleType::PKW,
            purpose: 'Lieferung',
            validFrom: new \DateTimeImmutable('2026-07-10', $tz),
            validUntil: new \DateTimeImmutable('2026-07-16', $tz),
            priceCents: 300,
            firstName: 'v2: test',
            lastName: 'Mustermann',
            email: $email->toString(),
            phone: '+49 30 123456',
            company: null,
            licensePlate: $plate->toDisplay(),
            internalComment: 'v2: interne notiz',
            plotNumber: $plot->toNormalized(),
            licensePlateBlindIndex: $plateBi,
            emailBlindIndex: $emailBi,
            now: $now,
            agreementsJson: ['privacy' => true, 'rules' => true],
        );
        $permit->suspend('v2: sperrgrund', $now);
        $permitRepo->save($permit);

        // Optional-plate sharing permit (real NULL license_plate, zero legacy placeholders!)
        $sharingPermit = new PermitEntity(
            id: Uuid::v4()->toRfc4122(),
            code: 'EFG3A002',
            lifecycleState: PermitLifecycleState::ACTIVE,
            paymentStatus: PermitPaymentStatus::FREE,
            templateKey: 'std_7',
            vehicleType: VehicleType::SHARING,
            purpose: 'Privat',
            validFrom: new \DateTimeImmutable('2026-07-10', $tz),
            validUntil: new \DateTimeImmutable('2026-07-16', $tz),
            priceCents: 0,
            firstName: 'Erika',
            lastName: 'Beispiel',
            email: null,
            phone: null,
            company: 'CarShare GmbH',
            licensePlate: null,
            internalComment: null,
            plotNumber: $plot->toNormalized(),
            licensePlateBlindIndex: null,
            emailBlindIndex: null,
            now: $now,
        );
        $permitRepo->save($sharingPermit);

        // Pending verification with encrypted JSON payload and hashed token
        $rawToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $rawToken);
        $shortCodeHash = hash('sha256', 'ABC234');
        $payloadJson = json_encode([
            'email' => $email->toString(),
            'license_plate' => $plate->toDisplay(),
            'first_name' => 'v2: draft',
        ], JSON_THROW_ON_ERROR);

        $verification = new PendingPermitVerificationEntity(
            id: Uuid::v4()->toRfc4122(),
            tokenHash: $tokenHash,
            shortCodeHash: $shortCodeHash,
            plotNumber: $plot->toNormalized(),
            licensePlateBlindIndex: $plateBi,
            emailBlindIndex: $emailBi,
            validFrom: new \DateTimeImmutable('2026-07-20', $tz),
            validUntil: new \DateTimeImmutable('2026-07-26', $tz),
            payloadJson: $payloadJson,
            expiresAt: $now->modify('+24 hours'),
            now: $now,
        );
        $verificationRepo->save($verification);

        // Verify raw DB columns store real v2 ciphertexts, NEVER plaintext
        $connection = $this->entityManager->getConnection();
        /** @var array<string, mixed>|false $rawPermit */
        $rawPermit = $connection->fetchAssociative(
            'SELECT first_name, last_name, email, phone, license_plate, internal_comment, suspension_reason FROM permits WHERE id = :id',
            ['id' => $permit->getId()],
        );
        self::assertIsArray($rawPermit);
        foreach (['first_name', 'last_name', 'email', 'phone', 'license_plate', 'internal_comment', 'suspension_reason'] as $col) {
            $cipher = $rawPermit[$col];
            self::assertIsString($cipher);
            self::assertMatchesRegularExpression('/^v2:[0-9a-f]{8}:/', $cipher, sprintf('Column %s must be encrypted.', $col));
            self::assertTrue($encryptor->isValidCiphertext($cipher));
            self::assertStringNotContainsString('test', $cipher);
            self::assertStringNotContainsString('Mustermann', $cipher);
            self::assertStringNotContainsString('B-AB', $cipher);
        }

        $rawVerificationPayload = $connection->fetchOne(
            'SELECT payload_encrypted FROM pending_permit_verifications WHERE id = :id',
            ['id' => $verification->getId()],
        );
        self::assertIsString($rawVerificationPayload);
        self::assertMatchesRegularExpression('/^v2:[0-9a-f]{8}:/', $rawVerificationPayload);
        self::assertStringNotContainsString($email->toString(), $rawVerificationPayload);

        // Clear EntityManager and verify postLoad decryption & repository lookups
        $this->entityManager->clear();

        $reloaded = $permitRepo->findByCode(PermitCode::fromString('efg3a001'));
        self::assertNotNull($reloaded);
        self::assertTrue($permitRepo->existsByCode(PermitCode::fromString('EFG3A001')));
        self::assertSame('EFG3A001', $reloaded->getCode());
        self::assertTrue($reloaded->isSuspended());
        self::assertSame('std_7', $reloaded->getTemplateKey());
        self::assertSame('Lieferung', $reloaded->getPurpose());
        self::assertSame('2026-07-10', $reloaded->getValidFrom()->format('Y-m-d'));
        self::assertSame('2026-07-16', $reloaded->getValidUntil()->format('Y-m-d'));
        self::assertSame(300, $reloaded->getPriceCents());
        self::assertNull($reloaded->getVoucherCode());
        self::assertSame(0, $reloaded->getDiscountCents());
        self::assertSame(['privacy' => true, 'rules' => true], $reloaded->getAgreementsJson());
        self::assertNull($reloaded->getPaidAt());
        self::assertNull($reloaded->getLastReminderAt());
        self::assertSame($now->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d'), $reloaded->getCreatedAt()->format('Y-m-d'));
        self::assertSame($now->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d'), $reloaded->getUpdatedAt()->format('Y-m-d'));
        self::assertSame('v2: test', $reloaded->getFirstName());
        self::assertSame('Mustermann', $reloaded->getLastName());
        self::assertSame('max.test@example.test', $reloaded->getEmail());
        self::assertSame('B-AB 123', $reloaded->getLicensePlate());
        self::assertSame('v2: interne notiz', $reloaded->getInternalComment());
        self::assertSame('v2: sperrgrund', $reloaded->getSuspensionReason());

        // Evaluate entity snapshot through PermitCheckEvaluator
        $evaluator = new PermitCheckEvaluator($this->clock, new OpeningHoursAndHolidayResolver($this->clock));
        $checkResult = $evaluator->evaluate($reloaded->toCheckSnapshot(), new \DateTimeImmutable('2026-07-15 10:00:00', $tz));
        self::assertSame(PermitCheckStatus::SUSPENDED, $checkResult->status);

        // Fast Kennzeichen -> Parzelle lookup via blind index
        $byPlate = $permitRepo->findByLicensePlateBlindIndexes(
            $blindIndex->computeAllForLookup(PermitBlindIndexContext::LICENSE_PLATE, $plate->toNormalized()),
        );
        self::assertCount(1, $byPlate);
        self::assertSame('42', $byPlate[0]->getPlotNumber());

        // Fast Parzelle -> alle Genehmigungen lookup
        $byPlot = $permitRepo->findByPlotNumber($plot);
        self::assertCount(2, $byPlot);

        // Email blind index lookup
        $byEmail = $permitRepo->findByEmailBlindIndexes(
            $blindIndex->computeAllForLookup(PermitBlindIndexContext::EMAIL, $email->toString()),
        );
        self::assertCount(1, $byEmail);

        // Overlap check: suspended permit is ignored, unsuspended permit triggers overlap
        $reloaded->unsuspend($now);
        $permitRepo->save($reloaded);

        self::assertTrue($permitRepo->existsOverlappingActivePermitForPlate(
            $blindIndex->computeAllForLookup(PermitBlindIndexContext::LICENSE_PLATE, $plate->toNormalized()),
            new \DateTimeImmutable('2026-07-16', $tz),
            new \DateTimeImmutable('2026-07-20', $tz),
        ));
        // Exclude own ID -> no overlap
        self::assertFalse($permitRepo->existsOverlappingActivePermitForPlate(
            $blindIndex->computeAllForLookup(PermitBlindIndexContext::LICENSE_PLATE, $plate->toNormalized()),
            new \DateTimeImmutable('2026-07-16', $tz),
            new \DateTimeImmutable('2026-07-20', $tz),
            $reloaded->getId(),
        ));
        // Empty plate list (optional plate) -> always false
        self::assertFalse($permitRepo->existsOverlappingActivePermitForPlate(
            [],
            new \DateTimeImmutable('2026-07-10', $tz),
            new \DateTimeImmutable('2026-07-16', $tz),
        ));

        // Paginated filter query
        $page = $permitRepo->findPaginated(new PermitListFilter(
            lifecycleState: PermitLifecycleState::ACTIVE,
            plotNumber: '42',
            page: 1,
            perPage: 10,
        ));
        self::assertSame(2, $page->total);
        self::assertSame(1, $page->page);
        self::assertCount(2, $page->items);
        self::assertSame(1, $page->totalPages());

        // Pending verification queries & lifecycle mutators
        $foundVerification = $verificationRepo->findValidByTokenHash($tokenHash, $now);
        self::assertNotNull($foundVerification);
        self::assertSame($tokenHash, $foundVerification->getTokenHash());
        self::assertSame($shortCodeHash, $foundVerification->getShortCodeHash());
        self::assertSame(PendingPermitVerificationEntity::STAGE_PENDING, $foundVerification->getStage());
        self::assertSame('42', $foundVerification->getPlotNumber());
        self::assertSame($plateBi, $foundVerification->getLicensePlateBlindIndex());
        self::assertSame($emailBi, $foundVerification->getEmailBlindIndex());
        self::assertSame('2026-07-20', $foundVerification->getValidFrom()->format('Y-m-d'));
        self::assertSame('2026-07-26', $foundVerification->getValidUntil()->format('Y-m-d'));
        self::assertNull($foundVerification->getVerifiedAt());
        self::assertSame($now->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d'), $foundVerification->getCreatedAt()->format('Y-m-d'));
        self::assertSame($payloadJson, $foundVerification->getPayloadJson());
        $foundVerification->markVerified($now->modify('+5 minutes'), $now->modify('+48 hours'));
        $verificationRepo->save($foundVerification);
        self::assertSame(PendingPermitVerificationEntity::STAGE_VERIFIED, $foundVerification->getStage());
        self::assertNotNull($foundVerification->getVerifiedAt());
        self::assertGreaterThan($now, $foundVerification->getExpiresAt());
        self::assertNotNull($verificationRepo->findValidByShortCodeHash($shortCodeHash, $now));
        self::assertSame(1, $verificationRepo->countRecentByEmailBlindIndexes([$emailBi], $now->modify('-1 hour')));
        self::assertSame(0, $verificationRepo->deleteExpiredBefore($now));
        self::assertSame(1, $verificationRepo->deleteExpiredBefore($now->modify('+49 hours')));

        // Entity payment, reminder, edit, lifecycle, and repository remove helpers
        $reloaded->markPaid($now->modify('+1 hour'));
        self::assertNotNull($reloaded->getPaidAt());
        $reloaded->recordReminderSent($now->modify('+2 hours'));
        self::assertNotNull($reloaded->getLastReminderAt());
        $reloaded->updateContactAndVehicle(
            firstName: 'v2: test',
            lastName: 'Mustermann',
            email: $email->toString(),
            emailBlindIndex: $emailBi,
            phone: '+49 30 123456',
            company: null,
            licensePlate: $plate->toDisplay(),
            licensePlateBlindIndex: $plateBi,
            plotNumber: $plot->toNormalized(),
            internalComment: 'Aktualisierte Notiz',
            at: $now->modify('+3 hours'),
        );
        $reloaded->waivePayment($now->modify('+4 hours'));
        $reloaded->archive($now->modify('+5 hours'));
        $reloaded->cancel($now->modify('+6 hours'));
        $permitRepo->save($reloaded);

        $tempVerification = new PendingPermitVerificationEntity(
            id: Uuid::v4()->toRfc4122(),
            tokenHash: hash('sha256', 'temp-remove-token'),
            shortCodeHash: hash('sha256', 'TMP123'),
            plotNumber: '99',
            licensePlateBlindIndex: null,
            emailBlindIndex: $emailBi,
            validFrom: new \DateTimeImmutable('2026-07-20', $tz),
            validUntil: new \DateTimeImmutable('2026-07-26', $tz),
            payloadJson: $payloadJson,
            expiresAt: $now->modify('+1 hour'),
            now: $now,
        );
        $verificationRepo->save($tempVerification);
        $verificationRepo->remove($tempVerification);

        $reloadedSharing = $permitRepo->findByCode(PermitCode::fromString('EFG3A002'));
        self::assertNotNull($reloadedSharing);
        $permitRepo->remove($reloadedSharing);

        // GDPR Anonymization clears ALL encrypted PII, plot_number, and blind indexes to real NULL
        $reloaded->applyAnonymization($now->modify('+1 day'));
        $permitRepo->save($reloaded);
        $this->entityManager->clear();

        $anonymized = $permitRepo->findByCode(PermitCode::fromString('EFG3A001'));
        self::assertNotNull($anonymized);
        self::assertTrue($anonymized->isAnonymized());
        self::assertNotNull($anonymized->getAnonymizedAt());
        self::assertNull($anonymized->getFirstName());
        self::assertNull($anonymized->getLastName());
        self::assertNull($anonymized->getEmail());
        self::assertNull($anonymized->getPhone());
        self::assertNull($anonymized->getCompany());
        self::assertNull($anonymized->getLicensePlate());
        self::assertNull($anonymized->getInternalComment());
        self::assertNull($anonymized->getSuspensionReason());
        self::assertNull($anonymized->getPlotNumber());
        self::assertNull($anonymized->getLicensePlateBlindIndex());
        self::assertNull($anonymized->getEmailBlindIndex());
        self::assertCount(0, $permitRepo->findByLicensePlateBlindIndexes([$plateBi]));
    }

    public function testKeyRotationRotatesPermitsAndPendingVerificationsAndRecomputesBlindIndexes(): void
    {
        /** @var PermitRepository $permitRepo */
        $permitRepo = static::getContainer()->get(PermitRepository::class);
        /** @var PendingPermitVerificationRepository $verificationRepo */
        $verificationRepo = static::getContainer()->get(PendingPermitVerificationRepository::class);
        /** @var BlindIndexInterface $initialBlindIndex */
        $initialBlindIndex = static::getContainer()->get(BlindIndexInterface::class);

        $tz = AppTimezone::default();
        $now = $this->clock->now();
        $plate = LicensePlate::fromString('B-XY 987');
        $email = EmailAddress::fromString('rotate@example.test');
        $oldPlateBi = $initialBlindIndex->compute(PermitBlindIndexContext::LICENSE_PLATE, $plate->toNormalized());
        $oldEmailBi = $initialBlindIndex->compute(PermitBlindIndexContext::EMAIL, $email->toString());

        $permit = new PermitEntity(
            id: Uuid::v4()->toRfc4122(),
            code: 'ROTATE01',
            lifecycleState: PermitLifecycleState::ACTIVE,
            paymentStatus: PermitPaymentStatus::PAID,
            templateKey: 'std_14',
            vehicleType: VehicleType::PKW,
            purpose: 'Baumaßnahmen',
            validFrom: new \DateTimeImmutable('2026-08-01', $tz),
            validUntil: new \DateTimeImmutable('2026-08-14', $tz),
            priceCents: 500,
            firstName: 'Anna',
            lastName: 'Rotation',
            email: $email->toString(),
            phone: '+49 30 987654',
            company: null,
            licensePlate: $plate->toDisplay(),
            internalComment: 'Geheime Notiz',
            plotNumber: '101',
            licensePlateBlindIndex: $oldPlateBi,
            emailBlindIndex: $oldEmailBi,
            now: $now,
        );
        $permitRepo->save($permit);

        $verification = new PendingPermitVerificationEntity(
            id: Uuid::v4()->toRfc4122(),
            tokenHash: hash('sha256', 'rotate-token'),
            shortCodeHash: hash('sha256', 'ROT123'),
            plotNumber: '101',
            licensePlateBlindIndex: $oldPlateBi,
            emailBlindIndex: $oldEmailBi,
            validFrom: new \DateTimeImmutable('2026-08-01', $tz),
            validUntil: new \DateTimeImmutable('2026-08-14', $tz),
            payloadJson: json_encode([
                'email' => $email->toString(),
                'license_plate' => $plate->toDisplay(),
            ], JSON_THROW_ON_ERROR),
            expiresAt: $now->modify('+24 hours'),
            now: $now,
        );
        $verificationRepo->save($verification);

        $connection = $this->entityManager->getConnection();
        $oldPermitCipher = (string) $connection->fetchOne('SELECT first_name FROM permits WHERE id = :id', ['id' => $permit->getId()]);
        $oldVerificationCipher = (string) $connection->fetchOne('SELECT payload_encrypted FROM pending_permit_verifications WHERE id = :id', ['id' => $verification->getId()]);

        // Transition to NEXT_ROTATION_KEY with TEST_ACTIVE_KEY as previous key and empty APP_BLIND_INDEX_KEY
        $transitionEncryptor = new Aes256GcmSecretEncryptor(self::NEXT_ROTATION_KEY, self::TEST_ACTIVE_KEY);
        $transitionBlindIndex = new HmacBlindIndexService(self::NEXT_ROTATION_KEY, self::TEST_ACTIVE_KEY, '');
        $participant = new PermitFieldSecretRotationParticipant(
            $connection,
            $transitionEncryptor,
            $transitionBlindIndex,
            '',
        );
        $rotationService = new SecretRotationService([$participant], $connection);

        // 1. Dry-run reports 2 rows to rotate and makes ZERO DB changes
        $dryReport = $rotationService->run(false);
        self::assertFalse($dryReport->executed);
        self::assertFalse($dryReport->hasErrors());
        self::assertSame(2, $dryReport->totalRecords());
        self::assertSame(2, $dryReport->totalWouldRotate());
        self::assertSame(0, $dryReport->totalRotated());
        self::assertSame($oldPermitCipher, $connection->fetchOne('SELECT first_name FROM permits WHERE id = :id', ['id' => $permit->getId()]));

        // 2. Execute rotates BOTH tables and updates blind indexes to the new key
        $execReport = $rotationService->run(true);
        self::assertTrue($execReport->executed);
        self::assertFalse($execReport->hasErrors());
        self::assertSame(2, $execReport->totalRotated());
        self::assertSame(0, $execReport->totalAlreadyCurrent());

        $newPermitCipher = $connection->fetchOne('SELECT first_name FROM permits WHERE id = :id', ['id' => $permit->getId()]);
        $newVerificationCipher = $connection->fetchOne('SELECT payload_encrypted FROM pending_permit_verifications WHERE id = :id', ['id' => $verification->getId()]);
        self::assertIsString($newPermitCipher);
        self::assertIsString($newVerificationCipher);
        self::assertNotSame($oldPermitCipher, $newPermitCipher);
        self::assertNotSame($oldVerificationCipher, $newVerificationCipher);

        // New key ALONE (without old key) decrypts cleanly AND matches new blind indexes!
        $newOnlyEncryptor = new Aes256GcmSecretEncryptor(self::NEXT_ROTATION_KEY);
        $newOnlyBlindIndex = new HmacBlindIndexService(self::NEXT_ROTATION_KEY, '', '');
        self::assertSame('Anna', $newOnlyEncryptor->decrypt($newPermitCipher));
        self::assertStringContainsString('rotate@example.test', $newOnlyEncryptor->decrypt($newVerificationCipher));

        $expectedNewPlateBi = $newOnlyBlindIndex->compute(PermitBlindIndexContext::LICENSE_PLATE, $plate->toNormalized());
        $expectedNewEmailBi = $newOnlyBlindIndex->compute(PermitBlindIndexContext::EMAIL, $email->toString());
        self::assertNotSame($oldPlateBi, $expectedNewPlateBi);
        self::assertSame($expectedNewPlateBi, $connection->fetchOne('SELECT license_plate_blind_index FROM permits WHERE id = :id', ['id' => $permit->getId()]));
        self::assertSame($expectedNewEmailBi, $connection->fetchOne('SELECT email_blind_index FROM permits WHERE id = :id', ['id' => $permit->getId()]));
        self::assertSame($expectedNewPlateBi, $connection->fetchOne('SELECT license_plate_blind_index FROM pending_permit_verifications WHERE id = :id', ['id' => $verification->getId()]));
        self::assertSame($expectedNewEmailBi, $connection->fetchOne('SELECT email_blind_index FROM pending_permit_verifications WHERE id = :id', ['id' => $verification->getId()]));

        // 3. Second execute is 100% idempotent (0 rotations, 2 already current)
        $secondReport = $rotationService->run(true);
        self::assertFalse($secondReport->hasErrors());
        self::assertSame(0, $secondReport->totalRotated());
        self::assertSame(2, $secondReport->totalAlreadyCurrent());
    }

    public function testCorruptedPermitRowAbortsDryRunWithZeroWrites(): void
    {
        /** @var PermitRepository $permitRepo */
        $permitRepo = static::getContainer()->get(PermitRepository::class);
        $tz = AppTimezone::default();
        $now = $this->clock->now();

        $goodPermit = new PermitEntity(
            id: Uuid::v4()->toRfc4122(),
            code: 'GOOD0001',
            lifecycleState: PermitLifecycleState::ACTIVE,
            paymentStatus: PermitPaymentStatus::FREE,
            templateKey: 'std_7',
            vehicleType: VehicleType::LKW,
            purpose: 'Lieferung',
            validFrom: new \DateTimeImmutable('2026-08-01', $tz),
            validUntil: new \DateTimeImmutable('2026-08-07', $tz),
            priceCents: 0,
            firstName: 'Guter',
            lastName: 'Eintrag',
            email: null,
            phone: null,
            company: 'Test GmbH',
            licensePlate: null,
            internalComment: null,
            plotNumber: '12',
            licensePlateBlindIndex: null,
            emailBlindIndex: null,
            now: $now,
        );
        $badPermit = new PermitEntity(
            id: Uuid::v4()->toRfc4122(),
            code: 'BAD00001',
            lifecycleState: PermitLifecycleState::ACTIVE,
            paymentStatus: PermitPaymentStatus::FREE,
            templateKey: 'std_7',
            vehicleType: VehicleType::LKW,
            purpose: 'Lieferung',
            validFrom: new \DateTimeImmutable('2026-08-01', $tz),
            validUntil: new \DateTimeImmutable('2026-08-07', $tz),
            priceCents: 0,
            firstName: 'Defekter',
            lastName: 'Eintrag',
            email: null,
            phone: null,
            company: 'Bad GmbH',
            licensePlate: null,
            internalComment: null,
            plotNumber: '13',
            licensePlateBlindIndex: null,
            emailBlindIndex: null,
            now: $now,
        );
        $permitRepo->save($goodPermit);
        $permitRepo->save($badPermit);

        $connection = $this->entityManager->getConnection();
        $goodCipherBefore = (string) $connection->fetchOne('SELECT first_name FROM permits WHERE id = :id', ['id' => $goodPermit->getId()]);
        $connection->update('permits', ['first_name' => 'v2:deadbeef:corrupted-payload'], ['id' => $badPermit->getId()]);

        $transitionEncryptor = new Aes256GcmSecretEncryptor(self::NEXT_ROTATION_KEY, self::TEST_ACTIVE_KEY);
        $transitionBlindIndex = new HmacBlindIndexService(self::NEXT_ROTATION_KEY, self::TEST_ACTIVE_KEY, '');
        $participant = new PermitFieldSecretRotationParticipant(
            $connection,
            $transitionEncryptor,
            $transitionBlindIndex,
            '',
        );
        $rotationService = new SecretRotationService([$participant], $connection);

        $report = $rotationService->run(true);
        self::assertFalse($report->executed);
        self::assertTrue($report->hasErrors());
        self::assertSame(0, $report->totalRotated());
        self::assertSame($goodCipherBefore, $connection->fetchOne('SELECT first_name FROM permits WHERE id = :id', ['id' => $goodPermit->getId()]));
    }

    public function testRotationParticipantIsAutoTaggedInCliCommand(): void
    {
        $kernel = static::$kernel;
        self::assertNotNull($kernel);
        $application = new Application($kernel);
        $tester = new CommandTester($application->find('app:security:rotate-encryption-key'));

        self::assertSame(Command::SUCCESS, $tester->execute([]));
        self::assertStringContainsString(PermitFieldSecretRotationParticipant::PARTICIPANT_NAME, $tester->getDisplay());
    }
}
