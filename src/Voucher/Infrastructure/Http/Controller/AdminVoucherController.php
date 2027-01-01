<?php

declare(strict_types=1);

namespace App\Voucher\Infrastructure\Http\Controller;

use App\Contracts\Permit\PermitTemplateOptionsProviderInterface;
use App\SharedKernel\Domain\ClockInterface;
use App\SharedKernel\Domain\MoneyCents;
use App\SharedKernel\Domain\Time\AppTimezone;
use App\SharedKernel\Infrastructure\Security\StepUpGuardInterface;
use App\Voucher\Application\VoucherAdminService;
use App\Voucher\Domain\VoucherCodeGenerator;
use App\Voucher\Domain\VoucherDiscountCalculator;
use App\Voucher\Domain\VoucherDiscountType;
use App\Voucher\Domain\VoucherDomainException;
use App\Voucher\Domain\VoucherStatus;
use App\Voucher\Infrastructure\Persistence\Entity\VoucherEntity;
use App\Voucher\Infrastructure\Persistence\Repository\VoucherRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class AdminVoucherController extends AbstractController
{
    private const int PER_PAGE = 25;
    private const string VOUCHER_ID_REQUIREMENT = '[0-9a-fA-F-]{36}';

    public function __construct(
        private readonly VoucherRepository $voucherRepository,
        private readonly VoucherAdminService $voucherAdminService,
        private readonly VoucherDiscountCalculator $calculator,
        private readonly PermitTemplateOptionsProviderInterface $templateOptionsProvider,
        private readonly StepUpGuardInterface $stepUpGuard,
        private readonly ClockInterface $clock,
        #[Autowire(param: 'app.timezone')]
        private readonly string $appTimezone,
    ) {
    }

    #[IsGranted('vouchers.view')]
    #[Route('/vouchers', name: 'app_vouchers_index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $rawStatus = trim($request->query->getString('status', 'all'));
        $statusFilter = $rawStatus !== '' && $rawStatus !== 'all' && VoucherStatus::tryFrom($rawStatus) !== null
            ? $rawStatus
            : 'all';

        $rawDiscountType = trim($request->query->getString('discount_type', ''));
        $discountTypeFilter = $rawDiscountType !== '' && VoucherDiscountType::tryFrom($rawDiscountType) !== null
            ? $rawDiscountType
            : '';

        $page = max(1, $request->query->getInt('page', 1));
        $now = $this->clock->now();

        $paginated = $this->voucherRepository->findPaginated(
            statusFilter: $statusFilter === 'all' ? null : $statusFilter,
            discountTypeFilter: $discountTypeFilter === '' ? null : $discountTypeFilter,
            todayBerlin: $now,
            page: $page,
            perPage: self::PER_PAGE,
        );

        $totalEntries = $paginated['total'];
        $totalPages = max(1, (int) ceil($totalEntries / self::PER_PAGE));
        $currentPage = min($page, $totalPages);
        if ($currentPage !== $page && $totalEntries > 0) {
            $paginated = $this->voucherRepository->findPaginated(
                statusFilter: $statusFilter === 'all' ? null : $statusFilter,
                discountTypeFilter: $discountTypeFilter === '' ? null : $discountTypeFilter,
                todayBerlin: $now,
                page: $currentPage,
                perPage: self::PER_PAGE,
            );
        }

        $templateLabels = [];
        foreach ($this->templateOptionsProvider->allOptions() as $option) {
            $templateLabels[$option->key] = $option->label;
        }

        $rows = [];
        foreach ($paginated['items'] as $voucher) {
            $snapshot = $voucher->toRuleSnapshot();
            $status = $this->calculator->resolveStatus($snapshot, $now);
            $allowedKey = $voucher->getAllowedTemplateKey();

            $rows[] = [
                'voucher' => $voucher,
                'status' => $status,
                'discount_label' => $voucher->getDiscountType()->formatDiscountLabel($voucher->getDiscountValue()),
                'template_label' => $allowedKey !== null ? ($templateLabels[$allowedKey] ?? $allowedKey) : 'Alle Vorlagen',
            ];
        }

        return $this->render('voucher/admin_list.html.twig', [
            'rows' => $rows,
            'filters' => [
                'status' => $statusFilter,
                'discount_type' => $discountTypeFilter,
            ],
            'has_filters' => $statusFilter !== 'all' || $discountTypeFilter !== '',
            'status_options' => VoucherStatus::cases(),
            'discount_types' => VoucherDiscountType::cases(),
            'current_page' => $currentPage,
            'total_pages' => $totalPages,
            'total_entries' => $totalEntries,
            'can_create' => $this->isGranted('vouchers.create'),
            'can_edit' => $this->isGranted('vouchers.create'),
            'can_toggle' => $this->isGranted('vouchers.suspend'),
            'can_delete' => $this->isGranted('vouchers.delete'),
            'step_up_active' => $this->stepUpGuard->isVerified($request),
            'app_timezone' => $this->appTimezone,
        ]);
    }

    #[IsGranted('vouchers.create')]
    #[Route('/vouchers/create', name: 'app_vouchers_create', methods: ['GET', 'POST'])]
    public function create(Request $request): Response
    {
        $templateOptions = $this->templateOptionsProvider->allOptions();
        $formData = [
            'code' => '',
            'prefix' => 'V',
            'batch_count' => '1',
            'discount_type' => VoucherDiscountType::FREE->value,
            'discount_value' => '',
            'max_uses' => '1',
            'valid_from' => '',
            'valid_until' => '',
            'allowed_template_key' => '',
            'note' => '',
            'is_active' => true,
        ];
        $errors = [];
        $statusCode = Response::HTTP_OK;

        if ($request->isMethod('POST')) {
            $post = $request->request;
            $formData = [
                'code' => trim($post->getString('code', '')),
                'prefix' => trim($post->getString('prefix', 'V')),
                'batch_count' => trim($post->getString('batch_count', '1')),
                'discount_type' => trim($post->getString('discount_type', VoucherDiscountType::FREE->value)),
                'discount_value' => trim($post->getString('discount_value', '')),
                'max_uses' => trim($post->getString('max_uses', '')),
                'valid_from' => trim($post->getString('valid_from', '')),
                'valid_until' => trim($post->getString('valid_until', '')),
                'allowed_template_key' => trim($post->getString('allowed_template_key', '')),
                'note' => trim($post->getString('note', '')),
                'is_active' => $post->getBoolean('is_active'),
            ];

            if (!$this->isCsrfTokenValid('voucher_create', $post->getString('_token'))) {
                $errors[] = 'Das Sicherheits-Token ist abgelaufen. Bitte versuchen Sie es erneut.';
                $statusCode = Response::HTTP_FORBIDDEN;
            } else {
                $parsed = $this->parseCreateFormData($formData);
                $errors = $parsed['errors'];
                if ($errors !== []) {
                    $statusCode = Response::HTTP_UNPROCESSABLE_ENTITY;
                } else {
                    try {
                        if ($parsed['batch_count'] > 1) {
                            $created = $this->voucherAdminService->createBatch(
                                count: $parsed['batch_count'],
                                prefix: $parsed['prefix'],
                                discountType: $parsed['discount_type'],
                                discountValue: $parsed['discount_value'],
                                maxUses: $parsed['max_uses'],
                                validFrom: $parsed['valid_from'],
                                validUntil: $parsed['valid_until'],
                                allowedTemplateKey: $parsed['allowed_template_key'],
                                isActive: $formData['is_active'],
                                note: $parsed['note'],
                                ipAddress: $request->getClientIp(),
                            );
                            $this->addFlash(
                                'success',
                                sprintf('%d Gutscheine wurden erfolgreich im Stapel angelegt.', count($created)),
                            );
                        } else {
                            $voucher = $this->voucherAdminService->createSingle(
                                rawCode: $formData['code'] !== '' ? $formData['code'] : null,
                                prefix: $parsed['prefix'],
                                discountType: $parsed['discount_type'],
                                discountValue: $parsed['discount_value'],
                                maxUses: $parsed['max_uses'],
                                validFrom: $parsed['valid_from'],
                                validUntil: $parsed['valid_until'],
                                allowedTemplateKey: $parsed['allowed_template_key'],
                                isActive: $formData['is_active'],
                                note: $parsed['note'],
                                ipAddress: $request->getClientIp(),
                            );
                            $this->addFlash(
                                'success',
                                sprintf('Gutschein %s wurde erfolgreich angelegt.', $voucher->getCode()),
                            );
                        }

                        return $this->redirectToRoute('app_vouchers_index', [], Response::HTTP_SEE_OTHER);
                    } catch (VoucherDomainException $e) {
                        $errors[] = $e->getMessage();
                        $statusCode = Response::HTTP_UNPROCESSABLE_ENTITY;
                    }
                }
            }
        }

        $response = $this->render('voucher/admin_form.html.twig', [
            'mode' => 'create',
            'voucher' => null,
            'form_data' => $formData,
            'errors' => $errors,
            'discount_types' => VoucherDiscountType::cases(),
            'template_options' => $templateOptions,
            'max_batch_size' => VoucherCodeGenerator::MAX_BATCH_SIZE,
            'csrf_token_id' => 'voucher_create',
        ]);
        $response->setStatusCode($statusCode);

        return $response;
    }

    #[IsGranted('vouchers.create')]
    #[Route('/vouchers/{id}/edit', name: 'app_vouchers_edit', requirements: ['id' => self::VOUCHER_ID_REQUIREMENT], methods: ['GET', 'POST'])]
    public function edit(string $id, Request $request): Response
    {
        $voucher = $this->requireVoucher($id);
        $templateOptions = $this->templateOptionsProvider->allOptions();
        $berlinTz = AppTimezone::default();

        $formData = [
            'code' => $voucher->getCode(),
            'prefix' => '',
            'batch_count' => '1',
            'discount_type' => $voucher->getDiscountType()->value,
            'discount_value' => $this->formatEditableDiscountValue($voucher),
            'max_uses' => $voucher->getMaxUses() !== null ? (string) $voucher->getMaxUses() : '',
            'valid_from' => $voucher->getValidFrom()?->setTimezone($berlinTz)->format('Y-m-d') ?? '',
            'valid_until' => $voucher->getValidUntil()?->setTimezone($berlinTz)->format('Y-m-d') ?? '',
            'allowed_template_key' => $voucher->getAllowedTemplateKey() ?? '',
            'note' => $voucher->getNote() ?? '',
            'is_active' => $voucher->isActive(),
        ];
        $errors = [];
        $statusCode = Response::HTTP_OK;

        if ($request->isMethod('POST')) {
            $post = $request->request;
            $formData['max_uses'] = trim($post->getString('max_uses', ''));
            $formData['valid_from'] = trim($post->getString('valid_from', ''));
            $formData['valid_until'] = trim($post->getString('valid_until', ''));
            $formData['allowed_template_key'] = trim($post->getString('allowed_template_key', ''));
            $formData['note'] = trim($post->getString('note', ''));
            $formData['is_active'] = $post->getBoolean('is_active');

            if (!$this->isCsrfTokenValid('voucher_edit_'.$voucher->getId(), $post->getString('_token'))) {
                $errors[] = 'Das Sicherheits-Token ist abgelaufen. Bitte versuchen Sie es erneut.';
                $statusCode = Response::HTTP_FORBIDDEN;
            } else {
                $parsed = $this->parseCommonSettings($formData);
                $errors = $parsed['errors'];
                if ($errors !== []) {
                    $statusCode = Response::HTTP_UNPROCESSABLE_ENTITY;
                } else {
                    try {
                        $this->voucherAdminService->update(
                            voucher: $voucher,
                            isActive: $formData['is_active'],
                            maxUses: $parsed['max_uses'],
                            validFrom: $parsed['valid_from'],
                            validUntil: $parsed['valid_until'],
                            allowedTemplateKey: $parsed['allowed_template_key'],
                            note: $parsed['note'],
                            ipAddress: $request->getClientIp(),
                        );

                        $this->addFlash('success', sprintf('Gutschein %s wurde aktualisiert.', $voucher->getCode()));

                        return $this->redirectToRoute('app_vouchers_index', [], Response::HTTP_SEE_OTHER);
                    } catch (VoucherDomainException $e) {
                        $errors[] = $e->getMessage();
                        $statusCode = Response::HTTP_UNPROCESSABLE_ENTITY;
                    }
                }
            }
        }

        $response = $this->render('voucher/admin_form.html.twig', [
            'mode' => 'edit',
            'voucher' => $voucher,
            'form_data' => $formData,
            'errors' => $errors,
            'discount_types' => VoucherDiscountType::cases(),
            'template_options' => $templateOptions,
            'max_batch_size' => VoucherCodeGenerator::MAX_BATCH_SIZE,
            'csrf_token_id' => 'voucher_edit_'.$voucher->getId(),
            'discount_label' => $voucher->getDiscountType()->formatDiscountLabel($voucher->getDiscountValue()),
        ]);
        $response->setStatusCode($statusCode);

        return $response;
    }

    #[IsGranted('vouchers.suspend')]
    #[Route('/vouchers/{id}/toggle', name: 'app_vouchers_toggle', requirements: ['id' => self::VOUCHER_ID_REQUIREMENT], methods: ['POST'])]
    public function toggle(string $id, Request $request): Response
    {
        $voucher = $this->requireVoucher($id);

        if (!$this->isCsrfTokenValid('voucher_toggle_'.$voucher->getId(), $request->request->getString('_token'))) {
            $this->addFlash('danger', 'Ungueltiges Sicherheitstoken.');

            return $this->redirectToRoute('app_vouchers_index', [], Response::HTTP_SEE_OTHER);
        }

        $isActive = $this->voucherAdminService->toggleActive($voucher, $request->getClientIp());
        $this->addFlash(
            'success',
            $isActive
                ? sprintf('Gutschein %s wurde aktiviert.', $voucher->getCode())
                : sprintf('Gutschein %s wurde deaktiviert.', $voucher->getCode()),
        );

        return $this->redirectToRoute('app_vouchers_index', [], Response::HTTP_SEE_OTHER);
    }

    #[IsGranted('vouchers.delete')]
    #[Route('/vouchers/{id}/delete', name: 'app_vouchers_delete', requirements: ['id' => self::VOUCHER_ID_REQUIREMENT], methods: ['POST'])]
    public function delete(string $id, Request $request): Response
    {
        $voucher = $this->requireVoucher($id);

        if (!$this->isCsrfTokenValid('voucher_delete_'.$voucher->getId(), $request->request->getString('_token'))) {
            $this->addFlash('danger', 'Ungueltiges Sicherheitstoken.');

            return $this->redirectToRoute('app_vouchers_index', [], Response::HTTP_SEE_OTHER);
        }

        $stepUpRedirect = $this->stepUpGuard->requireOrRedirect($request, $this->generateUrl('app_vouchers_index'));
        if ($stepUpRedirect !== null) {
            return $stepUpRedirect;
        }

        $code = $voucher->getCode();
        $this->voucherAdminService->delete($voucher, $request->getClientIp());
        $this->addFlash('success', sprintf('Gutschein %s wurde endgueltig geloescht.', $code));

        return $this->redirectToRoute('app_vouchers_index', [], Response::HTTP_SEE_OTHER);
    }

    private function requireVoucher(string $id): VoucherEntity
    {
        $voucher = $this->voucherRepository->findById($id);
        if ($voucher === null) {
            throw $this->createNotFoundException('Gutschein wurde nicht gefunden.');
        }

        return $voucher;
    }

    /**
     * @param array<string, mixed> $formData
     *
     * @return array{
     *   errors: list<string>,
     *   batch_count: int,
     *   prefix: ?string,
     *   discount_type: VoucherDiscountType,
     *   discount_value: int,
     *   max_uses: ?int,
     *   valid_from: ?\DateTimeImmutable,
     *   valid_until: ?\DateTimeImmutable,
     *   allowed_template_key: ?string,
     *   note: ?string
     * }
     */
    private function parseCreateFormData(array $formData): array
    {
        $common = $this->parseCommonSettings($formData);
        $errors = $common['errors'];

        $batchCountRaw = is_string($formData['batch_count'] ?? null) ? trim($formData['batch_count']) : '1';
        $batchCount = 1;
        if ($batchCountRaw === '' || preg_match('/^[0-9]+$/', $batchCountRaw) !== 1) {
            $errors[] = 'Die Anzahl muss eine ganze Zahl zwischen 1 und 50 sein.';
        } else {
            $batchCount = (int) $batchCountRaw;
            if ($batchCount < 1 || $batchCount > VoucherCodeGenerator::MAX_BATCH_SIZE) {
                $errors[] = sprintf('Die Anzahl muss zwischen 1 und %d liegen.', VoucherCodeGenerator::MAX_BATCH_SIZE);
            }
        }

        $customCode = is_string($formData['code'] ?? null) ? trim($formData['code']) : '';
        if ($batchCount > 1 && $customCode !== '') {
            $errors[] = 'Fuer eine Stapel-Erstellung (Anzahl > 1) lassen Sie das Feld "Eigener Code" bitte leer.';
        }

        $rawPrefix = is_string($formData['prefix'] ?? null) ? trim($formData['prefix']) : '';
        $prefix = $rawPrefix !== '' ? $rawPrefix : null;

        $discountTypeRaw = is_string($formData['discount_type'] ?? null) ? trim($formData['discount_type']) : '';
        $discountType = VoucherDiscountType::tryFrom($discountTypeRaw);
        if ($discountType === null) {
            $errors[] = 'Bitte waehlen Sie eine gueltige Rabattart aus.';
            $discountType = VoucherDiscountType::FREE;
        }

        $rawValue = is_string($formData['discount_value'] ?? null) ? trim($formData['discount_value']) : '';
        $discountValue = 0;

        if ($discountType === VoucherDiscountType::PERCENT) {
            if ($rawValue === '' || preg_match('/^[0-9]+$/', $rawValue) !== 1) {
                $errors[] = 'Bitte geben Sie fuer Prozentrabatte eine ganze Zahl zwischen 1 und 100 an.';
            } else {
                $discountValue = (int) $rawValue;
            }
        } elseif ($discountType === VoucherDiscountType::FIXED_CENTS) {
            if ($rawValue === '') {
                $errors[] = 'Bitte geben Sie fuer Festbetrags-Gutscheine einen Betrag in EUR an (z. B. 5,00).';
            } else {
                try {
                    $discountValue = MoneyCents::fromEuroDecimalString($rawValue)->cents();
                } catch (\InvalidArgumentException) {
                    $errors[] = 'Der Festbetrag ist ungueltig. Bitte nutzen Sie z. B. das Format 5,00.';
                }
            }
        }

        return [
            'errors' => $errors,
            'batch_count' => $batchCount,
            'prefix' => $prefix,
            'discount_type' => $discountType,
            'discount_value' => $discountValue,
            'max_uses' => $common['max_uses'],
            'valid_from' => $common['valid_from'],
            'valid_until' => $common['valid_until'],
            'allowed_template_key' => $common['allowed_template_key'],
            'note' => $common['note'],
        ];
    }

    /**
     * @param array<string, mixed> $formData
     *
     * @return array{
     *   errors: list<string>,
     *   max_uses: ?int,
     *   valid_from: ?\DateTimeImmutable,
     *   valid_until: ?\DateTimeImmutable,
     *   allowed_template_key: ?string,
     *   note: ?string
     * }
     */
    private function parseCommonSettings(array $formData): array
    {
        $errors = [];
        $berlinTz = AppTimezone::default();

        $maxUsesRaw = is_string($formData['max_uses'] ?? null) ? trim($formData['max_uses']) : '';
        $maxUses = null;
        if ($maxUsesRaw !== '') {
            if (preg_match('/^[0-9]+$/', $maxUsesRaw) !== 1 || (int) $maxUsesRaw < 1) {
                $errors[] = 'Maximale Einloesungen muessen leer (unbegrenzt) oder eine ganze Zahl >= 1 sein.';
            } else {
                $maxUses = (int) $maxUsesRaw;
            }
        }

        $validFromRaw = is_string($formData['valid_from'] ?? null) ? trim($formData['valid_from']) : '';
        $validFrom = null;
        if ($validFromRaw !== '') {
            $validFrom = $this->parseDate($validFromRaw, $berlinTz);
            if ($validFrom === null) {
                $errors[] = 'Bitte geben Sie ein gueltiges Startdatum im Format JJJJ-MM-TT an.';
            }
        }

        $validUntilRaw = is_string($formData['valid_until'] ?? null) ? trim($formData['valid_until']) : '';
        $validUntil = null;
        if ($validUntilRaw !== '') {
            $validUntil = $this->parseDate($validUntilRaw, $berlinTz);
            if ($validUntil === null) {
                $errors[] = 'Bitte geben Sie ein gueltiges Enddatum im Format JJJJ-MM-TT an.';
            }
        }

        $allowedTemplateKeyRaw = is_string($formData['allowed_template_key'] ?? null) ? trim($formData['allowed_template_key']) : '';
        $allowedTemplateKey = null;
        if ($allowedTemplateKeyRaw !== '') {
            if (!$this->templateOptionsProvider->hasKey($allowedTemplateKeyRaw)) {
                $errors[] = 'Die ausgewaehlte Vorlagenbeschraenkung ist unbekannt.';
            } else {
                $allowedTemplateKey = $allowedTemplateKeyRaw;
            }
        }

        $noteRaw = is_string($formData['note'] ?? null) ? trim($formData['note']) : '';
        if (mb_strlen($noteRaw) > 500) {
            $errors[] = 'Die interne Notiz darf maximal 500 Zeichen lang sein.';
        }

        return [
            'errors' => $errors,
            'max_uses' => $maxUses,
            'valid_from' => $validFrom,
            'valid_until' => $validUntil,
            'allowed_template_key' => $allowedTemplateKey,
            'note' => $noteRaw !== '' ? $noteRaw : null,
        ];
    }

    private function formatEditableDiscountValue(VoucherEntity $voucher): string
    {
        return match ($voucher->getDiscountType()) {
            VoucherDiscountType::FREE => '',
            VoucherDiscountType::PERCENT => (string) $voucher->getDiscountValue(),
            VoucherDiscountType::FIXED_CENTS => str_replace(' EUR', '', MoneyCents::fromCents($voucher->getDiscountValue())->toEuroFormatted()),
        };
    }

    private function parseDate(string $raw, \DateTimeZone $tz): ?\DateTimeImmutable
    {
        if (preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/', $raw) !== 1) {
            return null;
        }

        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $raw, $tz);
        if (!$parsed instanceof \DateTimeImmutable || $parsed->format('Y-m-d') !== $raw) {
            return null;
        }

        return $parsed->setTime(0, 0, 0);
    }
}
