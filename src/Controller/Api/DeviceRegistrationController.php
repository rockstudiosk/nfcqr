<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Service\Api\ResourcePresenter;
use App\Service\Device\RegisterDevice;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

class DeviceRegistrationController extends AbstractApiController
{
    #[Route('/api/app/devices/{publicId}/register', name: 'api_app_devices_register', methods: ['POST'])]
    public function store(string $publicId, RegisterDevice $register, ResourcePresenter $presenter): JsonResponse
    {
        $activation = $register($this->customer(), $publicId);

        return new JsonResponse($presenter->device($activation->getDevice()), 201);
    }
}
