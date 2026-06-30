<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Controller\Admin\Field\EnumChoiceField;
use App\Entity\Device;
use App\Enum\DeviceStatus;
use App\Enum\DeviceType;
use App\Enum\ProductForm;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

class DeviceCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Device::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('admin.resources.device')
            ->setEntityLabelInPlural('admin.resources.devices')
            ->setDefaultSort(['createdAt' => 'DESC'])
            ->setSearchFields(['publicId', 'country']);
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions
            ->disable(Action::NEW)
            ->add(Crud::PAGE_INDEX, Action::DETAIL);
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('publicId', 'admin.fields.public_id');

        yield EnumChoiceField::new('deviceType', 'admin.fields.device_type', DeviceType::class)
            ->renderAsBadges();

        yield EnumChoiceField::new('productForm', 'admin.fields.product_form', ProductForm::class)
            ->renderAsBadges();

        yield TextField::new('country', 'admin.fields.country_code');

        yield EnumChoiceField::new('status', 'admin.fields.status', DeviceStatus::class)
            ->renderAsBadges()
            ->setDisabled();

        yield AssociationField::new('batch', 'admin.fields.batch')->hideOnIndex();

        yield TextField::new('currentActivation.customer.email', 'admin.fields.customer')
            ->onlyOnIndex();
        yield TextField::new('currentActivation.label', 'admin.fields.label')
            ->onlyOnIndex();

        yield DateTimeField::new('createdAt', 'admin.fields.created_at')->onlyOnDetail();
    }
}
