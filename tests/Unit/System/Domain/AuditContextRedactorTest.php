<?php

declare(strict_types=1);

namespace App\Tests\Unit\System\Domain;

use App\Contracts\Audit\AuditActorType;
use App\System\Domain\AuditContextRedactor;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class AuditContextRedactorTest extends TestCase
{
    #[DataProvider('sensitiveKeysProvider')]
    public function testRedactsSensitiveKeysCaseInsensitively(string $key): void
    {
        self::assertTrue(AuditContextRedactor::isSensitiveKey($key));

        $result = AuditContextRedactor::redact([
            $key => 'super-sensitive-value',
            'safe_field' => 'visible',
        ]);

        self::assertSame(AuditContextRedactor::REDACTED_PLACEHOLDER, $result[$key]);
        self::assertSame('visible', $result['safe_field']);
    }

    /**
     * @return iterable<string, array{0: string}>
     */
    public static function sensitiveKeysProvider(): iterable
    {
        foreach ([
            'password',
            'new_password',
            'PASSWORD_CONFIRM',
            'pass',
            'userPassphrase',
            'secret',
            'totp_secret_encrypted',
            'token',
            'csrf_Token',
            'totp',
            'totpCode',
            'recovery',
            'recoveryCodes',
            'credential',
            'credentialRecord',
            'private_key',
            'PRIVATE_KEY_PEM',
            'authorization',
            'AuthorizationHeader',
            'cookie',
            'session_cookie',
            'hash',
            'password_hash',
            'api_key',
            'encryption_key',
        ] as $key) {
            yield $key => [$key];
        }
    }

    public function testAllowsNonSensitiveKeysAndRecursivelyRedactsNestedStructures(): void
    {
        self::assertFalse(AuditContextRedactor::isSensitiveKey('username'));
        self::assertFalse(AuditContextRedactor::isSensitiveKey('role_id'));
        self::assertFalse(AuditContextRedactor::isSensitiveKey('label'));

        $result = AuditContextRedactor::redact([
            'username' => 'sachbearbeiter',
            'nested' => [
                'safe' => 42,
                'flag' => true,
                'ratio' => 1.5,
                'empty' => null,
                'user_password' => 'Secret123!',
                'deep' => [
                    'csrf_token' => 'tok-123',
                    'label' => 'YubiKey',
                ],
            ],
        ]);

        self::assertSame('sachbearbeiter', $result['username']);
        self::assertIsArray($result['nested']);
        self::assertSame(42, $result['nested']['safe']);
        self::assertTrue($result['nested']['flag']);
        self::assertSame(1.5, $result['nested']['ratio']);
        self::assertNull($result['nested']['empty']);
        self::assertSame(AuditContextRedactor::REDACTED_PLACEHOLDER, $result['nested']['user_password']);
        self::assertIsArray($result['nested']['deep']);
        self::assertSame(AuditContextRedactor::REDACTED_PLACEHOLDER, $result['nested']['deep']['csrf_token']);
        self::assertSame('YubiKey', $result['nested']['deep']['label']);
    }

    public function testHandlesEnumsDatesStringablesNonFiniteFloatsAndUnserializableObjects(): void
    {
        $stringable = new class implements \Stringable {
            public function __toString(): string
            {
                return 'stringable-value';
            }
        };
        $date = new \DateTimeImmutable('2027-01-02T10:20:30+00:00');

        $result = AuditContextRedactor::redact([
            'actor_type' => AuditActorType::STAFF,
            'at' => $date,
            'stringable' => $stringable,
            'nan_value' => NAN,
            'inf_value' => INF,
            'opaque' => new \stdClass(),
            'list' => ['a', 'b'],
        ]);

        self::assertSame('staff', $result['actor_type']);
        self::assertSame('2027-01-02T10:20:30+00:00', $result['at']);
        self::assertSame('stringable-value', $result['stringable']);
        self::assertNull($result['nan_value']);
        self::assertNull($result['inf_value']);
        self::assertSame(AuditContextRedactor::UNSERIALIZABLE_PLACEHOLDER, $result['opaque']);
        self::assertSame(['a', 'b'], $result['list']);
    }

    public function testTruncatesLongStringsAtExactBoundary(): void
    {
        $exact = str_repeat('a', AuditContextRedactor::MAX_STRING_LENGTH);
        $over = str_repeat('b', AuditContextRedactor::MAX_STRING_LENGTH + 1);

        $result = AuditContextRedactor::redact([
            'exact' => $exact,
            'over' => $over,
        ]);

        self::assertSame($exact, $result['exact']);
        self::assertSame(str_repeat('b', AuditContextRedactor::MAX_STRING_LENGTH).'...', $result['over']);
    }

    public function testEnforcesMaxDepthLimit(): void
    {
        // Build nested array of depth MAX_DEPTH + 2.
        $deep = ['leaf' => 'ok'];
        for ($i = 0; $i <= AuditContextRedactor::MAX_DEPTH; ++$i) {
            $deep = ['level' => $deep];
        }

        $result = AuditContextRedactor::redact($deep);

        $cursor = $result;
        for ($i = 0; $i < AuditContextRedactor::MAX_DEPTH; ++$i) {
            self::assertIsArray($cursor);
            $cursor = $cursor['level'];
        }

        self::assertIsArray($cursor);
        self::assertSame(AuditContextRedactor::MAX_DEPTH_PLACEHOLDER, $cursor['level']);
    }

    public function testEnforcesMaxItemsPerLevel(): void
    {
        $exactItems = [];
        for ($i = 1; $i <= AuditContextRedactor::MAX_ITEMS_PER_LEVEL; ++$i) {
            $exactItems['k'.$i] = $i;
        }
        $exactResult = AuditContextRedactor::redact($exactItems);
        self::assertCount(AuditContextRedactor::MAX_ITEMS_PER_LEVEL, $exactResult);
        self::assertArrayNotHasKey('_truncated_items', $exactResult);

        $tooMany = $exactItems;
        $tooMany['extra_1'] = 'x';
        $tooMany['extra_2'] = 'y';
        $truncatedResult = AuditContextRedactor::redact($tooMany);
        self::assertCount(AuditContextRedactor::MAX_ITEMS_PER_LEVEL + 1, $truncatedResult);
        self::assertSame(2, $truncatedResult['_truncated_items']);
        self::assertArrayNotHasKey('extra_1', $truncatedResult);
    }
}
