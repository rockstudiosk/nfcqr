<?php

declare(strict_types=1);

namespace App\Exception;

abstract class ApiException extends \RuntimeException
{
    abstract public function errorCode(): string;

    abstract public function status(): int;
}
