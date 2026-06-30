<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Enum\DeviceStatus;
use App\Enum\DeviceType;
use App\Enum\ProductForm;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\FormFactoryInterface;

final class AdminEnumFormTest extends DatabaseTestCase
{
    public function testBackedEnumEntityDataCanBeMappedToFormView(): void
    {
        /** @var FormFactoryInterface $formFactory */
        $formFactory = self::getContainer()->get(FormFactoryInterface::class);

        $form = $formFactory->createBuilder(FormType::class, [
            'deviceType' => DeviceType::IG,
            'productForm' => ProductForm::Sticker,
            'status' => DeviceStatus::Live,
        ])
            ->add('deviceType', EnumType::class, ['class' => DeviceType::class])
            ->add('productForm', EnumType::class, ['class' => ProductForm::class])
            ->add('status', EnumType::class, ['class' => DeviceStatus::class])
            ->getForm();

        $view = $form->createView();

        self::assertSame(DeviceType::IG, $form->get('deviceType')->getData());
        self::assertSame('IG', $view->children['deviceType']->vars['value']);
    }
}
