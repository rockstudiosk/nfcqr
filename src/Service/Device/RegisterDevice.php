<?php

declare(strict_types=1);

namespace App\Service\Device;

use App\Entity\Activation;
use App\Entity\Customer;
use App\Entity\Device;
use App\Enum\DeviceLogType;
use App\Enum\DeviceStatus;
use App\Enum\DeviceType;
use App\Enum\ProductForm;
use App\Exception\AlreadyOwnedException;
use App\Exception\DeviceNotFoundException;
use App\Exception\DeviceUnavailableException;
use App\Exception\QuotaExceededException;
use App\Repository\ActivationRepository;
use App\Repository\DeviceRepository;
use App\Repository\OrderItemRepository;
use App\Service\Support\PublicIdValidator;
use Doctrine\ORM\EntityManagerInterface;

class RegisterDevice
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly DeviceRepository $devices,
        private readonly OrderItemRepository $orderItems,
        private readonly ActivationRepository $activations,
        private readonly RecordDeviceLog $recordLog,
        private readonly PublicIdValidator $validator,
    ) {
    }

    public function __invoke(Customer $customer, string $publicId, bool $outOfRange = false): Activation
    {
        if (!$this->validator->isValid($publicId)) {
            throw new DeviceNotFoundException();
        }

        return $this->em->wrapInTransaction(function () use ($customer, $publicId, $outOfRange): Activation {
            $device = $this->devices->findOneByPublicId($publicId);

            if ($device === null) {
                throw new DeviceNotFoundException();
            }

            if (in_array($device->getStatus(), [DeviceStatus::Blocked, DeviceStatus::Retired], true)) {
                throw new DeviceUnavailableException();
            }

            if ($device->getStatus() !== DeviceStatus::Generated) {
                throw new AlreadyOwnedException();
            }

            $orderItem = null;
            if (!$outOfRange) {
                $orderItem = $this->reserveQuota($customer, $device->getDeviceType(), $device->getProductForm());

                if ($orderItem === null) {
                    throw new QuotaExceededException();
                }
            }

            $claimed = $this->devices->claimGenerated((int) $device->getId());

            if ($claimed === 0) {
                throw new AlreadyOwnedException();
            }

            $activation = new Activation();
            $activation->setDevice($device)
                ->setCustomer($customer)
                ->setOrderItem($orderItem)
                ->setRegisteredAt(new \DateTimeImmutable());
            $this->em->persist($activation);
            $this->em->flush();

            $this->em->refresh($device);
            $device->setStatus(DeviceStatus::Registered);

            ($this->recordLog)($device, DeviceLogType::Registered, activation: $activation);

            return $activation;
        });
    }

    private function reserveQuota(Customer $customer, DeviceType $type, ProductForm $form): ?\App\Entity\OrderItem
    {
        $candidateIds = $this->orderItems->quotaCandidateIds($customer, $type, $form);

        foreach ($candidateIds as $candidateId) {
            $item = $this->orderItems->find($candidateId, \Doctrine\DBAL\LockMode::PESSIMISTIC_WRITE);

            if ($item === null) {
                continue;
            }

            $used = $this->activations->countActiveForOrderItem($item);

            if ($used < $item->getQuantity()) {
                return $item;
            }
        }

        return null;
    }
}
