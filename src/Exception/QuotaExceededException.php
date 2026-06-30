<?php

declare(strict_types=1);

namespace App\Exception;

class QuotaExceededException extends ApiException
{
    public function __construct(string $message = 'You have no remaining devices of this type to register.')
    {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return 'QUOTA_EXCEEDED';
    }

    public function status(): int
    {
        return 409;
    }
}
