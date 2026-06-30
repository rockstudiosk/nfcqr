<?php

declare(strict_types=1);

namespace App\Exception;

class DeviceNotFoundException extends ApiException
{
    public function __construct(string $message = 'This code does not match any device.')
    {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return 'DEVICE_NOT_FOUND';
    }

    public function status(): int
    {
        return 404;
    }
}
