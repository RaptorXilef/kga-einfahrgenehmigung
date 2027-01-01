<?php

declare(strict_types=1);

namespace App\Tests\Unit\SharedKernel\Infrastructure\Crypto;

use App\Contracts\Crypto\CryptoException;
use App\SharedKernel\Domain\Attribute\EncryptedField;
use App\SharedKernel\Infrastructure\Crypto\Aes256GcmSecretEncryptor;
use App\SharedKernel\Infrastructure\Crypto\DoctrineFieldEncryptionListener;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\OnClearEventArgs;
use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\Event\PostFlushEventArgs;
use Doctrine\ORM\Event\PostLoadEventArgs;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\UnitOfWork;
use PHPUnit\Framework\TestCase;

final class DoctrineFieldEncryptionListenerTest extends TestCase
{
    private const string HEX_KEY = '000102030405060708090a0b0c0d0e0f101112131415161718191a1b1c1d1e1f';

    public function testOnFlushEncryptsUnconditionallyIncludingPrefixedPlaintextsAndPostFlushRestores(): void
    {
        $encryptor = new Aes256GcmSecretEncryptor(self::HEX_KEY);
        $listener = new DoctrineFieldEncryptionListener($encryptor);

        $insertEntity = new class('v1: hallo welt', 'v2:01234567:fake', 'public-note') {
            public function __construct(
                #[EncryptedField]
                public string $primarySecret,
                #[EncryptedField]
                public ?string $optionalSecret,
                public string $unencryptedNote,
            ) {
            }
        };

        $updateEntity = new class('BAR-AB 123', null, 'unchanged') {
            public function __construct(
                #[EncryptedField]
                public string $primarySecret,
                #[EncryptedField]
                public ?string $optionalSecret,
                public string $unencryptedNote,
            ) {
            }
        };

        $plainEntity = new class('no-encrypted-fields') {
            public function __construct(public string $label)
            {
            }
        };

        $uow = $this->createMock(UnitOfWork::class);
        $uow->method('getScheduledEntityInsertions')->willReturn([$insertEntity, $plainEntity]);
        $uow->method('getScheduledEntityUpdates')->willReturn([$updateEntity]);
        $uow->expects(self::exactly(2))->method('recomputeSingleEntityChangeSet');

        $em = $this->createStub(EntityManagerInterface::class);
        $em->method('getUnitOfWork')->willReturn($uow);
        $em->method('getClassMetadata')->willReturnCallback(
            fn (string $class): ClassMetadata => $this->createStub(ClassMetadata::class),
        );

        $listener->onFlush(new OnFlushEventArgs($em));

        // During flush, encrypted fields contain fresh v2 ciphertexts (zero prefix bypass!).
        self::assertNotSame('v1: hallo welt', $insertEntity->primarySecret);
        self::assertTrue($encryptor->isValidCiphertext($insertEntity->primarySecret));
        self::assertSame('v1: hallo welt', $encryptor->decrypt($insertEntity->primarySecret));

        self::assertIsString($insertEntity->optionalSecret);
        self::assertNotSame('v2:01234567:fake', $insertEntity->optionalSecret);
        self::assertSame('v2:01234567:fake', $encryptor->decrypt($insertEntity->optionalSecret));
        self::assertSame('public-note', $insertEntity->unencryptedNote);

        self::assertNotSame('BAR-AB 123', $updateEntity->primarySecret);
        self::assertSame('BAR-AB 123', $encryptor->decrypt($updateEntity->primarySecret));
        self::assertNull($updateEntity->optionalSecret);

        // postFlush restores exact plaintexts back onto in-memory entities.
        $listener->postFlush(new PostFlushEventArgs($em));
        self::assertSame('v1: hallo welt', $insertEntity->primarySecret);
        self::assertSame('v2:01234567:fake', $insertEntity->optionalSecret);
        self::assertSame('BAR-AB 123', $updateEntity->primarySecret);
        self::assertNull($updateEntity->optionalSecret);

        // A second flush in the same request encrypts the restored plaintext (NO double-encryption!).
        $uow2 = $this->createMock(UnitOfWork::class);
        $uow2->method('getScheduledEntityInsertions')->willReturn([]);
        $uow2->method('getScheduledEntityUpdates')->willReturn([$insertEntity]);
        $uow2->expects(self::once())->method('recomputeSingleEntityChangeSet');

        $em2 = $this->createStub(EntityManagerInterface::class);
        $em2->method('getUnitOfWork')->willReturn($uow2);
        $em2->method('getClassMetadata')->willReturn($this->createStub(ClassMetadata::class));

        $listener->onFlush(new OnFlushEventArgs($em2));
        self::assertSame('v1: hallo welt', $encryptor->decrypt($insertEntity->primarySecret));
        self::assertSame('v2:01234567:fake', $encryptor->decrypt($insertEntity->optionalSecret));

        $listener->postFlush(new PostFlushEventArgs($em2));
        self::assertSame('v1: hallo welt', $insertEntity->primarySecret);
    }

    public function testPostLoadDecryptsEncryptedFieldsAndFailsClosedOnTamperedValue(): void
    {
        $encryptor = new Aes256GcmSecretEncryptor(self::HEX_KEY);
        $listener = new DoctrineFieldEncryptionListener($encryptor);
        $em = $this->createStub(EntityManagerInterface::class);

        $entity = new class($encryptor->encrypt('B-AB 123E'), null, 'plain') {
            public function __construct(
                #[EncryptedField]
                public string $plate,
                #[EncryptedField]
                public ?string $email,
                public string $note,
            ) {
            }
        };

        $listener->postLoad(new PostLoadEventArgs($entity, $em));

        self::assertSame('B-AB 123E', $entity->plate);
        self::assertNull($entity->email);
        self::assertSame('plain', $entity->note);

        $tamperedEntity = new class('v2:01234567:not-valid-ciphertext') {
            public function __construct(
                #[EncryptedField]
                public string $plate,
            ) {
            }
        };

        $this->expectException(CryptoException::class);
        $listener->postLoad(new PostLoadEventArgs($tamperedEntity, $em));
    }

    public function testOnClearAndResetDiscardPendingPlaintexts(): void
    {
        $encryptor = new Aes256GcmSecretEncryptor(self::HEX_KEY);
        $listener = new DoctrineFieldEncryptionListener($encryptor);

        $entity = new class('secret-value') {
            public function __construct(
                #[EncryptedField]
                public string $secret,
            ) {
            }
        };

        $uow = $this->createStub(UnitOfWork::class);
        $uow->method('getScheduledEntityInsertions')->willReturn([$entity]);
        $uow->method('getScheduledEntityUpdates')->willReturn([]);

        $em = $this->createStub(EntityManagerInterface::class);
        $em->method('getUnitOfWork')->willReturn($uow);
        $em->method('getClassMetadata')->willReturn($this->createStub(ClassMetadata::class));

        $listener->onFlush(new OnFlushEventArgs($em));
        $encryptedSnapshot = $entity->secret;
        self::assertNotSame('secret-value', $encryptedSnapshot);

        $listener->onClear(new OnClearEventArgs($em));
        $listener->postFlush(new PostFlushEventArgs($em));
        self::assertSame($encryptedSnapshot, $entity->secret);

        $entity->secret = 'another-secret';
        $listener->onFlush(new OnFlushEventArgs($em));
        $secondSnapshot = $entity->secret;
        $listener->reset();
        $listener->postFlush(new PostFlushEventArgs($em));
        self::assertSame($secondSnapshot, $entity->secret);
    }
}
