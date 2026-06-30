<?php

declare(strict_types=1);

namespace App\Service\Support;

class PublicIdValidator
{
    public const PATTERN = '/^[A-Z]{2,3}-[A-Z]{2}-[0-9A-HJKMNP-TV-Z]{8}$/';

    public function isValid(string $publicId): bool
    {
        return preg_match(self::PATTERN, $publicId) === 1;
    }
}
