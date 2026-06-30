<?php

declare(strict_types=1);

namespace App\Exception;

class InvalidActivationCodeException extends ApiException
{
    public function __construct(string $message = 'The activation code is invalid or has expired.')
    {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return 'INVALID_ACTIVATION_CODE';
    }

    public function status(): int
    {
        return 401;
    }
}
