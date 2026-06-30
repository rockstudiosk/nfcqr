<?php

declare(strict_types=1);

namespace App\Exception;

class TargetNotAllowedException extends ApiException
{
    public function __construct(string $message = 'This redirect target is not allowed for this device type.')
    {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return 'TARGET_NOT_ALLOWED';
    }

    public function status(): int
    {
        return 422;
    }
}
