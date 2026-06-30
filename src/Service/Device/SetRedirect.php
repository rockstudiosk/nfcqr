<?php

declare(strict_types=1);

namespace App\Service\Device;

use App\Entity\Device;
use App\Entity\Redirect;
use App\Enum\DeviceLogType;
use App\Enum\DeviceStatus;
use App\Exception\DeviceUnavailableException;
use App\Exception\TargetNotAllowedException;
use App\Service\Support\AllowlistValidator;
use Doctrine\ORM\EntityManagerInterface;

class SetRedirect
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly AllowlistValidator $allowlist,
        private readonly RecordDeviceLog $recordLog,
        private readonly QueueKvOutbox $queueKvOutbox,
    ) {
    }

    public function __invoke(Device $device, string $targetUrl): Redirect
    {
        if (in_array($device->getStatus(), [DeviceStatus::Blocked, DeviceStatus::Retired, DeviceStatus::Generated], true)) {
            throw new DeviceUnavailableException();
        }

        $targetUrl = trim($targetUrl);
        $host = $this->allowlist->validate($device->getDeviceType(), $targetUrl);

        return $this->em->wrapInTransaction(function () use ($device, $targetUrl, $host): Redirect {
            $previous = $device->getActiveRedirect();

            if ($previous !== null) {
                $previous->setIsActive(false)->setDeactivatedAt(new \DateTimeImmutable());
                $this->em->flush();
            }

            $redirect = new Redirect();
            $redirect->setDevice($device)
                ->setTargetUrl($targetUrl)
                ->setTargetDomain($host)
                ->setIsActive(true);
            $this->em->persist($redirect);
            $device->getRedirects()->add($redirect);

            $wasLive = $device->getStatus() === DeviceStatus::Live;

            if (!$wasLive) {
                $device->setStatus(DeviceStatus::Live);
            }
            $this->em->flush();

            ($this->queueKvOutbox)($device->getPublicId(), ['t' => $targetUrl, 's' => 'live']);

            ($this->recordLog)(
                $device,
                $wasLive ? DeviceLogType::RedirectChanged : DeviceLogType::RedirectSet,
                description: $host,
                activation: $device->getCurrentActivation(),
                meta: ['from' => $previous?->getTargetUrl(), 'to' => $targetUrl],
            );

            return $redirect;
        });
    }
}
