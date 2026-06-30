<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Entity\PushToken;
use App\Repository\PushTokenRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

class PushTokenController extends AbstractApiController
{
    #[Route('/api/app/push-tokens', name: 'api_app_push_tokens_store', methods: ['POST'])]
    public function store(
        Request $request,
        PushTokenRepository $pushTokens,
        EntityManagerInterface $em,
    ): JsonResponse {
        $data = json_decode($request->getContent() ?: '[]', true);
        $token = trim((string) ($data['token'] ?? ''));
        $platform = (string) ($data['platform'] ?? '');

        if ($token === '' || mb_strlen($token) > 255 || !in_array($platform, ['ios', 'android'], true)) {
            return new JsonResponse([
                'error_code' => 'VALIDATION_FAILED',
                'message' => 'A valid token and platform (ios|android) are required.',
            ], 422);
        }

        $record = $pushTokens->findOneBy(['token' => $token]) ?? new PushToken();
        $record->setToken($token)
            ->setCustomer($this->customer())
            ->setPlatform($platform)
            ->setLastUsedAt(new \DateTimeImmutable());

        $em->persist($record);
        $em->flush();

        return new JsonResponse(['status' => 'ok']);
    }

    #[Route('/api/app/push-tokens', name: 'api_app_push_tokens_destroy', methods: ['DELETE'])]
    public function destroy(
        Request $request,
        PushTokenRepository $pushTokens,
        EntityManagerInterface $em,
    ): JsonResponse {
        $data = json_decode($request->getContent() ?: '[]', true);
        $token = trim((string) ($data['token'] ?? ''));

        if ($token !== '') {
            $record = $pushTokens->findOneBy(['token' => $token, 'customer' => $this->customer()]);
            if ($record !== null) {
                $em->remove($record);
                $em->flush();
            }
        }

        return new JsonResponse(['status' => 'ok']);
    }
}
