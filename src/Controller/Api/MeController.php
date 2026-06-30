<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Repository\CustomerRepository;
use App\Service\Api\ResourcePresenter;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

class MeController extends AbstractApiController
{
    #[Route('/api/app/me', name: 'api_app_me', methods: ['GET'])]
    public function __invoke(ResourcePresenter $presenter, CustomerRepository $customers): JsonResponse
    {
        $customer = $this->customer();

        return new JsonResponse([
            'customer' => $presenter->customer($customer),
            'entitlements' => $customers->entitlements($customer),
        ]);
    }
}
