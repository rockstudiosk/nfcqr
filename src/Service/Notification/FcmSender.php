<?php

declare(strict_types=1);

namespace App\Service\Notification;

use App\Entity\Customer;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class FcmSender
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly LoggerInterface $logger,
        private readonly string $fcmProjectId = '',
        private readonly string $fcmCredentials = '',
    ) {
    }

    public function isConfigured(): bool
    {
        return $this->fcmProjectId !== '' && $this->fcmCredentials !== '';
    }

    /**
     * @param array<string, string> $data
     */
    public function sendToCustomer(Customer $customer, string $title, string $body, array $data = []): int
    {
        $tokens = $customer->routeNotificationForFcm();

        if ($tokens === []) {
            return 0;
        }

        if (!$this->isConfigured()) {
            $this->logger->info('FCM not configured; skipping push.', [
                'customer' => $customer->getId(),
                'title' => $title,
                'tokens' => count($tokens),
            ]);

            return 0;
        }

        $sent = 0;
        $url = sprintf('https://fcm.googleapis.com/v1/projects/%s/messages:send', $this->fcmProjectId);

        foreach ($tokens as $token) {
            try {
                $this->httpClient->request('POST', $url, [
                    'auth_bearer' => $this->accessToken(),
                    'json' => [
                        'message' => [
                            'token' => $token,
                            'notification' => ['title' => $title, 'body' => $body],
                            'data' => $data,
                        ],
                    ],
                ]);
                $sent++;
            } catch (\Throwable $e) {
                $this->logger->warning('FCM send failed.', ['error' => $e->getMessage()]);
            }
        }

        return $sent;
    }

    private function accessToken(): string
    {
        return '';
    }
}
