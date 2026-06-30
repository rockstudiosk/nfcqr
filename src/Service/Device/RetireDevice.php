<?php

declare(strict_types=1);

namespace App\Service\Device;

use App\Entity\Device;
use App\Enum\DeviceLogType;
use App\Enum\DeviceStatus;
use Doctrine\ORM\EntityManagerInterface;

class RetireDevice
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly RecordDeviceLog $recordLog,
        private readonly QueueKvOutbox $queueKvOutbox,
    ) {
    }

    public function __invoke(Device $device, ?string $reason = null): void
    {
        $this->em->wrapInTransaction(function () use ($device, $reason): void {
            $activation = $device->getCurrentActivation();
            $now = new \DateTimeImmutable();

            foreach ($device->getRedirects() as $redirect) {
                if ($redirect->isActive()) {
                    $redirect->setIsActive(false)->setDeactivatedAt($now);
                }
            }

            $device->setStatus(DeviceStatus::Retired);
            $this->em->flush();

            ($this->queueKvOutbox)($device->getPublicId(), ['s' => 'retired']);

            ($this->recordLog)(
                $device,
                DeviceLogType::Retired,
                description: $reason,
                activation: $activation,
            );

            if ($activation !== null) {
                $activation->setDeactivatedAt($now)->setDeactivationReason('retired');
                $this->em->flush();
            }
        });
    }
}
