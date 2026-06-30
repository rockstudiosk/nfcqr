<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\AllowedTarget;
use App\Entity\Customer;
use App\Entity\Order;
use App\Entity\OrderItem;
use App\Entity\ScanStatsDaily;
use App\Entity\User;
use App\Enum\DeviceType;
use App\Enum\OrderStatus;
use App\Enum\ProductForm;
use App\Enum\ScanSource;
use App\Service\Commerce\IssueActivationCode;
use App\Service\Device\GenerateBatch;
use App\Service\Device\RegisterDevice;
use App\Service\Device\SetRedirect;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(name: 'app:demo-seed', description: 'Seed demo data for local testing (admin user, devices, a customer with a login code).')]
class DemoSeedCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UserPasswordHasherInterface $hasher,
        private readonly GenerateBatch $generateBatch,
        private readonly RegisterDevice $registerDevice,
        private readonly SetRedirect $setRedirect,
        private readonly IssueActivationCode $issueActivationCode,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $admin = new User();
        $admin->setName('Admin')
            ->setEmail('admin@demo.com')
            ->setCreatedAt(new \DateTimeImmutable())
            ->setUpdatedAt(new \DateTimeImmutable());
        $admin->setPassword($this->hasher->hashPassword($admin, 'password'));
        $this->em->persist($admin);

        foreach ([
            [DeviceType::FB, 'facebook.com'],
            [DeviceType::FB, '*.facebook.com'],
            [DeviceType::GR, 'google.com'],
            [DeviceType::GR, '*.google.com'],
            [DeviceType::WEB, 'example.com'],
        ] as [$type, $pattern]) {
            $target = new AllowedTarget();
            $target->setDeviceType($type)->setDomainPattern($pattern);
            $this->em->persist($target);
        }

        $this->em->flush();

        $batch = ($this->generateBatch)(
            label: 'Demo batch SK',
            deviceType: DeviceType::FB,
            productForm: ProductForm::Stand,
            country: 'SK',
            quantity: 5,
        );

        $customer = new Customer();
        $customer->setShopifyCustomerId(1001)
            ->setEmail('demo@demo.com')
            ->setName('Demo Customer')
            ->setLocale('sk');
        $this->em->persist($customer);

        $order = new Order();
        $order->setShopifyOrderId(5001)
            ->setCustomer($customer)
            ->setStatus(OrderStatus::Paid)
            ->setFulfilledAt(new \DateTimeImmutable('-10 days'));
        $this->em->persist($order);

        $item = new OrderItem();
        $item->setOrder($order)
            ->setDeviceType(DeviceType::FB)
            ->setProductForm(ProductForm::Stand)
            ->setQuantity(3);
        $this->em->persist($item);
        $this->em->flush();

        $code = ($this->issueActivationCode)($customer);

        $devices = $this->em->getRepository(\App\Entity\Device::class)
            ->findBy(['batch' => $batch], ['id' => 'ASC']);
        $firstDevice = $devices[0];

        $activation = ($this->registerDevice)($customer, $firstDevice->getPublicId());
        $activation->setLabel('Front desk');
        $this->em->flush();

        ($this->setRedirect)($firstDevice, 'https://facebook.com/demo');

        for ($daysAgo = 0; $daysAgo < 14; $daysAgo++) {
            $stat = new ScanStatsDaily();
            $stat->setDevice($firstDevice)
                ->setStatDate(new \DateTimeImmutable("-{$daysAgo} days"))
                ->setSource(ScanSource::Qr)
                ->setHumanScans(random_int(5, 40))
                ->setBotScans(random_int(0, 6));
            $this->em->persist($stat);
        }
        $this->em->flush();

        $io->success('Demo data seeded.');
        $io->definitionList(
            ['Admin login' => 'admin@demo.com / password  →  /admin'],
            ['Customer login code (API)' => $code],
            ['Registered device' => $firstDevice->getPublicId().' (live → facebook.com/demo)'],
            ['Unregistered devices' => implode(', ', array_map(
                static fn ($d) => $d->getPublicId(),
                array_slice($devices, 1),
            ))],
        );

        return Command::SUCCESS;
    }
}
