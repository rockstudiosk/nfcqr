<?php

declare(strict_types=1);

namespace App\Enum;

enum DeviceStatus: string
{
    case Generated = 'generated';
    case Registered = 'registered';
    case Live = 'live';
    case Blocked = 'blocked';
    case Retired = 'retired';

    public function label(): string
    {
        return 'enums.device_status.'.$this->value;
    }

    public function color(): string
    {
        return match ($this) {
            self::Generated => 'secondary',
            self::Registered => 'warning',
            self::Live => 'success',
            self::Blocked => 'danger',
            self::Retired => 'secondary',
        };
    }
}
