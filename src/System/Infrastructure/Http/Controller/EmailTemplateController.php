<?php

declare(strict_types=1);

namespace App\System\Infrastructure\Http\Controller;

use App\Contracts\Audit\CurrentAuditActorProviderInterface;
use App\System\Application\EmailTemplateAdminService;
use App\System\Domain\EmailTemplateDomainException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('system.settings.manage')]
final class EmailTemplateController extends AbstractController
{
    public function __construct(
        private readonly EmailTemplateAdminService $adminService,
        private readonly CurrentAuditActorProviderInterface $actorProvider,
        #[Autowire(param: 'app.timezone')]
        private readonly string $appTimezone = 'Europe/Berlin',
    ) {
    }

    #[Route('/system/email-templates', name: 'app_system_email_templates_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('system/email_templates_index.html.twig', [
            'templates' => $this->adminService->listAll(),
            'app_timezone' => $this->appTimezone,
        ]);
    }

    #[Route('/system/email-templates/{key}/edit', name: 'app_system_email_templates_edit', methods: ['GET', 'POST'])]
    public function edit(string $key, Request $request): Response
    {
        try {
            $view = $this->adminService->getEditorView($key);
        } catch (EmailTemplateDomainException) {
            throw $this->createNotFoundException('E-Mail-Vorlage nicht gefunden.');
        }

        $subjectDraft = $view->subjectTemplate;
        $bodyDraft = $view->bodyTemplate;
        $preview = $view->preview;
        $validationError = null;
        $previewUpdated = false;
        $statusCode = Response::HTTP_OK;

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('email_template_edit_'.$key, $request->request->getString('_token'))) {
                $this->addFlash('danger', 'Sicherheits-Token ungueltig. Bitte Vorgang wiederholen.');

                return $this->redirectToRoute('app_system_email_templates_edit', ['key' => $key], Response::HTTP_SEE_OTHER);
            }

            $subjectDraft = $request->request->getString('subject_template');
            $bodyDraft = $request->request->getString('body_template');
            $intent = $request->request->getString('intent', 'save');

            if ($intent === 'preview') {
                try {
                    $preview = $this->adminService->previewDraft($key, $subjectDraft, $bodyDraft);
                    $previewUpdated = true;
                } catch (EmailTemplateDomainException $e) {
                    $validationError = $e->getMessage();
                    $statusCode = Response::HTTP_UNPROCESSABLE_ENTITY;
                }
            } else {
                try {
                    $this->adminService->saveOverride(
                        templateKey: $key,
                        subjectTemplate: $subjectDraft,
                        bodyTemplate: $bodyDraft,
                        actor: $this->actorProvider->currentActor(),
                        ipAddress: $request->getClientIp(),
                    );
                    $this->addFlash('success', 'E-Mail-Vorlage wurde erfolgreich gespeichert.');

                    return $this->redirectToRoute('app_system_email_templates_edit', ['key' => $key], Response::HTTP_SEE_OTHER);
                } catch (EmailTemplateDomainException $e) {
                    $validationError = $e->getMessage();
                    $statusCode = Response::HTTP_UNPROCESSABLE_ENTITY;
                }
            }
        }

        $response = $this->render('system/email_templates_edit.html.twig', [
            'definition' => $view->definition,
            'subject_template' => $subjectDraft,
            'body_template' => $bodyDraft,
            'is_customized' => $view->isCustomized,
            'updated_at' => $view->updatedAt,
            'preview' => $preview,
            'preview_updated' => $previewUpdated,
            'validation_error' => $validationError,
            'app_timezone' => $this->appTimezone,
        ]);
        $response->setStatusCode($statusCode);

        return $response;
    }

    #[Route('/system/email-templates/{key}/reset', name: 'app_system_email_templates_reset', methods: ['POST'])]
    public function reset(string $key, Request $request): Response
    {
        if (!$this->isCsrfTokenValid('email_template_reset_'.$key, $request->request->getString('_token'))) {
            $this->addFlash('danger', 'Sicherheits-Token ungueltig. Bitte Vorgang wiederholen.');

            return $this->redirectToRoute('app_system_email_templates_edit', ['key' => $key], Response::HTTP_SEE_OTHER);
        }

        try {
            $this->adminService->resetToDefault(
                templateKey: $key,
                actor: $this->actorProvider->currentActor(),
                ipAddress: $request->getClientIp(),
            );
        } catch (EmailTemplateDomainException) {
            throw $this->createNotFoundException('E-Mail-Vorlage nicht gefunden.');
        }

        $this->addFlash('success', 'E-Mail-Vorlage wurde auf den Standardtext zurueckgesetzt.');

        return $this->redirectToRoute('app_system_email_templates_edit', ['key' => $key], Response::HTTP_SEE_OTHER);
    }
}
