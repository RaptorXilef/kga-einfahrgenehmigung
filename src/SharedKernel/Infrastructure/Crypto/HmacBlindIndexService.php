<?php

declare(strict_types=1);

namespace App\SharedKernel\Infrastructure\Crypto;

use App\Contracts\Crypto\BlindIndexInterface;
use App\Contracts\Crypto\CryptoException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final class HmacBlindIndexService implements BlindIndexInterface
{
    private const string HKDF_INFO = 'kga-blind-index-v1';

    /** @var array{active: string, all: non-empty-list<string>}|null */
    private ?array $subkeys = null;

    public function __construct(
        #[Autowire(param: 'app.encryption_key')]
        private readonly string $rawEncryptionKey,
        #[Autowire(param: 'app.encryption_previous_keys')]
        private readonly string $rawPreviousEncryptionKeys = '',
        #[Autowire(param: 'app.blind_index_key')]
        private readonly string $rawBlindIndexKey = '',
    ) {
    }

    public function compute(string $context, string $normalizedValue): string
    {
        $activeSubkey = $this->resolveSubkeys()['active'];

        return hash_hmac('sha256', $this->buildScopedMessage($context, $normalizedValue), $activeSubkey);
    }

    /**
     * @return list<string>
     */
    public function computeAllForLookup(string $context, string $normalizedValue): array
    {
        $allSubkeys = $this->resolveSubkeys()['all'];

        $message = $this->buildScopedMessage($context, $normalizedValue);
        $hashes = [];
        foreach ($allSubkeys as $subkey) {
            $hash = hash_hmac('sha256', $message, $subkey);
            if (!in_array($hash, $hashes, true)) {
                $hashes[] = $hash;
            }
        }

        return $hashes;
    }

    public function matches(string $context, string $normalizedValue, string $storedHash): bool
    {
        foreach ($this->computeAllForLookup($context, $normalizedValue) as $candidate) {
            if (hash_equals($candidate, $storedHash)) {
                return true;
            }
        }

        return false;
    }

    private function buildScopedMessage(string $context, string $normalizedValue): string
    {
        $trimmedContext = trim($context);
        if ($trimmedContext === '') {
            throw new CryptoException('Blind-Index-Kontext darf nicht leer sein.');
        }

        return sprintf('%d:%s%s%s', strlen($trimmedContext), $trimmedContext, "\0", $normalizedValue);
    }

    /**
     * @return array{active: string, all: non-empty-list<string>}
     */
    private function resolveSubkeys(): array
    {
        if ($this->subkeys !== null) {
            return $this->subkeys;
        }

        if (trim($this->rawBlindIndexKey) !== '') {
            $activeSubkey = EncryptionKeyParser::parseSingleKey($this->rawBlindIndexKey, 'APP_BLIND_INDEX_KEY');
        } else {
            $masterKey = EncryptionKeyParser::parseSingleKey($this->rawEncryptionKey, 'APP_ENCRYPTION_KEY');
            $activeSubkey = hash_hkdf('sha256', $masterKey, EncryptionKeyParser::KEY_LENGTH, self::HKDF_INFO);
        }

        $subkeys = [$activeSubkey];
        foreach (EncryptionKeyParser::parseOptionalKeyList($this->rawPreviousEncryptionKeys, 'APP_ENCRYPTION_PREVIOUS_KEYS') as $previousMasterKey) {
            $derived = hash_hkdf('sha256', $previousMasterKey, EncryptionKeyParser::KEY_LENGTH, self::HKDF_INFO);
            if (!in_array($derived, $subkeys, true)) {
                $subkeys[] = $derived;
            }
        }

        $this->subkeys = [
            'active' => $activeSubkey,
            'all' => $subkeys,
        ];

        return $this->subkeys;
    }
}
