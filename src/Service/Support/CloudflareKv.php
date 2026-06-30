<?php

declare(strict_types=1);

namespace App\Service\Support;

use Symfony\Contracts\HttpClient\HttpClientInterface;

class CloudflareKv
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly string $cloudflareAccountId = '',
        private readonly string $cloudflareNamespaceId = '',
        private readonly string $cloudflareApiToken = '',
    ) {
    }

    public function isConfigured(): bool
    {
        return $this->cloudflareAccountId !== ''
            && $this->cloudflareNamespaceId !== ''
            && $this->cloudflareApiToken !== '';
    }

    /**
     * @param list<array{key: string, value: string}> $items
     */
    public function writeMany(array $items): bool
    {
        if ($items === []) {
            return true;
        }

        $url = sprintf(
            'https://api.cloudflare.com/client/v4/accounts/%s/storage/kv/namespaces/%s/bulk',
            $this->cloudflareAccountId,
            $this->cloudflareNamespaceId,
        );

        $response = $this->httpClient->request('PUT', $url, [
            'auth_bearer' => $this->cloudflareApiToken,
            'json' => $items,
        ]);

        if ($response->getStatusCode() >= 300) {
            return false;
        }

        $data = $response->toArray(false);

        return ($data['success'] ?? false) === true;
    }
}
