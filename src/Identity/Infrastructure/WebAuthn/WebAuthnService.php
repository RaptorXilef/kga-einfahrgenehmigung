<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\WebAuthn;

use App\Identity\Infrastructure\Persistence\Entity\UserEntity;
use App\Identity\Infrastructure\Persistence\Entity\UserPasskeyEntity;
use App\SharedKernel\Domain\ClockInterface;
use Cose\Algorithm\Manager as CoseAlgorithmManager;
use Cose\Algorithm\Signature\ECDSA\ES256;
use Cose\Algorithm\Signature\RSA\RS256;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Serializer\SerializerInterface;
use Webauthn\AttestationStatement\AttestationStatementSupportManager;
use Webauthn\AttestationStatement\NoneAttestationStatementSupport;
use Webauthn\AuthenticatorAssertionResponse;
use Webauthn\AuthenticatorAssertionResponseValidator;
use Webauthn\AuthenticatorAttestationResponse;
use Webauthn\AuthenticatorAttestationResponseValidator;
use Webauthn\AuthenticatorSelectionCriteria;
use Webauthn\CeremonyStep\CeremonyStepManagerFactory;
use Webauthn\CredentialRecord;
use Webauthn\Denormalizer\WebauthnSerializerFactory;
use Webauthn\PublicKeyCredential;
use Webauthn\PublicKeyCredentialCreationOptions;
use Webauthn\PublicKeyCredentialParameters;
use Webauthn\PublicKeyCredentialRequestOptions;
use Webauthn\PublicKeyCredentialRpEntity;
use Webauthn\PublicKeyCredentialUserEntity;

final readonly class WebAuthnService
{
    public const string CEREMONY_REGISTER = 'register';
    public const string CEREMONY_LOGIN = 'login';
    public const string CEREMONY_TWO_FACTOR = 'two_factor';
    public const string CEREMONY_STEP_UP = 'step_up';

    public const int CHALLENGE_TTL_SECONDS = 300;
    private const int CEREMONY_TIMEOUT_MS = 60_000;
    private const string SESSION_KEY_PREFIX = '_kga_webauthn_ceremony_';

    private SerializerInterface $serializer;
    private AttestationStatementSupportManager $attestationSupportManager;
    private CoseAlgorithmManager $algorithmManager;

    public function __construct(
        private ClockInterface $clock,
        #[Autowire(param: 'app.webauthn_rp_id')]
        private string $configuredRpId,
        #[Autowire(param: 'app.webauthn_rp_name')]
        private string $configuredRpName,
        #[Autowire(param: 'app.webauthn_allowed_origins')]
        private string $configuredAllowedOrigins,
        #[Autowire(param: 'kernel.environment')]
        private string $environment = 'prod',
    ) {
        $this->attestationSupportManager = AttestationStatementSupportManager::create([
            NoneAttestationStatementSupport::create(),
        ]);
        $this->algorithmManager = CoseAlgorithmManager::create()->add(
            ES256::create(),
            RS256::create(),
        );
        $this->serializer = (new WebauthnSerializerFactory($this->attestationSupportManager))->create();
    }

    public static function sanitizeLabel(string $raw): string
    {
        $withoutControls = preg_replace('/[\x00-\x1F\x7F]/', '', $raw) ?? '';
        $collapsed = preg_replace('/\s+/u', ' ', trim($withoutControls)) ?? '';
        if ($collapsed === '') {
            return 'Passkey';
        }

        return mb_substr($collapsed, 0, 100, 'UTF-8');
    }

    public static function hashCredentialId(string $rawCredentialId): string
    {
        return hash('sha256', $rawCredentialId);
    }

    public static function encodeBase64Url(string $binary): string
    {
        return rtrim(strtr(base64_encode($binary), '+/', '-_'), '=');
    }

    /**
     * @param list<UserPasskeyEntity> $existingPasskeys
     *
     * @return array<string, mixed>
     */
    public function createRegistrationOptions(
        Request $request,
        UserEntity $user,
        array $existingPasskeys,
    ): array {
        $config = $this->resolveConfiguration($request);

        $excludeCredentials = [];
        foreach ($existingPasskeys as $passkey) {
            $record = $this->deserializeCredentialRecord($passkey->getCredentialRecordJson());
            if ($record !== null) {
                $excludeCredentials[] = $record->getPublicKeyCredentialDescriptor();
            }
        }

        $options = PublicKeyCredentialCreationOptions::create(
            rp: PublicKeyCredentialRpEntity::create('', $config['rpId']),
            user: PublicKeyCredentialUserEntity::create(
                $user->getUsername(),
                $user->getId(),
                $user->getEmail() ?? $user->getUsername(),
            ),
            challenge: random_bytes(32),
            pubKeyCredParams: [
                PublicKeyCredentialParameters::createPk(ES256::ID),
                PublicKeyCredentialParameters::createPk(RS256::ID),
            ],
            authenticatorSelection: AuthenticatorSelectionCriteria::create(
                authenticatorAttachment: null,
                userVerification: AuthenticatorSelectionCriteria::USER_VERIFICATION_REQUIREMENT_REQUIRED,
                residentKey: AuthenticatorSelectionCriteria::RESIDENT_KEY_REQUIREMENT_PREFERRED,
            ),
            attestation: PublicKeyCredentialCreationOptions::ATTESTATION_CONVEYANCE_PREFERENCE_NONE,
            excludeCredentials: $excludeCredentials,
            timeout: self::CEREMONY_TIMEOUT_MS,
        );

        $optionsJson = $this->serializer->serialize($options, 'json');
        $this->storeCeremonyState($request, self::CEREMONY_REGISTER, $optionsJson, $user->getId(), $config['rpId']);

        $publicKey = $this->decodeOptionsArray($optionsJson);
        if (isset($publicKey['rp']) && is_array($publicKey['rp'])) {
            $publicKey['rp']['name'] = $config['rpName'];
        }

        /** @var array<string, mixed> $cleaned */
        $cleaned = $this->stripNullValues($publicKey);

        return $cleaned;
    }

    /**
     * @return array{
     *     credentialRecord: CredentialRecord,
     *     credentialRecordJson: string,
     *     credentialIdHash: string,
     *     credentialIdB64: string,
     *     signCount: int,
     * }
     */
    public function verifyRegistrationResponse(
        Request $request,
        UserEntity $user,
        string $credentialJson,
    ): array {
        $state = $this->consumeCeremonyState($request, self::CEREMONY_REGISTER);
        if ($state === null || $state['user_id'] !== $user->getId()) {
            throw new WebAuthnVerificationException('Die Passkey-Anfrage ist abgelaufen oder ungueltig. Bitte starten Sie den Vorgang erneut.');
        }

        $config = $this->resolveConfiguration($request);

        try {
            $options = $this->serializer->deserialize(
                $state['options_json'],
                PublicKeyCredentialCreationOptions::class,
                'json',
            );
            $credential = $this->serializer->deserialize(
                $credentialJson,
                PublicKeyCredential::class,
                'json',
            );
        } catch (\Throwable $e) {
            throw new WebAuthnVerificationException('Die Passkey-Antwort konnte nicht verarbeitet werden.', previous: $e);
        }

        if (!$credential->response instanceof AuthenticatorAttestationResponse) {
            throw new WebAuthnVerificationException('Ungueltige Passkey-Registrierungsantwort.');
        }

        $ceremonyFactory = $this->createCeremonyStepManagerFactory($config['allowedOrigins']);
        $validator = AuthenticatorAttestationResponseValidator::create($ceremonyFactory->creationCeremony());

        try {
            $credentialRecord = $validator->check(
                $credential->response,
                $options,
                $state['rp_id'],
            );
        } catch (\Throwable $e) {
            throw new WebAuthnVerificationException('Die Passkey-Registrierung konnte nicht bestaetigt werden.', previous: $e);
        }

        $credentialRecordJson = $this->serializer->serialize($credentialRecord, 'json');

        return [
            'credentialRecord' => $credentialRecord,
            'credentialRecordJson' => $credentialRecordJson,
            'credentialIdHash' => self::hashCredentialId($credentialRecord->publicKeyCredentialId),
            'credentialIdB64' => self::encodeBase64Url($credentialRecord->publicKeyCredentialId),
            'signCount' => max(0, $credentialRecord->counter),
        ];
    }

    /**
     * @param list<UserPasskeyEntity> $allowedPasskeys
     *
     * @return array<string, mixed>
     */
    public function createAssertionOptions(
        Request $request,
        string $ceremony,
        ?string $boundUserId,
        array $allowedPasskeys,
    ): array {
        $config = $this->resolveConfiguration($request);

        $descriptors = [];
        foreach ($allowedPasskeys as $passkey) {
            $record = $this->deserializeCredentialRecord($passkey->getCredentialRecordJson());
            if ($record instanceof CredentialRecord) {
                $descriptors[] = $record->getPublicKeyCredentialDescriptor();
            }
        }

        $options = PublicKeyCredentialRequestOptions::create(
            challenge: random_bytes(32),
            rpId: $config['rpId'],
            allowCredentials: $descriptors,
            userVerification: PublicKeyCredentialRequestOptions::USER_VERIFICATION_REQUIREMENT_REQUIRED,
            timeout: self::CEREMONY_TIMEOUT_MS,
        );

        $optionsJson = $this->serializer->serialize($options, 'json');
        $this->storeCeremonyState($request, $ceremony, $optionsJson, $boundUserId, $config['rpId']);

        /** @var array<string, mixed> $cleaned */
        $cleaned = $this->stripNullValues($this->decodeOptionsArray($optionsJson));

        return $cleaned;
    }

    /**
     * @param callable(string): ?UserPasskeyEntity $findPasskeyByHash
     *
     * @return array{
     *     passkey: UserPasskeyEntity,
     *     updatedRecordJson: string,
     *     signCount: int,
     * }
     */
    public function verifyAssertionResponse(
        Request $request,
        string $ceremony,
        ?string $expectedUserId,
        string $credentialJson,
        callable $findPasskeyByHash,
    ): array {
        $state = $this->consumeCeremonyState($request, $ceremony);
        if ($state === null) {
            throw new WebAuthnVerificationException('Die Passkey-Anfrage ist abgelaufen oder ungueltig. Bitte versuchen Sie es erneut.');
        }

        if ($expectedUserId !== null && $state['user_id'] !== $expectedUserId) {
            throw new WebAuthnVerificationException('Die Passkey-Anfrage passt nicht zum angemeldeten Konto.');
        }

        $config = $this->resolveConfiguration($request);

        try {
            $options = $this->serializer->deserialize(
                $state['options_json'],
                PublicKeyCredentialRequestOptions::class,
                'json',
            );
            $credential = $this->serializer->deserialize(
                $credentialJson,
                PublicKeyCredential::class,
                'json',
            );
        } catch (\Throwable $e) {
            throw new WebAuthnVerificationException('Die Passkey-Antwort konnte nicht verarbeitet werden.', previous: $e);
        }

        if (!$credential->response instanceof AuthenticatorAssertionResponse) {
            throw new WebAuthnVerificationException('Ungueltige Passkey-Anmeldeantwort.');
        }

        $credentialIdHash = self::hashCredentialId($credential->rawId);
        $passkey = $findPasskeyByHash($credentialIdHash);
        if (!$passkey instanceof UserPasskeyEntity) {
            throw new WebAuthnVerificationException('Der verwendete Passkey ist nicht registriert oder ungueltig.');
        }

        if ($expectedUserId !== null && $passkey->getUser()->getId() !== $expectedUserId) {
            throw new WebAuthnVerificationException('Der verwendete Passkey gehoert nicht zu diesem Konto.');
        }

        $credentialRecord = $this->deserializeCredentialRecord($passkey->getCredentialRecordJson());
        if (!$credentialRecord instanceof CredentialRecord) {
            throw new WebAuthnVerificationException('Die gespeicherten Passkey-Daten sind beschaedigt.');
        }

        $ceremonyFactory = $this->createCeremonyStepManagerFactory($config['allowedOrigins']);
        $validator = AuthenticatorAssertionResponseValidator::create($ceremonyFactory->requestCeremony());

        $userHandle = $expectedUserId ?? $state['user_id'];

        try {
            $updatedRecord = $validator->check(
                $credentialRecord,
                $credential->response,
                $options,
                $state['rp_id'],
                $userHandle,
            );
        } catch (\Throwable $e) {
            throw new WebAuthnVerificationException('Die Passkey-Bestaetigung ist fehlgeschlagen.', previous: $e);
        }

        return [
            'passkey' => $passkey,
            'updatedRecordJson' => $this->serializer->serialize($updatedRecord, 'json'),
            'signCount' => max(0, $updatedRecord->counter),
        ];
    }

    /**
     * @return array{rpId: string, rpName: string, allowedOrigins: list<string>}
     */
    public function resolveConfiguration(Request $request): array
    {
        $isProd = $this->environment === 'prod';
        $rpCandidates = $this->splitCsv($this->configuredRpId);
        $originCandidates = $this->splitCsv($this->configuredAllowedOrigins);

        if ($isProd) {
            if (count($rpCandidates) !== 1 || !$this->isValidRpId($rpCandidates[0])) {
                throw new WebAuthnConfigurationException('WEBAUTHN_RP_ID muss im Produktivbetrieb eindeutig und gueltig konfiguriert sein.');
            }

            $validOrigins = $this->filterValidOrigins($originCandidates, requireHttps: true);
            if ($validOrigins === [] || count($validOrigins) !== count($originCandidates)) {
                throw new WebAuthnConfigurationException('WEBAUTHN_ALLOWED_ORIGINS muss im Produktivbetrieb gueltige HTTPS-Origins enthalten.');
            }

            $rpId = $rpCandidates[0];
            $rpName = trim($this->configuredRpName) !== '' ? trim($this->configuredRpName) : $rpId;

            return [
                'rpId' => $rpId,
                'rpName' => $rpName,
                'allowedOrigins' => $validOrigins,
            ];
        }

        $requestHost = strtolower($request->getHost());
        $rpId = '';
        foreach ($rpCandidates as $candidate) {
            $normalized = strtolower($candidate);
            if (!$this->isValidRpId($normalized)) {
                continue;
            }
            if ($normalized === $requestHost || str_ends_with($requestHost, '.'.$normalized)) {
                $rpId = $normalized;
                break;
            }
        }

        if ($rpId === '' && $rpCandidates !== []) {
            $first = strtolower($rpCandidates[0]);
            if ($this->isValidRpId($first)) {
                $rpId = $first;
            }
        }

        if ($rpId === '' && $requestHost === 'localhost') {
            $rpId = 'localhost';
        }

        if ($rpId === '') {
            throw new WebAuthnConfigurationException('WEBAUTHN_RP_ID ist nicht gueltig konfiguriert.');
        }

        $allowedOrigins = $this->filterValidOrigins($originCandidates, requireHttps: false);
        if ($allowedOrigins === [] && in_array($requestHost, ['localhost', '127.0.0.1'], true)) {
            $allowedOrigins = [$request->getSchemeAndHttpHost()];
        }

        if ($allowedOrigins === []) {
            throw new WebAuthnConfigurationException('WEBAUTHN_ALLOWED_ORIGINS ist nicht gueltig konfiguriert.');
        }

        $rpName = trim($this->configuredRpName) !== '' ? trim($this->configuredRpName) : $rpId;

        return [
            'rpId' => $rpId,
            'rpName' => $rpName,
            'allowedOrigins' => $allowedOrigins,
        ];
    }

    /**
     * @param list<string> $allowedOrigins
     */
    private function createCeremonyStepManagerFactory(array $allowedOrigins): CeremonyStepManagerFactory
    {
        $factory = new CeremonyStepManagerFactory();
        $factory->setAttestationStatementSupportManager($this->attestationSupportManager);
        $factory->setAlgorithmManager($this->algorithmManager);
        $factory->setAllowedOrigins($allowedOrigins, false);

        return $factory;
    }

    private function deserializeCredentialRecord(string $json): ?CredentialRecord
    {
        try {
            return $this->serializer->deserialize($json, CredentialRecord::class, 'json');
        } catch (\Throwable) {
            return null;
        }
    }

    private function storeCeremonyState(
        Request $request,
        string $ceremony,
        string $optionsJson,
        ?string $userId,
        string $rpId,
    ): void {
        if (!$request->hasSession()) {
            throw new WebAuthnVerificationException('Fuer Passkeys ist eine aktive Sitzung erforderlich.');
        }

        $request->getSession()->set(self::SESSION_KEY_PREFIX.$ceremony, [
            'options_json' => $optionsJson,
            'user_id' => $userId,
            'rp_id' => $rpId,
            'issued_at' => $this->clock->now()->getTimestamp(),
        ]);
    }

    /**
     * Single-use consumption: immediately removes the challenge from session before verification.
     *
     * @return array{options_json: string, user_id: ?string, rp_id: string, issued_at: int}|null
     */
    private function consumeCeremonyState(Request $request, string $ceremony): ?array
    {
        if (!$request->hasSession()) {
            return null;
        }

        $session = $request->getSession();
        $key = self::SESSION_KEY_PREFIX.$ceremony;
        $raw = $session->get($key);
        $session->remove($key);

        if (!is_array($raw)) {
            return null;
        }

        $optionsJson = $raw['options_json'] ?? null;
        $userId = $raw['user_id'] ?? null;
        $rpId = $raw['rp_id'] ?? null;
        $issuedAt = $raw['issued_at'] ?? null;

        if (!is_string($optionsJson) || $optionsJson === '' || !is_string($rpId) || $rpId === '' || !is_int($issuedAt)) {
            return null;
        }

        if ($userId !== null && !is_string($userId)) {
            return null;
        }

        $nowTs = $this->clock->now()->getTimestamp();
        if ($issuedAt > $nowTs || ($nowTs - $issuedAt) > self::CHALLENGE_TTL_SECONDS) {
            return null;
        }

        return [
            'options_json' => $optionsJson,
            'user_id' => $userId,
            'rp_id' => $rpId,
            'issued_at' => $issuedAt,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeOptionsArray(string $optionsJson): array
    {
        $decoded = json_decode($optionsJson, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($decoded)) {
            throw new WebAuthnVerificationException('Passkey-Optionen konnten nicht serialisiert werden.');
        }

        /* @var array<string, mixed> $decoded */
        return $decoded;
    }

    /**
     * Strips null optional keys so strict browser WebAuthn IDL parsers do not reject null fields.
     *
     * @param array<array-key, mixed> $data
     *
     * @return array<array-key, mixed>
     */
    private function stripNullValues(array $data): array
    {
        $cleaned = [];
        foreach ($data as $key => $value) {
            if ($value === null) {
                continue;
            }
            if (is_array($value)) {
                $cleaned[$key] = $this->stripNullValues($value);
                continue;
            }
            $cleaned[$key] = $value;
        }

        return $cleaned;
    }

    /**
     * @return list<string>
     */
    private function splitCsv(string $raw): array
    {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return [];
        }

        $parts = preg_split('/[\s,]+/', $trimmed) ?: [];
        $values = [];
        foreach ($parts as $part) {
            if ($part !== '') {
                $values[] = $part;
            }
        }

        return array_values(array_unique($values));
    }

    private function isValidRpId(string $rpId): bool
    {
        if ($rpId === '' || strlen($rpId) > 253) {
            return false;
        }

        return preg_match('/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?(?:\.[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)*$/i', $rpId) === 1;
    }

    /**
     * @param list<string> $candidates
     *
     * @return list<string>
     */
    private function filterValidOrigins(array $candidates, bool $requireHttps): array
    {
        $valid = [];
        foreach ($candidates as $origin) {
            $parsed = parse_url($origin);
            if (!is_array($parsed)) {
                continue;
            }

            $scheme = isset($parsed['scheme']) ? strtolower($parsed['scheme']) : '';
            $host = isset($parsed['host']) ? strtolower($parsed['host']) : '';
            if ($host === '' || isset($parsed['path']) || isset($parsed['query']) || isset($parsed['fragment'])) {
                continue;
            }

            if ($requireHttps && $scheme !== 'https') {
                continue;
            }

            if (!$requireHttps && !in_array($scheme, ['http', 'https'], true)) {
                continue;
            }

            $port = isset($parsed['port']) ? ':'.$parsed['port'] : '';
            $valid[] = $scheme.'://'.$host.$port;
        }

        return array_values(array_unique($valid));
    }
}
