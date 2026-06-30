<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Repository\CustomerRepository;
use App\Repository\DeviceRepository;
use App\Security\DeviceVoter;
use App\Service\Api\ResourcePresenter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

class DeviceController extends AbstractApiController
{
    #[Route('/api/app/devices', name: 'api_app_devices_index', methods: ['GET'])]
    public function index(
        DeviceRepository $devices,
        CustomerRepository $customers,
        ResourcePresenter $presenter,
    ): JsonResponse {
        $customer = $this->customer();

        $owned = $devices->findOwnedByCustomer($customer);

        $availableSlots = array_values(array_filter(
            $customers->entitlements($customer),
            static fn (array $entitlement): bool => $entitlement['remaining'] > 0,
        ));

        return new JsonResponse([
            'devices' => $presenter->devices($owned),
            'available_slots' => $availableSlots,
        ]);
    }

    #[Route('/api/app/devices/{publicId}', name: 'api_app_devices_update', methods: ['PATCH'])]
    public function update(
        string $publicId,
        Request $request,
        DeviceRepository $devices,
        ResourcePresenter $presenter,
        EntityManagerInterface $em,
    ): JsonResponse {
        $device = $devices->findOneByPublicId($publicId) ?? throw new NotFoundHttpException();
        $this->denyAccessUnlessGranted(DeviceVoter::MANAGE, $device);

        $data = json_decode($request->getContent() ?: '[]', true);
        $label = trim((string) ($data['label'] ?? ''));

        if ($label === '' || mb_strlen($label) > 100) {
            return new JsonResponse([
                'error_code' => 'VALIDATION_FAILED',
                'message' => 'The label field is required and must not exceed 100 characters.',
            ], 422);
        }

        $device->getCurrentActivation()?->setLabel($label);
        $em->flush();

        return new JsonResponse($presenter->device($device));
    }
}
