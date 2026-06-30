<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Redirect;
use App\Service\Device\RecordRedirectChange;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

class RedirectCrudController extends AbstractCrudController
{
    public function __construct(private readonly RecordRedirectChange $recordRedirectChange)
    {
    }

    public static function getEntityFqcn(): string
    {
        return Redirect::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('admin.resources.redirect')
            ->setEntityLabelInPlural('admin.resources.redirects')
            ->setDefaultSort(['createdAt' => 'DESC']);
    }

    public function configureFields(string $pageName): iterable
    {
        yield AssociationField::new('device', 'admin.fields.device');
        yield TextField::new('targetUrl', 'admin.fields.target_url');
        yield TextField::new('targetDomain', 'admin.fields.target_domain')
            ->setDisabled()
            ->hideWhenCreating();
        yield BooleanField::new('isActive', 'admin.fields.is_active');
        yield DateTimeField::new('deactivatedAt', 'admin.fields.deactivated_at')->hideOnIndex();
    }

    public function persistEntity(EntityManagerInterface $entityManager, mixed $entityInstance): void
    {
        if ($entityInstance instanceof Redirect) {
            $entityInstance->setTargetDomain(Redirect::hostFromUrl($entityInstance->getTargetUrl()) ?? '');
        }

        parent::persistEntity($entityManager, $entityInstance);

        if ($entityInstance instanceof Redirect) {
            ($this->recordRedirectChange)($entityInstance, false);
        }
    }

    public function updateEntity(EntityManagerInterface $entityManager, mixed $entityInstance): void
    {
        if ($entityInstance instanceof Redirect) {
            $entityInstance->setTargetDomain(Redirect::hostFromUrl($entityInstance->getTargetUrl()) ?? '');
        }

        parent::updateEntity($entityManager, $entityInstance);

        if ($entityInstance instanceof Redirect) {
            ($this->recordRedirectChange)($entityInstance, true);
        }
    }
}
