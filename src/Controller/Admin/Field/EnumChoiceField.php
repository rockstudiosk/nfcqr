<?php

declare(strict_types=1);

namespace App\Controller\Admin\Field;

use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use Symfony\Component\Form\Extension\Core\Type\EnumType;

final class EnumChoiceField
{
    /**
     * @param class-string<\BackedEnum&\UnitEnum> $enumClass
     */
    public static function new(string $propertyName, ?string $label, string $enumClass): ChoiceField
    {
        return ChoiceField::new($propertyName, $label)
            ->setFormType(EnumType::class)
            ->setFormTypeOptions(['class' => $enumClass]);
    }
}
