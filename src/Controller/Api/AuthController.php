<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Security\PersonalAccessTokenManager;
use App\Service\Api\ResourcePresenter;
use App\Service\Commerce\AuthenticateByCode;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\Routing\Attribute\Route;

class AuthController extends AbstractApiController
{
    #[Route('/api/app/auth', name: 'api_app_auth', methods: ['POST'])]
    public function store(
        Request $request,
        AuthenticateByCode $authenticate,
        PersonalAccessTokenManager $tokens,
        ResourcePresenter $presenter,
        Security $security,
        ?RateLimiterFactory $authCodeLimiter = null,
    ): JsonResponse {
        $data = $this->payload($request);

        if ($authCodeLimiter !== null) {
            $key = strtolower((string) ($data['email'] ?? '')).'|'.$request->getClientIp();
            if (!$authCodeLimiter->create($key)->consume(1)->isAccepted()) {
                throw new TooManyRequestsHttpException();
            }
        }

        $code = trim((string) ($data['activation_code'] ?? ''));
        $deviceName = trim((string) ($data['device_name'] ?? ''));

        $customer = $authenticate($code);

        if ($deviceName !== '') {
            return new JsonResponse([
                'token' => $tokens->create($customer, $deviceName),
                'customer' => $presenter->customer($customer),
            ]);
        }

        $security->login($customer, firewallName: 'api');

        return new JsonResponse([
            'customer' => $presenter->customer($customer),
        ]);
    }

    #[Route('/api/app/logout', name: 'api_app_logout', methods: ['POST'])]
    public function destroy(
        Request $request,
        PersonalAccessTokenManager $tokens,
        Security $security,
    ): JsonResponse {
        $customer = $this->customer();
        $bearer = $this->bearerToken($request);

        if ($bearer !== null) {
            $tokens->revokeCurrent($customer, $bearer);
        } else {
            $security->logout(false);
            $request->getSession()->invalidate();
        }

        return new JsonResponse(['message' => 'Logged out.']);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Request $request): array
    {
        $json = json_decode($request->getContent() ?: '[]', true);

        return is_array($json) ? $json : $request->request->all();
    }

    private function bearerToken(Request $request): ?string
    {
        $header = $request->headers->get('Authorization', '');

        return str_starts_with($header, 'Bearer ') ? substr($header, 7) : null;
    }
}
