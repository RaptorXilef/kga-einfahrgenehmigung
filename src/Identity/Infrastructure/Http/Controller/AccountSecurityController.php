<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Http\Controller;

use App\Contracts\Audit\AuditEntry;
use App\Contracts\Audit\AuditLoggerInterface;
use App\Contracts\Crypto\SecretEncryptorInterface;
use App\Identity\Domain\AccessPolicy;
use App\Identity\Domain\IdentityInvariantException;
use App\Identity\Domain\MfaPolicy;
use App\Identity\Domain\RecoveryCodeService;
use App\Identity\Domain\TotpGenerator;
use App\Identity\Infrastructure\Persistence\Repository\UserPasskeyRepository;
use App\Identity\Infrastructure\Persistence\Repository\UserRepository;
use App\Identity\Infrastructure\Security\SecurityUser;
use App\Identity\Infrastructure\Security\SessionIntegritySubscriber;
use App\Identity\Infrastructure\Security\StepUpService;
use App\SharedKernel\Domain\ClockInterface;
use App\SharedKernel\Infrastructure\Qr\PngQrCodeGenerator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

final class AccountSecurityController extends AbstractController
{
    private const string SESSION_PENDING_TOTP_KEY = '_kga_totp_setup_secret';
    private const string SESSION_FRESH_RECOVERY_CODES_KEY = '_kga_fresh_recovery_codes';
    private const string TOTP_ISSUER = 'KGA Einfahrgenehmigung';

    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly UserPasskeyRepository $passkeyRepository,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly SecretEncryptorInterface $encryptor,
        private readonly PngQrCodeGenerator $qrCodeGenerator,
        private readonly SessionIntegritySubscriber $sessionIntegrity,
        private readonly StepUpService $stepUpService,
        private readonly ClockInterface $clock,
        private readonly AuditLoggerInterface $auditLogger,
        #[Autowire(param: 'app.recovery_code_bcrypt_cost')]
        private readonly int $recoveryCodeBcryptCost = RecoveryCodeService::DEFAULT_BCRYPT_COST,
        #[Autowire(param: 'app.timezone')]
        private readonly string $appTimezone = 'Europe/Berlin',
    ) {
    }

    #[Route('/account/security', name: 'app_account_security', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $securityUser = $this->requireSecurityUser();
        $userEntity = $this->userRepository->findByIdWithRole($securityUser->getId());
        if ($userEntity === null) {
            return $this->redirectToRoute('app_login');
        }

        $totpEnabled = $userEntity->hasTotpEnabled();
        $passkeys = $this->passkeyRepository->findByUserIdOrdered($userEntity->getId());
        $passkeyCount = count($passkeys);
        $roleId = $userEntity->getRole()->getId();
        $hasActiveMfa = MfaPolicy::hasActiveMfa($totpEnabled, $passkeyCount);
        $isMfaMandatory = MfaPolicy::isMfaMandatory($userEntity->isSuperadmin(), $roleId);
        $requiresMfaSetup = MfaPolicy::requiresMandatorySetup($userEntity->isSuperadmin(), $roleId, $hasActiveMfa);
        $canDisableTotp = $totpEnabled && MfaPolicy::canDisableTotp($userEntity->isSuperadmin(), $roleId, $passkeyCount);
        $canDeletePasskey = MfaPolicy::canDeletePasskey($userEntity->isSuperadmin(), $roleId, $totpEnabled, $passkeyCount);

        $pendingSetup = null;
        $freshRecoveryCodes = null;

        if ($request->hasSession()) {
            $session = $request->getSession();
            $encryptedPendingSecret = $session->get(self::SESSION_PENDING_TOTP_KEY);
            if (!$totpEnabled && is_string($encryptedPendingSecret) && $this->encryptor->isValidCiphertext($encryptedPendingSecret)) {
                $plainSecret = $this->encryptor->decrypt($encryptedPendingSecret);
                $accountLabel = $userEntity->getEmail() ?? $userEntity->getUsername();
                $otpAuthUri = TotpGenerator::buildOtpAuthUri(self::TOTP_ISSUER, $accountLabel, $plainSecret);

                $pendingSetup = [
                    'qrDataUri' => $this->qrCodeGenerator->generateDataUri($otpAuthUri),
                    'manualKey' => TotpGenerator::formatSecretForManualEntry($plainSecret),
                ];
            }

            $storedFreshCodes = $session->get(self::SESSION_FRESH_RECOVERY_CODES_KEY);
            if (is_array($storedFreshCodes) && $storedFreshCodes !== []) {
                $freshRecoveryCodes = array_values(array_filter($storedFreshCodes, is_string(...)));
                $session->remove(self::SESSION_FRESH_RECOVERY_CODES_KEY);
            }
        }

        return $this->render('identity/account_security.html.twig', [
            'security_user' => $userEntity,
            'totp_enabled' => $totpEnabled,
            'passkeys' => $passkeys,
            'passkey_count' => $passkeyCount,
            'has_active_mfa' => $hasActiveMfa,
            'is_mfa_mandatory' => $isMfaMandatory,
            'requires_mfa_setup' => $requiresMfaSetup,
            'can_disable_totp' => $canDisableTotp,
            'can_delete_passkey' => $canDeletePasskey,
            'remaining_recovery_codes' => $userEntity->getRemainingRecoveryCodeCount(),
            'pending_totp_setup' => $pendingSetup,
            'fresh_recovery_codes' => $freshRecoveryCodes,
            'step_up_active' => $this->stepUpService->isVerified($request),
            'step_up_remaining_seconds' => $this->stepUpService->remainingSeconds($request),
            'min_password_length' => AccessPolicy::MIN_PASSWORD_LENGTH,
            'app_timezone' => $this->appTimezone,
        ]);
    }

    #[Route('/account/security/password', name: 'app_account_security_password', methods: ['GET', 'POST'])]
    public function changePassword(Request $request): Response
    {
        $securityUser = $this->requireSecurityUser();
        if ($request->isMethod('GET')) {
            return $this->redirectToRoute('app_account_security', ['_fragment' => 'security-password-heading']);
        }

        $this->assertValidCsrf('profile_password', $request->request->getString('_token'));

        $userEntity = $this->userRepository->findByIdWithRole($securityUser->getId());
        if ($userEntity === null) {
            return $this->redirectToRoute('app_login');
        }

        $currentPassword = $request->request->getString('current_password');
        $newPassword = $request->request->getString('new_password');
        $confirmPassword = $request->request->getString('confirm_password');

        if (!$this->passwordHasher->isPasswordValid($securityUser, $currentPassword)) {
            $this->addFlash('danger', 'Das aktuelle Passwort ist nicht korrekt.');

            return $this->redirectToRoute('app_account_security');
        }

        if ($newPassword !== $confirmPassword) {
            $this->addFlash('danger', 'Die beiden neuen Passwoerter stimmen nicht ueberein.');

            return $this->redirectToRoute('app_account_security');
        }

        try {
            AccessPolicy::assertValidPassword($newPassword);

            $hashed = $this->passwordHasher->hashPassword($securityUser, $newPassword);
            $userEntity->changePasswordHash($hashed, false, $this->clock->now());
            $this->userRepository->save($userEntity);

            $securityUser->applyUpgradedPasswordHash($hashed, false);
            $this->sessionIntegrity->syncSessionFingerprint($request, $hashed);

            $this->auditLogger->log(new AuditEntry(
                action: 'account.password.changed',
                actor: $securityUser->toAuditActor(),
                targetType: 'user',
                targetId: $userEntity->getId(),
                context: [],
                ipAddress: $request->getClientIp(),
            ));

            $this->addFlash('success', 'Ihr Passwort wurde geaendert. Andere aktive Sitzungen wurden abgemeldet.');
        } catch (IdentityInvariantException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('app_account_security');
    }

    #[Route('/account/security/totp/start', name: 'app_account_security_totp_start', methods: ['POST'])]
    public function startTotp(Request $request): Response
    {
        $securityUser = $this->requireSecurityUser();
        $this->assertValidCsrf('mfa_totp_start', $request->request->getString('_token'));

        $userEntity = $this->userRepository->findByIdWithRole($securityUser->getId());
        if ($userEntity === null) {
            return $this->redirectToRoute('app_login');
        }

        if ($userEntity->hasTotpEnabled()) {
            $this->addFlash('info', 'Die Authenticator-App ist fuer Ihr Konto bereits aktiv.');

            return $this->redirectToRoute('app_account_security');
        }

        $plainSecret = TotpGenerator::generateSecret();
        $encryptedPending = $this->encryptor->encrypt($plainSecret);

        if ($request->hasSession()) {
            $request->getSession()->set(self::SESSION_PENDING_TOTP_KEY, $encryptedPending);
        }

        $this->addFlash('info', 'Scannen Sie den QR-Code mit Ihrer Authenticator-App und geben Sie den angezeigten 6-stelligen Code zur Bestaetigung ein.');

        return $this->redirectToRoute('app_account_security');
    }

    #[Route('/account/security/totp/confirm', name: 'app_account_security_totp_confirm', methods: ['POST'])]
    public function confirmTotp(Request $request): Response
    {
        $securityUser = $this->requireSecurityUser();
        $this->assertValidCsrf('mfa_totp_confirm', $request->request->getString('_token'));

        $userEntity = $this->userRepository->findByIdWithRole($securityUser->getId());
        if ($userEntity === null) {
            return $this->redirectToRoute('app_login');
        }

        if (!$request->hasSession()) {
            return $this->redirectToRoute('app_account_security');
        }

        $session = $request->getSession();
        $encryptedPending = $session->get(self::SESSION_PENDING_TOTP_KEY);
        if (!is_string($encryptedPending) || !$this->encryptor->isValidCiphertext($encryptedPending)) {
            $this->addFlash('danger', 'Die Einrichtung ist abgelaufen. Bitte starten Sie die Einrichtung erneut.');

            return $this->redirectToRoute('app_account_security');
        }

        $plainSecret = $this->encryptor->decrypt($encryptedPending);
        $code = trim($request->request->getString('code'));
        $matchedSlice = TotpGenerator::verifyCode(
            $plainSecret,
            $code,
            $this->clock->now()->getTimestamp(),
            null,
        );

        if ($matchedSlice === null) {
            $this->addFlash('danger', 'Der eingegebene 6-stellige Code stimmt nicht. Bitte pruefen Sie die Uhrzeit Ihres Geraets und versuchen Sie es erneut.');

            return $this->redirectToRoute('app_account_security');
        }

        $plainRecoveryCodes = RecoveryCodeService::generateCodes();
        $hashedRecoveryCodes = RecoveryCodeService::hashCodes($plainRecoveryCodes, $this->recoveryCodeBcryptCost);
        $encryptedForStorage = $this->encryptor->encrypt($plainSecret);

        $userEntity->enableTotp(
            $encryptedForStorage,
            $matchedSlice,
            $hashedRecoveryCodes,
            $this->clock->now(),
        );
        $this->userRepository->save($userEntity);

        $session->remove(self::SESSION_PENDING_TOTP_KEY);
        $session->set(self::SESSION_FRESH_RECOVERY_CODES_KEY, $plainRecoveryCodes);
        $this->sessionIntegrity->markMfaVerified($request);

        $this->auditLogger->log(new AuditEntry(
            action: 'account.totp.enabled',
            actor: $securityUser->toAuditActor(),
            targetType: 'user',
            targetId: $userEntity->getId(),
            context: ['codes_generated' => count($plainRecoveryCodes)],
            ipAddress: $request->getClientIp(),
        ));

        $this->addFlash('success', 'Die Authenticator-App wurde aktiviert. Bitte speichern oder drucken Sie die einmalig angezeigten Notfall-Codes sicher ab.');

        return $this->redirectToRoute('app_account_security');
    }

    #[Route('/account/security/totp/disable', name: 'app_account_security_totp_disable', methods: ['POST'])]
    public function disableTotp(Request $request): Response
    {
        $securityUser = $this->requireSecurityUser();
        $this->assertValidCsrf('mfa_totp_disable', $request->request->getString('_token'));

        $userEntity = $this->userRepository->findByIdWithRole($securityUser->getId());
        if ($userEntity === null) {
            return $this->redirectToRoute('app_login');
        }

        if (!$userEntity->hasTotpEnabled()) {
            $this->addFlash('info', 'Die Authenticator-App ist derzeit nicht aktiv.');

            return $this->redirectToRoute('app_account_security');
        }

        $passkeyCount = $this->passkeyRepository->countForUser($userEntity->getId());
        if (!MfaPolicy::canDisableTotp($userEntity->isSuperadmin(), $userEntity->getRole()->getId(), $passkeyCount)) {
            $this->addFlash('danger', 'Fuer Ihre Rolle ist die Zwei-Faktor-Anmeldung verpflichtend. Registrieren Sie zuerst mindestens einen Passkey, bevor Sie die Authenticator-App deaktivieren.');

            return $this->redirectToRoute('app_account_security');
        }

        $stepUpRedirect = $this->stepUpService->requireOrRedirect($request, $this->generateUrl('app_account_security'));
        if ($stepUpRedirect !== null) {
            return $stepUpRedirect;
        }

        $userEntity->disableTotp($this->clock->now());
        $this->userRepository->save($userEntity);

        $this->auditLogger->log(new AuditEntry(
            action: 'account.totp.disabled',
            actor: $securityUser->toAuditActor(),
            targetType: 'user',
            targetId: $userEntity->getId(),
            context: [],
            ipAddress: $request->getClientIp(),
        ));

        $this->addFlash('success', 'Die Authenticator-App und zugehoerige Notfall-Codes wurden deaktiviert.');

        return $this->redirectToRoute('app_account_security');
    }

    #[Route('/account/security/recovery-codes/regenerate', name: 'app_account_security_recovery_regenerate', methods: ['POST'])]
    public function regenerateRecoveryCodes(Request $request): Response
    {
        $securityUser = $this->requireSecurityUser();
        $this->assertValidCsrf('mfa_recovery_regen', $request->request->getString('_token'));

        $userEntity = $this->userRepository->findByIdWithRole($securityUser->getId());
        if ($userEntity === null) {
            return $this->redirectToRoute('app_login');
        }

        if (!$userEntity->hasTotpEnabled()) {
            $this->addFlash('danger', 'Notfall-Codes koennen erst erzeugt werden, nachdem die Authenticator-App aktiviert wurde.');

            return $this->redirectToRoute('app_account_security');
        }

        $stepUpRedirect = $this->stepUpService->requireOrRedirect($request, $this->generateUrl('app_account_security'));
        if ($stepUpRedirect !== null) {
            return $stepUpRedirect;
        }

        $plainCodes = RecoveryCodeService::generateCodes();
        $hashedCodes = RecoveryCodeService::hashCodes($plainCodes, $this->recoveryCodeBcryptCost);
        $userEntity->replaceRecoveryCodes($hashedCodes, $this->clock->now());
        $this->userRepository->save($userEntity);

        if ($request->hasSession()) {
            $request->getSession()->set(self::SESSION_FRESH_RECOVERY_CODES_KEY, $plainCodes);
        }

        $this->auditLogger->log(new AuditEntry(
            action: 'account.recovery_codes.regenerated',
            actor: $securityUser->toAuditActor(),
            targetType: 'user',
            targetId: $userEntity->getId(),
            context: ['codes_generated' => count($plainCodes)],
            ipAddress: $request->getClientIp(),
        ));

        $this->addFlash('success', 'Neue Notfall-Codes wurden erzeugt. Alle bisherigen Notfall-Codes sind ab sofort ungueltig.');

        return $this->redirectToRoute('app_account_security');
    }

    private function requireSecurityUser(): SecurityUser
    {
        $user = $this->getUser();
        if (!$user instanceof SecurityUser) {
            throw new AccessDeniedHttpException('Anmeldung erforderlich.');
        }

        return $user;
    }

    private function assertValidCsrf(string $tokenId, string $token): void
    {
        if (!$this->isCsrfTokenValid($tokenId, $token)) {
            throw new AccessDeniedHttpException('Ungueltiges Sicherheits-Token (CSRF).');
        }
    }
}
