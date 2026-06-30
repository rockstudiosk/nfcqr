<?php

declare(strict_types=1);

namespace App\Enum;

enum DeviceType: string
{
    case FB = 'FB';
    case GR = 'GR';
    case IG = 'IG';
    case TA = 'TA';
    case TT = 'TT';
    case WEB = 'WEB';

    public function label(): string
    {
        return 'enums.device_type.'.$this->value;
    }

    public function color(): string
    {
        return match ($this) {
            self::FB => 'primary',
            self::GR => 'warning',
            self::IG => 'danger',
            self::TA => 'success',
            self::TT => 'info',
            self::WEB => 'secondary',
        };
    }
}
