<?php

declare(strict_types=1);

namespace App\Service\Device;

use App\Entity\Redirect;
use App\Enum\DeviceLogType;
use App\Enum\DeviceStatus;
use Doctrine\ORM\EntityManagerInterface;

class RecordRedirectChange
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly RecordDeviceLog $recordLog,
        private readonly QueueKvOutbox $queueKvOutbox,
    ) {
    }

    public function __invoke(Redirect $redirect, bool $isChange = false): void
    {
        if (!$redirect->isActive()) {
            return;
        }

        $device = $redirect->getDevice();
        if ($device === null) {
            return;
        }

        $this->em->wrapInTransaction(function () use ($device, $redirect, $isChange): void {
            $type = $isChange || $device->getRedirects()->count() > 1
                ? DeviceLogType::RedirectChanged
                : DeviceLogType::RedirectSet;

            if ($device->getStatus() !== DeviceStatus::Live) {
                $device->setStatus(DeviceStatus::Live);
                $this->em->flush();
            }

            ($this->queueKvOutbox)($device->getPublicId(), ['t' => $redirect->getTargetUrl(), 's' => 'live']);

            ($this->recordLog)(
                $device,
                $type,
                description: $redirect->getTargetDomain(),
                activation: $device->getCurrentActivation(),
                meta: ['to' => $redirect->getTargetUrl()],
            );
        });
    }
}
