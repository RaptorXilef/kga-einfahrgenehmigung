<?php

declare(strict_types=1);

namespace App\Permit\Application;

use App\Contracts\Audit\AuditActor;
use App\Contracts\Audit\AuditEntry;
use App\Contracts\Audit\AuditLoggerInterface;
use App\Contracts\Crypto\BlindIndexInterface;
use App\Permit\Domain\PermitBlindIndexContext;
use App\Permit\Infrastructure\Persistence\Entity\HistoryAccessTokenEntity;
use App\Permit\Infrastructure\Persistence\Entity\PermitEntity;
use App\Permit\Infrastructure\Persistence\Repository\HistoryAccessTokenRepository;
use App\Permit\Infrastructure\Persistence\Repository\PermitRepository;
use App\SharedKernel\Domain\ClockInterface;
use App\SharedKernel\Domain\EmailAddress;
use App\SharedKernel\Domain\Time\AppTimezone;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Uid\Uuid;
use Twig\Environment;

final readonly class PermitHistoryService
{
    public const int TOKEN_TTL_MINUTES = 30;
    public const string SESSION_BLIND_INDEXES_KEY = '_kga_history_email_blind_indexes';
    public const string SESSION_EXPIRES_AT_KEY = '_kga_history_expires_at';

    public function __construct(
        private HistoryAccessTokenRepository $tokenRepository,
        private PermitRepository $permitRepository,
        private BlindIndexInterface $blindIndex,
        private ClockInterface $clock,
        private MailerInterface $mailer,
        private Environment $twig,
        private AuditLoggerInterface $auditLogger,
        #[Autowire(param: 'app.association_name')]
        private string $associationName,
        #[Autowire(param: 'app.mail_from')]
        private string $mailFrom,
        #[Autowire(param: 'app.history_session_ttl_seconds')]
        private int $sessionTtlSeconds = 1800,
    ) {
    }

    /**
     * Generates and emails a single-use magic link only when non-anonymized permits exist for the email.
     * Callers MUST present the identical generic response regardless of the boolean return value (anti-enumeration).
     */
    public function requestMagicLink(EmailAddress $email, string $baseUrl, ?string $ipAddress = null): bool
    {
        $lookupIndexes = $this->blindIndex->computeAllForLookup(
            PermitBlindIndexContext::EMAIL,
            $email->toString(),
        );

        $matchedIndexes = $this->permitRepository->findDistinctEmailBlindIndexesForNonAnonymized($lookupIndexes);
        if ($matchedIndexes === []) {
            return false;
        }

        $activeIndex = $this->blindIndex->compute(PermitBlindIndexContext::EMAIL, $email->toString());
        $boundBlindIndex = in_array($activeIndex, $matchedIndexes, true) ? $activeIndex : $matchedIndexes[0];

        $now = $this->clock->now();
        $this->tokenRepository->deleteExpired($now);

        $rawToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $rawToken);
        $expiresAt = $now->modify(sprintf('+%d minutes', self::TOKEN_TTL_MINUTES));

        $tokenEntity = new HistoryAccessTokenEntity(
            id: Uuid::v4()->toRfc4122(),
            tokenHash: $tokenHash,
            emailBlindIndex: $boundBlindIndex,
            expiresAt: $expiresAt,
            now: $now,
        );
        $this->tokenRepository->save($tokenEntity);

        $accessUrl = sprintf('%s/history/access?token=%s', rtrim(trim($baseUrl), '/'), rawurlencode($rawToken));
        $expiresAtLocal = $tokenEntity->getExpiresAt()->setTimezone(AppTimezone::default())->format('d.m.Y H:i');

        $htmlBody = $this->twig->render('emails/history_magic_link.html.twig', [
            'association_name' => $this->associationName,
            'access_url' => $accessUrl,
            'expires_at' => $expiresAtLocal,
            'ttl_minutes' => self::TOKEN_TTL_MINUTES,
        ]);

        $textBody = implode("\n", [
            sprintf('%s - Ihr Zugangslink zu Ihren Einfahrgenehmigungen', $this->associationName),
            '',
            'Guten Tag,',
            '',
            'ueber folgenden persoenlichen Einmal-Link koennen Sie Ihre bisherigen Einfahrgenehmigungen einsehen und als PDF herunterladen:',
            $accessUrl,
            '',
            sprintf('Dieser Link ist einmalig verwendbar und gueltig bis %s Uhr (%d Minuten).', $expiresAtLocal, self::TOKEN_TTL_MINUTES),
            'Falls Sie keinen Zugangslink angefordert haben, koennen Sie diese E-Mail ignorieren.',
        ]);

        $message = (new Email())
            ->from(new Address($this->mailFrom, $this->associationName))
            ->to($email->toString())
            ->subject(sprintf('[%s] Ihr Zugangslink zu Ihren Einfahrgenehmigungen', $this->associationName))
            ->text($textBody)
            ->html($htmlBody);

        $this->mailer->send($message);

        $this->auditLogger->log(new AuditEntry(
            action: 'history.link_sent',
            actor: AuditActor::anonymous(),
            targetType: 'history_access',
            targetId: $tokenEntity->getId(),
            context: [
                'ttl_minutes' => self::TOKEN_TTL_MINUTES,
            ],
            ipAddress: $ipAddress,
        ));

        return true;
    }

    /**
     * Atomically consumes a raw 64-hex magic-link token and returns the bound email blind index on success.
     */
    public function consumeTokenAtomically(string $rawToken, ?string $ipAddress = null): ?string
    {
        $trimmed = trim($rawToken);
        if ($trimmed === '' || preg_match('/^[a-f0-9]{64}$/i', $trimmed) !== 1) {
            $this->auditLogger->log(new AuditEntry(
                action: 'history.access_denied',
                actor: AuditActor::anonymous(),
                targetType: 'history_access',
                targetId: null,
                context: [
                    'reason' => 'invalid_format',
                ],
                ipAddress: $ipAddress,
            ));

            return null;
        }

        $tokenHash = hash('sha256', strtolower($trimmed));
        $emailBlindIndex = $this->tokenRepository->consumeAtomically($tokenHash, $this->clock->now());

        if ($emailBlindIndex === null) {
            $this->auditLogger->log(new AuditEntry(
                action: 'history.access_denied',
                actor: AuditActor::anonymous(),
                targetType: 'history_access',
                targetId: null,
                context: [
                    'reason' => 'invalid_or_expired_or_consumed',
                ],
                ipAddress: $ipAddress,
            ));

            return null;
        }

        return $emailBlindIndex;
    }

    public function grantSession(SessionInterface $session, string $emailBlindIndex, ?string $ipAddress = null): void
    {
        $session->migrate(true);

        $ttl = max(60, $this->sessionTtlSeconds);
        $expiresAt = $this->clock->now()->getTimestamp() + $ttl;

        $session->set(self::SESSION_BLIND_INDEXES_KEY, [$emailBlindIndex]);
        $session->set(self::SESSION_EXPIRES_AT_KEY, $expiresAt);

        $this->auditLogger->log(new AuditEntry(
            action: 'history.access_granted',
            actor: AuditActor::anonymous(),
            targetType: 'history_access',
            targetId: null,
            context: [
                'ttl_seconds' => $ttl,
            ],
            ipAddress: $ipAddress,
        ));
    }

    /**
     * Strict fail-closed session grant check. Never returns an empty array.
     *
     * @return non-empty-list<string>|null
     */
    public function resolveActiveSessionBlindIndexes(SessionInterface $session): ?array
    {
        $rawIndexes = $session->get(self::SESSION_BLIND_INDEXES_KEY);
        $rawExpiresAt = $session->get(self::SESSION_EXPIRES_AT_KEY);

        if (!is_array($rawIndexes) || !is_int($rawExpiresAt)) {
            $this->clearSession($session);

            return null;
        }

        if ($this->clock->now()->getTimestamp() > $rawExpiresAt) {
            $this->clearSession($session);

            return null;
        }

        $validIndexes = [];
        foreach ($rawIndexes as $item) {
            if (is_string($item) && trim($item) !== '') {
                $validIndexes[] = trim($item);
            }
        }

        if ($validIndexes === []) {
            $this->clearSession($session);

            return null;
        }

        return array_values(array_unique($validIndexes));
    }

    public function resolveSessionExpiresAt(SessionInterface $session): ?\DateTimeImmutable
    {
        $rawExpiresAt = $session->get(self::SESSION_EXPIRES_AT_KEY);
        if (!is_int($rawExpiresAt)) {
            return null;
        }

        return (new \DateTimeImmutable('@'.$rawExpiresAt))->setTimezone(AppTimezone::default());
    }

    public function clearSession(SessionInterface $session): void
    {
        $session->remove(self::SESSION_BLIND_INDEXES_KEY);
        $session->remove(self::SESSION_EXPIRES_AT_KEY);
    }

    public function logout(SessionInterface $session, ?string $ipAddress = null): void
    {
        $this->clearSession($session);

        $this->auditLogger->log(new AuditEntry(
            action: 'history.logout',
            actor: AuditActor::anonymous(),
            targetType: 'history_access',
            targetId: null,
            context: [],
            ipAddress: $ipAddress,
        ));
    }

    /**
     * Strict fail-closed ownership verification preventing empty-session and cross-user IDOR.
     *
     * @param list<string> $sessionBlindIndexes
     */
    public function assertAuthorizedPermitOwnership(PermitEntity $permit, array $sessionBlindIndexes): bool
    {
        if ($sessionBlindIndexes === []) {
            return false;
        }

        if ($permit->isAnonymized()) {
            return false;
        }

        $permitBlindIndex = $permit->getEmailBlindIndex();
        if ($permitBlindIndex === null || trim($permitBlindIndex) === '') {
            return false;
        }

        foreach ($sessionBlindIndexes as $candidate) {
            if (trim($candidate) !== '' && hash_equals($candidate, $permitBlindIndex)) {
                return true;
            }
        }

        return false;
    }

    public function auditPdfDownloaded(PermitEntity $permit, ?string $ipAddress = null): void
    {
        $this->auditLogger->log(new AuditEntry(
            action: 'history.pdf_downloaded',
            actor: AuditActor::anonymous(),
            targetType: 'permit',
            targetId: $permit->getId(),
            context: [
                'permit_code' => $permit->getCode(),
            ],
            ipAddress: $ipAddress,
        ));
    }
}
