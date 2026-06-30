<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Customer;
use App\Service\Commerce\IssueActivationCode;
use App\Service\Mail\ActivationCodeMailer;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;

class CustomerCrudController extends AbstractCrudController
{
    public function __construct(
        private readonly IssueActivationCode $issueActivationCode,
        private readonly ActivationCodeMailer $mailer,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return Customer::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('admin.resources.customer')
            ->setEntityLabelInPlural('admin.resources.customers')
            ->setDefaultSort(['createdAt' => 'DESC'])
            ->setSearchFields(['name', 'email', 'shopifyCustomerId']);
    }

    public function configureActions(Actions $actions): Actions
    {
        $sendCode = Action::new('sendActivationCode', 'admin.actions.send_activation_code', 'fa fa-key')
            ->linkToCrudAction('sendActivationCode');

        return $actions
            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            ->add(Crud::PAGE_INDEX, $sendCode)
            ->add(Crud::PAGE_DETAIL, $sendCode);
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('name', 'admin.fields.name');
        yield EmailField::new('email', 'admin.fields.email');
        yield TextField::new('locale', 'admin.fields.locale')->hideOnIndex();
        yield IntegerField::new('shopifyCustomerId', 'admin.fields.shopify_id')->hideOnIndex();
        yield DateTimeField::new('createdAt', 'admin.fields.created_at')->hideOnForm();
        yield DateTimeField::new('deletedAt', 'admin.fields.deleted_at')->onlyOnDetail();
    }

    public function sendActivationCode(AdminContext $context, AdminUrlGenerator $urlGenerator): Response
    {
        $customer = $context->getEntity()->getInstance();

        if ($customer instanceof Customer) {
            $code = ($this->issueActivationCode)($customer);
            $this->mailer->send($customer, $code);
            $this->addFlash('success', 'admin.flash.activation_code_sent');
        }

        $url = $urlGenerator->setController(self::class)->setAction(Action::INDEX)->generateUrl();

        return new RedirectResponse($url);
    }
}
