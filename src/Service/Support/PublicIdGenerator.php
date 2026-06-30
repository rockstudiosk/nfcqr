<?php

declare(strict_types=1);

namespace App\Service\Support;

use App\Enum\DeviceType;

class PublicIdGenerator
{
    public const ALPHABET = '0123456789ABCDEFGHJKMNPQRSTVWXYZ';

    public const SUFFIX_LENGTH = 8;

    public function generate(DeviceType $type, string $country): string
    {
        return $type->value.'-'.strtoupper($country).'-'.$this->randomSuffix();
    }

    private function randomSuffix(): string
    {
        $max = strlen(self::ALPHABET) - 1;
        $suffix = '';

        for ($i = 0; $i < self::SUFFIX_LENGTH; $i++) {
            $suffix .= self::ALPHABET[random_int(0, $max)];
        }

        return $suffix;
    }
}
