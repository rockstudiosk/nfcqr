<?php

declare(strict_types=1);

namespace App\Exception;

class OrderPendingException extends ApiException
{
    public function __construct(string $message = 'Your order is still being processed. Please try again shortly.')
    {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return 'ORDER_PENDING';
    }

    public function status(): int
    {
        return 422;
    }
}
