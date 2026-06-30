<?php

declare(strict_types=1);

namespace App\Service\Device;

use App\Entity\Customer;
use App\Entity\Device;
use App\Enum\DeviceStatus;
use App\Exception\DeviceUnavailableException;
use Doctrine\ORM\EntityManagerInterface;

class ActivateDevice
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly RegisterDevice $register,
        private readonly SetRedirect $setRedirect,
    ) {
    }

    public function __invoke(Customer $customer, Device $device, string $targetUrl, bool $outOfRange = false): void
    {
        $this->em->wrapInTransaction(function () use ($customer, $device, $targetUrl, $outOfRange): void {
            if ($device->getStatus() === DeviceStatus::Generated) {
                ($this->register)($customer, $device->getPublicId(), $outOfRange);
                $this->em->refresh($device);
            } elseif (!($device->getStatus() === DeviceStatus::Registered
                && $device->getCurrentActivation()?->getCustomer()?->getId() === $customer->getId())) {
                throw new DeviceUnavailableException();
            }

            ($this->setRedirect)($device, $targetUrl);
        });
    }
}
