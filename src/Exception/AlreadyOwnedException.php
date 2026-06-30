<?php

declare(strict_types=1);

namespace App\Exception;

class AlreadyOwnedException extends ApiException
{
    public function __construct(string $message = 'This device has already been registered.')
    {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return 'ALREADY_OWNED';
    }

    public function status(): int
    {
        return 409;
    }
}
