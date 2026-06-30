<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\MilestoneRule;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

class MilestoneRuleCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return MilestoneRule::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('admin.resources.milestone_rule')
            ->setEntityLabelInPlural('admin.resources.milestone_rules')
            ->setSearchFields(['name']);
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('name', 'Internal name')
            ->setHelp('Only shown in the admin, e.g. "1000 scans".');
        yield IntegerField::new('threshold', 'Scan threshold')
            ->setHelp('Notify when a device reaches this many human scans.');
        yield TextField::new('title', 'Notification title');
        yield TextareaField::new('body', 'Notification body')
            ->setHelp('Placeholders: {device} = device name, {count} = threshold.')
            ->hideOnIndex();
        yield BooleanField::new('isActive', 'Active');
    }
}
