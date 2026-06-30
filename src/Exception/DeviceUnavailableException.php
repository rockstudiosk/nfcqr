<?php

declare(strict_types=1);

namespace App\Exception;

class DeviceUnavailableException extends ApiException
{
    public function __construct(string $message = 'This device is not available.')
    {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return 'DEVICE_UNAVAILABLE';
    }

    public function status(): int
    {
        return 409;
    }
}
