<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\ScanEvent;
use App\Enum\ScanSource;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

class ScanEventCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return ScanEvent::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('admin.resources.scan_event')
            ->setEntityLabelInPlural('admin.resources.scan_events')
            ->setDefaultSort(['scannedAt' => 'DESC']);
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions->disable(Action::NEW, Action::EDIT, Action::DELETE);
    }

    public function configureFields(string $pageName): iterable
    {
        $choices = [];
        foreach (ScanSource::cases() as $case) {
            $choices[$case->label()] = $case->value;
        }

        yield AssociationField::new('device', 'admin.fields.device');
        yield DateTimeField::new('scannedAt', 'admin.fields.scanned_at');
        yield ChoiceField::new('source', 'admin.fields.source')->setChoices($choices)->renderAsBadges();
        yield BooleanField::new('isBot', 'admin.fields.is_bot')->renderAsSwitch(false);
        yield TextField::new('uaFamily', 'admin.fields.ua_family')->hideOnIndex();
        yield TextField::new('countryCode', 'admin.fields.country_code');
    }
}
