<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\AllowedTarget;
use App\Entity\Customer;
use App\Entity\Device;
use App\Entity\MilestoneRule;
use App\Entity\Order;
use App\Entity\ProductionBatch;
use App\Entity\Redirect;
use App\Entity\ScanEvent;
use App\Entity\ScanStatsDaily;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[AdminDashboard(routePath: '/admin', routeName: 'admin_dashboard')]
#[IsGranted('ROLE_ADMIN')]
class DashboardController extends AbstractDashboardController
{
    public function index(): Response
    {
        return $this->render('admin/dashboard.html.twig');
    }

    public function configureDashboard(): Dashboard
    {
        return Dashboard::new()
            ->setTitle('Demo Portal')
            ->setFaviconPath('favicon.ico')
            ->renderContentMaximized();
    }

    public function configureMenuItems(): iterable
    {
        yield MenuItem::linkToDashboard('admin.navigation.dashboard', 'fa fa-gauge');

        yield MenuItem::section('admin.navigation.production');
        yield MenuItem::linkToCrud('admin.resources.devices', 'fa fa-qrcode', Device::class);
        yield MenuItem::linkToCrud('admin.resources.production_batches', 'fa fa-boxes-stacked', ProductionBatch::class);

        yield MenuItem::section('admin.navigation.commerce');
        yield MenuItem::linkToCrud('admin.resources.customers', 'fa fa-users', Customer::class);
        yield MenuItem::linkToCrud('admin.resources.orders', 'fa fa-receipt', Order::class);

        yield MenuItem::section('admin.navigation.tracking');
        yield MenuItem::linkToCrud('admin.resources.scan_events', 'fa fa-wave-square', ScanEvent::class);
        yield MenuItem::linkToCrud('admin.resources.scan_stats', 'fa fa-chart-column', ScanStatsDaily::class);

        yield MenuItem::section('admin.navigation.configuration');
        yield MenuItem::linkToCrud('admin.resources.redirects', 'fa fa-signal', Redirect::class);
        yield MenuItem::linkToCrud('admin.resources.allowed_targets', 'fa fa-shield-halved', AllowedTarget::class);
        yield MenuItem::linkToCrud('admin.resources.milestone_rules', 'fa fa-trophy', MilestoneRule::class);
    }
}
