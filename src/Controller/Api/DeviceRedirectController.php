<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Repository\DeviceRepository;
use App\Security\DeviceVoter;
use App\Service\Api\ResourcePresenter;
use App\Service\Device\SetRedirect;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

class DeviceRedirectController extends AbstractApiController
{
    #[Route('/api/app/devices/{publicId}/redirect', name: 'api_app_devices_redirect', methods: ['PUT'])]
    public function update(
        string $publicId,
        Request $request,
        DeviceRepository $devices,
        SetRedirect $setRedirect,
        ResourcePresenter $presenter,
    ): JsonResponse {
        $device = $devices->findOneByPublicId($publicId) ?? throw new NotFoundHttpException();
        $this->denyAccessUnlessGranted(DeviceVoter::MANAGE, $device);

        $data = json_decode($request->getContent() ?: '[]', true);
        $targetUrl = trim((string) ($data['target_url'] ?? ''));

        if ($targetUrl === '' || mb_strlen($targetUrl) > 2048 || !preg_match('#^https?://#i', $targetUrl)) {
            return new JsonResponse([
                'error_code' => 'VALIDATION_FAILED',
                'message' => 'A valid http/https target_url (max 2048 chars) is required.',
            ], 422);
        }

        $setRedirect($device, $targetUrl);

        return new JsonResponse($presenter->device($device));
    }
}
