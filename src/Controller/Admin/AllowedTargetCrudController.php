<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Controller\Admin\Field\EnumChoiceField;
use App\Entity\AllowedTarget;
use App\Enum\DeviceType;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

class AllowedTargetCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return AllowedTarget::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('admin.resources.allowed_target')
            ->setEntityLabelInPlural('admin.resources.allowed_targets')
            ->setSearchFields(['domainPattern']);
    }

    public function configureFields(string $pageName): iterable
    {
        yield EnumChoiceField::new('deviceType', 'admin.fields.device_type', DeviceType::class)
            ->renderAsBadges();
        yield TextField::new('domainPattern', 'admin.fields.domain_pattern')
            ->setHelp('admin.allowed_target.domain_help');
    }
}
