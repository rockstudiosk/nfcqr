<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Controller\Admin\Field\EnumChoiceField;
use App\Entity\Order;
use App\Enum\OrderStatus;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;

class OrderCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Order::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('admin.resources.order')
            ->setEntityLabelInPlural('admin.resources.orders')
            ->setDefaultSort(['syncedAt' => 'DESC'])
            ->setSearchFields(['shopifyOrderId']);
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions
            ->disable(Action::NEW, Action::DELETE)
            ->add(Crud::PAGE_INDEX, Action::DETAIL);
    }

    public function configureFields(string $pageName): iterable
    {
        yield IntegerField::new('shopifyOrderId', 'admin.fields.shopify_id');
        yield AssociationField::new('customer', 'admin.fields.customer');
        yield EnumChoiceField::new('status', 'admin.fields.status', OrderStatus::class)
            ->renderAsBadges();
        yield DateTimeField::new('fulfilledAt', 'admin.fields.fulfilled_at')->hideOnIndex();
        yield DateTimeField::new('syncedAt', 'admin.fields.synced_at');
    }
}
