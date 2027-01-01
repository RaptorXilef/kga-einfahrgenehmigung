<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Http\Controller;

use App\Identity\Infrastructure\Avatar\AvatarStorageService;
use App\Identity\Infrastructure\Persistence\Repository\RoleRepository;
use App\Identity\Infrastructure\Persistence\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

final class AvatarController extends AbstractController
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly RoleRepository $roleRepository,
        private readonly AvatarStorageService $avatarStorage,
    ) {
    }

    #[Route('/avatars/{scope}/{id}', name: 'app_avatar_show', requirements: ['scope' => 'user|role'], methods: ['GET'])]
    public function show(string $scope, string $id): Response
    {
        $relativePath = match ($scope) {
            'user' => $this->userRepository->findByIdWithRole($id)?->getAvatarPath(),
            'role' => $this->roleRepository->findById($id)?->getAvatarPath(),
            default => null,
        };

        $absolutePath = $this->avatarStorage->resolveAbsolutePath($relativePath);
        if ($absolutePath === null) {
            throw new NotFoundHttpException('Avatar nicht gefunden.');
        }

        $response = new BinaryFileResponse($absolutePath);
        $response->headers->set('Content-Type', $this->avatarStorage->detectContentType($absolutePath));
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_INLINE, basename($absolutePath));

        return $response;
    }
}
