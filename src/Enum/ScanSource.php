<?php

declare(strict_types=1);

namespace App\Enum;

enum ScanSource: string
{
    case Qr = 'qr';
    case Nfc = 'nfc';
    case Unknown = 'unknown';

    public function label(): string
    {
        return match ($this) {
            self::Qr => 'QR',
            self::Nfc => 'NFC',
            self::Unknown => 'Neznáme',
        };
    }

    public static function fromQueryParam(?string $value): self
    {
        return match ($value) {
            'q' => self::Qr,
            'n' => self::Nfc,
            default => self::Unknown,
        };
    }
}
