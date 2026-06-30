<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\ScanStatsDaily;
use App\Enum\ScanSource;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;

class ScanStatsDailyCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return ScanStatsDaily::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('admin.resources.scan_stat')
            ->setEntityLabelInPlural('admin.resources.scan_stats')
            ->setDefaultSort(['statDate' => 'DESC']);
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
        yield DateField::new('statDate', 'admin.fields.stat_date');
        yield ChoiceField::new('source', 'admin.fields.source')->setChoices($choices)->renderAsBadges();
        yield IntegerField::new('humanScans', 'admin.fields.human_scans');
        yield IntegerField::new('botScans', 'admin.fields.bot_scans');
    }
}
