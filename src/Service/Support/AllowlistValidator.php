<?php

declare(strict_types=1);

namespace App\Service\Support;

use App\Enum\DeviceType;
use App\Exception\TargetNotAllowedException;
use App\Repository\AllowedTargetRepository;

class AllowlistValidator
{
    public function __construct(private readonly AllowedTargetRepository $allowedTargets)
    {
    }

    public function validate(DeviceType $deviceType, string $url): string
    {
        $host = $this->normalizedHost($url);

        foreach ($this->patternsFor($deviceType) as $pattern) {
            if ($this->matches($host, $pattern)) {
                return $host;
            }
        }

        throw new TargetNotAllowedException();
    }

    private function normalizedHost(string $url): string
    {
        $parts = parse_url(trim($url));

        if ($parts === false || !isset($parts['scheme'], $parts['host'])) {
            throw new TargetNotAllowedException();
        }

        if (!in_array(strtolower($parts['scheme']), ['http', 'https'], true)) {
            throw new TargetNotAllowedException();
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            throw new TargetNotAllowedException();
        }

        $host = strtolower($parts['host']);

        if (str_contains($host, 'xn--') || preg_match('/[^\x00-\x7F]/', $host) === 1) {
            throw new TargetNotAllowedException();
        }

        return rtrim($host, '.');
    }

    private function matches(string $host, string $pattern): bool
    {
        $pattern = strtolower($pattern);

        if (str_starts_with($pattern, '*.')) {
            $suffix = substr($pattern, 2);

            return $host === $suffix || str_ends_with($host, '.'.$suffix);
        }

        return $host === $pattern;
    }

    /**
     * @return list<string>
     */
    private function patternsFor(DeviceType $deviceType): array
    {
        return array_map(
            static fn ($target): string => $target->getDomainPattern(),
            $this->allowedTargets->findBy(['deviceType' => $deviceType]),
        );
    }
}
