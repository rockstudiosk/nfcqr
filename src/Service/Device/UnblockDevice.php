<?php

declare(strict_types=1);

namespace App\Service\Device;

use App\Entity\Device;
use App\Enum\DeviceLogType;
use App\Enum\DeviceStatus;
use Doctrine\ORM\EntityManagerInterface;

class UnblockDevice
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
            $redirect = $device->getActiveRedirect();

            $device->setStatus($redirect !== null ? DeviceStatus::Live : DeviceStatus::Registered);
            $this->em->flush();

            $payload = $redirect !== null
                ? ['t' => $redirect->getTargetUrl(), 's' => 'live']
                : ['s' => 'registered'];

            ($this->queueKvOutbox)($device->getPublicId(), $payload);

            ($this->recordLog)(
                $device,
                DeviceLogType::Unblocked,
                description: $reason,
                activation: $device->getCurrentActivation(),
            );
        });
    }
}
