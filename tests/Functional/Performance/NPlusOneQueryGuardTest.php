<?php

declare(strict_types=1);

namespace App\Tests\Functional\Performance;

use App\Contracts\Audit\AuditActor;
use App\Contracts\Audit\AuditEntry;
use App\Contracts\Audit\AuditLoggerInterface;
use App\Contracts\Crypto\BlindIndexInterface;
use App\Identity\Domain\PermissionCatalog;
use App\Identity\Domain\Username;
use App\Identity\Infrastructure\Persistence\Entity\RoleEntity;
use App\Identity\Infrastructure\Persistence\Entity\UserEntity;
use App\Identity\Infrastructure\Security\SecurityUser;
use App\Permit\Domain\PermitBlindIndexContext;
use App\Permit\Domain\PermitLifecycleState;
use App\Permit\Domain\PermitPaymentStatus;
use App\Permit\Domain\VehicleType;
use App\Permit\Infrastructure\Persistence\Entity\HistoryAccessTokenEntity;
use App\Permit\Infrastructure\Persistence\Entity\PermitEntity;
use App\SharedKernel\Domain\EmailAddress;
use App\SharedKernel\Domain\LicensePlate;
use App\SharedKernel\Domain\PlotNumber;
use App\SharedKernel\Domain\Time\AppTimezone;
use App\SharedKernel\Domain\VoucherCode;
use App\System\Domain\EmailTemplateCatalog;
use App\System\Infrastructure\Persistence\Entity\EmailTemplateEntity;
use App\Tests\Functional\DatabaseWebTestCase;
use App\Tests\Support\Doctrine\SqlQueryCounter;
use App\Voucher\Domain\VoucherDiscountType;
use App\Voucher\Infrastructure\Persistence\Entity\VoucherEntity;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Uid\Uuid;

final class NPlusOneQueryGuardTest extends DatabaseWebTestCase
{
    public function testCorePublicEndpointsStayWithinStrictSqlQueryBudget(): void
    {
        $this->client->disableReboot();

        /** @var SqlQueryCounter $counter */
        $counter = static::getContainer()->get(SqlQueryCounter::class);

        // Verify middleware hooks into DBAL and records real queries deterministically.
        $counter->start();
        $this->entityManager->getConnection()->executeQuery('SELECT 1')->fetchOne();
        $counter->stop();
        self::assertSame(1, $counter->getCount());
        self::assertCount(1, $counter->getQueries());

        // Measure /login query budget.
        $counter->start();
        $this->client->request('GET', '/login');
        $counter->stop();
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        $loginQueriesFirst = $counter->getCount();
        self::assertLessThanOrEqual(5, $loginQueriesFirst);

        $counter->start();
        $this->client->request('GET', '/login');
        $counter->stop();
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        self::assertSame($loginQueriesFirst, $counter->getCount());

        // Measure /health query budget.
        $counter->start();
        $this->client->request('GET', '/health');
        $counter->stop();
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        self::assertLessThanOrEqual(2, $counter->getCount());
    }

    public function testIdentityAdminViewsHaveZeroNPlusOneScalingDelta(): void
    {
        $now = $this->clock->now();
        $roles = [];
        foreach (PermissionCatalog::defaultRoles() as $roleData) {
            $role = new RoleEntity(
                id: $roleData['id'],
                name: $roleData['name'],
                description: $roleData['description'],
                permissions: $roleData['permissions'],
                isSystem: $roleData['isSystem'],
                now: $now,
            );
            $this->entityManager->persist($role);
            $roles[$role->getId()] = $role;
        }

        $admin = $this->makeUser('nplus-admin', $roles[PermissionCatalog::ROLE_ADMIN_ID], true, 'NPlusAdminPass123!');
        $user2 = $this->makeUser('nplus-user-2', $roles[PermissionCatalog::ROLE_INSPECTOR_ID], false);
        $this->entityManager->persist($admin);
        $this->entityManager->persist($user2);
        $this->entityManager->flush();

        $adminTotpSecret = $this->enableTotpForUser($admin);
        $this->loginUserWithMfa('nplus-admin', 'NPlusAdminPass123!', $adminTotpSecret);
        $this->client->disableReboot();

        /** @var SqlQueryCounter $counter */
        $counter = static::getContainer()->get(SqlQueryCounter::class);

        // Baseline with 2 users and 4 roles.
        $counter->start();
        $this->client->request('GET', '/dashboard');
        $counter->stop();
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        self::assertLessThanOrEqual(6, $counter->getCount());

        $counter->start();
        $this->client->request('GET', '/profile');
        $counter->stop();
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        self::assertLessThanOrEqual(4, $counter->getCount());

        $counter->start();
        $this->client->request('GET', '/users');
        $counter->stop();
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        $usersQueriesWith2 = $counter->getCount();
        self::assertLessThanOrEqual(6, $usersQueriesWith2);

        $counter->start();
        $this->client->request('GET', '/roles');
        $counter->stop();
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        $rolesQueriesWith4 = $counter->getCount();
        self::assertLessThanOrEqual(4, $rolesQueriesWith4);

        // Scale to 8 users and 10 roles -> query count delta MUST be 0!
        for ($i = 1; $i <= 6; ++$i) {
            $extraRole = new RoleEntity(
                id: sprintf('role_extra_%02d', $i),
                name: sprintf('Zusatzrolle %d', $i),
                description: 'N+1 Guard Testrolle',
                permissions: ['admin.access', 'permits.view'],
                isSystem: false,
                now: $now,
            );
            $this->entityManager->persist($extraRole);

            $extraUser = $this->makeUser(sprintf('nplus-extra-%d', $i), $extraRole, false);
            $this->entityManager->persist($extraUser);
        }
        $this->entityManager->flush();
        $this->entityManager->clear();

        $counter->start();
        $this->client->request('GET', '/users');
        $counter->stop();
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        self::assertSame(
            $usersQueriesWith2,
            $counter->getCount(),
            'Expected delta === 0 SQL queries on /users when scaling from 2 to 8 users.',
        );

        $counter->start();
        $this->client->request('GET', '/roles');
        $counter->stop();
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        self::assertSame(
            $rolesQueriesWith4,
            $counter->getCount(),
            'Expected delta === 0 SQL queries on /roles when scaling from 4 to 10 roles.',
        );

        /** @var AuditLoggerInterface $auditLogger */
        $auditLogger = static::getContainer()->get(AuditLoggerInterface::class);
        for ($i = 1; $i <= 2; ++$i) {
            $auditLogger->log(new AuditEntry(
                action: 'user.updated',
                actor: AuditActor::staff(
                    userId: $user2->getId(),
                    username: $user2->getUsername(),
                    roleId: $roles[PermissionCatalog::ROLE_INSPECTOR_ID]->getId(),
                    roleName: $roles[PermissionCatalog::ROLE_INSPECTOR_ID]->getName(),
                    isSuperadmin: false,
                ),
                targetType: 'user',
                targetId: 'target-'.$i,
                context: ['step' => $i],
                ipAddress: '127.0.0.1',
            ));
        }

        $counter->start();
        $this->client->request('GET', '/system/audit-log');
        $counter->stop();
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        $auditQueriesWith2 = $counter->getCount();
        self::assertLessThanOrEqual(8, $auditQueriesWith2);

        // Scale to 8 audit entries -> query count delta MUST be 0!
        for ($i = 3; $i <= 8; ++$i) {
            $auditLogger->log(new AuditEntry(
                action: 'user.updated',
                actor: AuditActor::staff(
                    userId: $user2->getId(),
                    username: $user2->getUsername(),
                    roleId: $roles[PermissionCatalog::ROLE_INSPECTOR_ID]->getId(),
                    roleName: $roles[PermissionCatalog::ROLE_INSPECTOR_ID]->getName(),
                    isSuperadmin: false,
                ),
                targetType: 'user',
                targetId: 'target-'.$i,
                context: ['step' => $i],
                ipAddress: '127.0.0.1',
            ));
        }

        $counter->start();
        $this->client->request('GET', '/system/audit-log');
        $counter->stop();
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        self::assertSame(
            $auditQueriesWith2,
            $counter->getCount(),
            'Expected delta === 0 SQL queries on /system/audit-log when scaling from 2 to 8 entries.',
        );

        // Permit list (/permits) & quick lookup (POST /permits/lookup) scaling guard: 2 vs. 8 permits -> delta === 0!
        /** @var BlindIndexInterface $blindIndex */
        $blindIndex = static::getContainer()->get(BlindIndexInterface::class);
        for ($i = 1; $i <= 2; ++$i) {
            $this->entityManager->persist($this->makePermit($i, $blindIndex));
        }
        $this->entityManager->flush();
        $this->entityManager->clear();

        $counter->start();
        $this->client->request('GET', '/permits');
        $counter->stop();
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        $permitsQueriesWith2 = $counter->getCount();
        self::assertLessThanOrEqual(6, $permitsQueriesWith2);

        $lookupFormCrawler = $this->client->request('GET', '/permits/lookup');
        $lookupCsrf = (string) $lookupFormCrawler->filter('form[data-permit-lookup-form] input[name="_token"]')->attr('value');

        $counter->start();
        $this->client->request('POST', '/permits/lookup', [
            '_token' => $lookupCsrf,
            'mode' => 'plot',
            'query' => '42',
        ]);
        $counter->stop();
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        $lookupQueriesWith2 = $counter->getCount();
        self::assertLessThanOrEqual(5, $lookupQueriesWith2);

        // Scale from 2 to 8 permits on plot 42 -> delta MUST be 0 on both /permits and POST /permits/lookup!
        for ($i = 3; $i <= 8; ++$i) {
            $this->entityManager->persist($this->makePermit($i, $blindIndex));
        }
        $this->entityManager->flush();
        $this->entityManager->clear();

        $counter->start();
        $this->client->request('GET', '/permits');
        $counter->stop();
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        self::assertSame(
            $permitsQueriesWith2,
            $counter->getCount(),
            'Expected delta === 0 SQL queries on /permits when scaling from 2 to 8 permits.',
        );

        $counter->start();
        $this->client->request('POST', '/permits/lookup', [
            '_token' => $lookupCsrf,
            'mode' => 'plot',
            'query' => '42',
        ]);
        $counter->stop();
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        self::assertSame(
            $lookupQueriesWith2,
            $counter->getCount(),
            'Expected delta === 0 SQL queries on POST /permits/lookup when scaling from 2 to 8 permits.',
        );

        // Voucher list (/vouchers) scaling guard: 2 vs. 8 vouchers -> delta === 0!
        for ($i = 1; $i <= 2; ++$i) {
            $this->entityManager->persist($this->makeVoucher($i));
        }
        $this->entityManager->flush();
        $this->entityManager->clear();

        $counter->start();
        $this->client->request('GET', '/vouchers');
        $counter->stop();
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        $vouchersQueriesWith2 = $counter->getCount();
        self::assertLessThanOrEqual(5, $vouchersQueriesWith2);

        for ($i = 3; $i <= 8; ++$i) {
            $this->entityManager->persist($this->makeVoucher($i));
        }
        $this->entityManager->flush();
        $this->entityManager->clear();

        $counter->start();
        $this->client->request('GET', '/vouchers');
        $counter->stop();
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        self::assertSame(
            $vouchersQueriesWith2,
            $counter->getCount(),
            'Expected delta === 0 SQL queries on /vouchers when scaling from 2 to 8 vouchers.',
        );

        // Finance overview (/finance) scaling guard: 8 vs. 14 permits (with paid_at populated) -> delta === 0!
        $counter->start();
        $this->client->request('GET', '/finance?year=2026&status=all');
        $counter->stop();
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        $financeQueriesBaseline = $counter->getCount();
        self::assertLessThanOrEqual(8, $financeQueriesBaseline);

        for ($i = 9; $i <= 14; ++$i) {
            $extraPermit = $this->makePermit($i, $blindIndex);
            $extraPermit->markPaid($this->clock->now());
            $this->entityManager->persist($extraPermit);
        }
        $this->entityManager->flush();
        $this->entityManager->clear();

        $counter->start();
        $this->client->request('GET', '/finance?year=2026&status=all');
        $counter->stop();
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        self::assertSame(
            $financeQueriesBaseline,
            $counter->getCount(),
            'Expected delta === 0 SQL queries on /finance when scaling permits.',
        );

        // Email templates overview (/system/email-templates) scaling guard: 0 overrides vs 4 overrides -> delta === 0!
        $counter->start();
        $this->client->request('GET', '/system/email-templates');
        $counter->stop();
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        $emailTemplatesBaseline = $counter->getCount();
        self::assertLessThanOrEqual(4, $emailTemplatesBaseline);

        $templateCatalog = new EmailTemplateCatalog();
        foreach ($templateCatalog->all() as $definition) {
            $this->entityManager->persist(new EmailTemplateEntity(
                templateKey: $definition->key,
                subjectTemplate: $definition->defaultSubject,
                bodyTemplate: $definition->defaultBody,
                updatedByUserId: null,
                updatedAt: $this->clock->now(),
            ));
        }
        $this->entityManager->flush();
        $this->entityManager->clear();

        $counter->start();
        $this->client->request('GET', '/system/email-templates');
        $counter->stop();
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        self::assertSame(
            $emailTemplatesBaseline,
            $counter->getCount(),
            'Expected delta === 0 SQL queries on /system/email-templates when scaling DB overrides.',
        );
    }

    public function testHistoryOverviewHasZeroNPlusOneScalingDelta(): void
    {
        $now = $this->clock->now();
        /** @var BlindIndexInterface $blindIndex */
        $blindIndex = static::getContainer()->get(BlindIndexInterface::class);
        $applicantEmail = EmailAddress::fromString('history.nplus@example.test');
        $emailBlindIndex = $blindIndex->compute(PermitBlindIndexContext::EMAIL, $applicantEmail->toString());

        for ($i = 1; $i <= 2; ++$i) {
            $this->entityManager->persist($this->makeHistoryPermit($i, $applicantEmail, $emailBlindIndex, $blindIndex));
        }

        $rawToken = bin2hex(random_bytes(32));
        $this->entityManager->persist(new HistoryAccessTokenEntity(
            id: Uuid::v4()->toRfc4122(),
            tokenHash: hash('sha256', $rawToken),
            emailBlindIndex: $emailBlindIndex,
            expiresAt: $now->modify('+30 minutes'),
            now: $now,
        ));
        $this->entityManager->flush();
        $this->entityManager->clear();

        // Grant history session via magic-link consumption.
        $this->client->request('GET', '/history/access?token='.$rawToken);
        self::assertSame(303, $this->client->getResponse()->getStatusCode());
        self::assertSame('/history/overview', $this->client->getResponse()->headers->get('Location'));

        $this->client->disableReboot();

        /** @var SqlQueryCounter $counter */
        $counter = static::getContainer()->get(SqlQueryCounter::class);

        $counter->start();
        $this->client->request('GET', '/history/overview');
        $counter->stop();
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        $historyQueriesWith2 = $counter->getCount();
        self::assertLessThanOrEqual(3, $historyQueriesWith2);

        // Scale from 2 to 8 permits for the same applicant -> delta MUST be 0!
        for ($i = 3; $i <= 8; ++$i) {
            $this->entityManager->persist($this->makeHistoryPermit($i, $applicantEmail, $emailBlindIndex, $blindIndex));
        }
        $this->entityManager->flush();
        $this->entityManager->clear();

        $counter->start();
        $this->client->request('GET', '/history/overview');
        $counter->stop();
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        self::assertSame(
            $historyQueriesWith2,
            $counter->getCount(),
            'Expected delta === 0 SQL queries on /history/overview when scaling from 2 to 8 permits.',
        );
    }

    private function makeHistoryPermit(
        int $index,
        EmailAddress $email,
        string $emailBlindIndex,
        BlindIndexInterface $blindIndex,
    ): PermitEntity {
        $tz = AppTimezone::default();
        $plate = LicensePlate::fromString(sprintf('B-NH %d', 200 + $index));
        $plot = PlotNumber::fromString('77');

        return new PermitEntity(
            id: Uuid::v4()->toRfc4122(),
            code: sprintf('NP4B%04d', $index),
            lifecycleState: PermitLifecycleState::ACTIVE,
            paymentStatus: $index % 2 === 0 ? PermitPaymentStatus::UNPAID : PermitPaymentStatus::PAID,
            templateKey: 'std_7',
            vehicleType: VehicleType::PKW,
            purpose: 'Lieferung',
            validFrom: new \DateTimeImmutable('2026-07-10', $tz),
            validUntil: new \DateTimeImmutable('2026-07-20', $tz),
            priceCents: 300,
            firstName: 'NPlus',
            lastName: 'History'.$index,
            email: $email->toString(),
            phone: null,
            company: null,
            licensePlate: $plate->toDisplay(),
            internalComment: null,
            plotNumber: $plot->toNormalized(),
            licensePlateBlindIndex: $blindIndex->compute(PermitBlindIndexContext::LICENSE_PLATE, $plate->toNormalized()),
            emailBlindIndex: $emailBlindIndex,
            now: $this->clock->now(),
        );
    }

    private function makeVoucher(int $index): VoucherEntity
    {
        return new VoucherEntity(
            id: Uuid::v4()->toRfc4122(),
            code: VoucherCode::fromString(sprintf('NP4A-%04d', $index)),
            discountType: VoucherDiscountType::PERCENT,
            discountValue: 25,
            maxUses: 10,
            validFrom: null,
            validUntil: null,
            allowedTemplateKey: null,
            isActive: true,
            note: 'N+1 Guard Voucher '.$index,
            createdByUserId: null,
            now: $this->clock->now(),
        );
    }

    private function makePermit(int $index, BlindIndexInterface $blindIndex): PermitEntity
    {
        $tz = AppTimezone::default();
        $plate = LicensePlate::fromString(sprintf('B-NP %d', 100 + $index));
        $plot = PlotNumber::fromString('42');

        return new PermitEntity(
            id: Uuid::v4()->toRfc4122(),
            code: sprintf('NP3C%04d', $index),
            lifecycleState: PermitLifecycleState::ACTIVE,
            paymentStatus: PermitPaymentStatus::PAID,
            templateKey: 'std_7',
            vehicleType: VehicleType::PKW,
            purpose: 'Lieferung',
            validFrom: new \DateTimeImmutable('2026-07-10', $tz),
            validUntil: new \DateTimeImmutable('2026-07-20', $tz),
            priceCents: 300,
            firstName: 'NPlus',
            lastName: 'Permit'.$index,
            email: null,
            phone: null,
            company: null,
            licensePlate: $plate->toDisplay(),
            internalComment: null,
            plotNumber: $plot->toNormalized(),
            licensePlateBlindIndex: $blindIndex->compute(PermitBlindIndexContext::LICENSE_PLATE, $plate->toNormalized()),
            emailBlindIndex: null,
            now: $this->clock->now(),
        );
    }

    private function makeUser(
        string $username,
        RoleEntity $role,
        bool $isSuperadmin,
        ?string $plainPassword = null,
    ): UserEntity {
        $user = new UserEntity(
            id: Uuid::v4()->toRfc4122(),
            username: $username,
            usernameNormalized: Username::normalize($username),
            email: $username.'@example.test',
            passwordHash: '$2y$04$abcdefghijklmnopqrstuuABCDEFGHIJKLMNOPQRSTUVWXYZ01234',
            role: $role,
            directPermissions: [],
            isSuperadmin: $isSuperadmin,
            isActive: true,
            mustChangePassword: false,
            now: $this->clock->now(),
        );

        if ($plainPassword !== null) {
            /** @var UserPasswordHasherInterface $hasher */
            $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
            $hashed = $hasher->hashPassword(SecurityUser::fromEntity($user), $plainPassword);
            $user->changePasswordHash($hashed, false, $this->clock->now());
        }

        return $user;
    }
}
