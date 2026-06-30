<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\ProductionBatch;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

class ProductionBatchCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return ProductionBatch::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('admin.resources.production_batch')
            ->setEntityLabelInPlural('admin.resources.production_batches')
            ->setDefaultSort(['createdAt' => 'DESC'])
            ->setSearchFields(['label']);
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('label', 'admin.fields.label');
        yield DateField::new('manufacturedAt', 'admin.fields.manufactured_at');
        yield DateTimeField::new('receivedAt', 'admin.fields.received_at');
        yield TextareaField::new('notes', 'admin.fields.notes')->hideOnIndex();
        yield DateTimeField::new('createdAt', 'admin.fields.created_at')->hideOnForm();
    }
}
