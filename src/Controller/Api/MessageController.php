<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Entity\Message;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

class MessageController extends AbstractApiController
{
    #[Route('/api/app/messages', name: 'api_app_messages_store', methods: ['POST'])]
    public function store(Request $request, EntityManagerInterface $em): JsonResponse
    {
        $data = json_decode($request->getContent() ?: '[]', true);
        $body = trim((string) ($data['body'] ?? ''));

        if ($body === '' || mb_strlen($body) > 5000) {
            return new JsonResponse([
                'error_code' => 'VALIDATION_FAILED',
                'message' => 'The body field is required and must not exceed 5000 characters.',
            ], 422);
        }

        $message = new Message();
        $message->setCustomer($this->customer())->setBody($body);
        $em->persist($message);
        $em->flush();

        return new JsonResponse([
            'message' => [
                'id' => $message->getId(),
                'body' => $message->getBody(),
                'status' => $message->getStatus(),
                'created_at' => $message->getCreatedAt()->format(\DateTimeInterface::ATOM),
            ],
        ], 201);
    }
}
