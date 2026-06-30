<?php

declare(strict_types=1);

namespace App\Service\Commerce;

use App\Service\Support\PublicIdGenerator;

class ActivationCodeGenerator
{
    public const LENGTH = 24;

    public function generate(): string
    {
        $alphabet = PublicIdGenerator::ALPHABET;
        $max = strlen($alphabet) - 1;
        $code = '';

        for ($i = 0; $i < self::LENGTH; $i++) {
            $code .= $alphabet[random_int(0, $max)];
        }

        return $code;
    }
}
