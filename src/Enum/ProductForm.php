<?php

declare(strict_types=1);

namespace App\Enum;

enum ProductForm: string
{
    case Stand = 'stand';
    case Sticker = 'sticker';
    case Tag = 'tag';

    public function label(): string
    {
        return 'enums.product_form.'.$this->value;
    }

    public function color(): string
    {
        return match ($this) {
            self::Stand => 'info',
            self::Sticker => 'warning',
            self::Tag => 'secondary',
        };
    }
}
