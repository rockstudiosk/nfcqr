<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Service\Locale\ResolveLocaleFromRequest;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/app/locale', name: 'api_app_locale', methods: ['GET'])]
class LocaleController
{
    public function __invoke(Request $request, ResolveLocaleFromRequest $resolve): JsonResponse
    {
        return new JsonResponse($resolve($request));
    }
}
