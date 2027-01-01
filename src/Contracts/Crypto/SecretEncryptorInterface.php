<?php

declare(strict_types=1);

namespace App\Contracts\Crypto;

interface SecretEncryptorInterface
{
    public function encrypt(string $plaintext): string;

    public function decrypt(string $ciphertext): string;

    public function isValidCiphertext(string $value): bool;

    public function needsReencryption(string $ciphertext): bool;
}
