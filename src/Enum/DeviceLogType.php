<?php

declare(strict_types=1);

namespace App\Enum;

enum DeviceLogType: string
{
    case Generated = 'generated';
    case Registered = 'registered';
    case RedirectSet = 'redirect_set';
    case RedirectChanged = 'redirect_changed';
    case Blocked = 'blocked';
    case Unblocked = 'unblocked';
    case Retired = 'retired';
    case Deactivated = 'deactivated';
    case Note = 'note';

    public function label(): string
    {
        return 'admin.timeline.'.($this === self::RedirectSet ? 'live' : $this->value);
    }

    public function color(): string
    {
        return match ($this) {
            self::Generated, self::Retired, self::Note => 'secondary',
            self::Registered => 'warning',
            self::RedirectSet => 'primary',
            self::RedirectChanged => 'info',
            self::Unblocked => 'success',
            self::Blocked, self::Deactivated => 'danger',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Generated => 'fa-qrcode',
            self::Registered => 'fa-user-plus',
            self::RedirectSet => 'fa-signal',
            self::RedirectChanged => 'fa-arrows-rotate',
            self::Blocked => 'fa-ban',
            self::Unblocked => 'fa-circle-check',
            self::Retired => 'fa-trash',
            self::Deactivated => 'fa-circle-xmark',
            self::Note => 'fa-comment',
        };
    }
}
