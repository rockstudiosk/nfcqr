<?php

declare(strict_types=1);

namespace App\Service\Device;

use App\Entity\Device;
use App\Enum\DeviceLogType;
use App\Enum\DeviceStatus;
use Doctrine\ORM\EntityManagerInterface;

class BlockDevice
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
            $device->setStatus(DeviceStatus::Blocked);
            $this->em->flush();

            ($this->queueKvOutbox)($device->getPublicId(), ['s' => 'blocked']);

            ($this->recordLog)(
                $device,
                DeviceLogType::Blocked,
                description: $reason,
                activation: $device->getCurrentActivation(),
            );
        });
    }
}
