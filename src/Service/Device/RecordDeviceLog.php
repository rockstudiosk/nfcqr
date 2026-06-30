<?php

declare(strict_types=1);

namespace App\Service\Device;

use App\Entity\Activation;
use App\Entity\Device;
use App\Entity\DeviceLog;
use App\Enum\DeviceLogType;
use Doctrine\ORM\EntityManagerInterface;

class RecordDeviceLog
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    /**
     * @param array<string, mixed>|null $meta
     */
    public function __invoke(
        Device $device,
        DeviceLogType $type,
        ?string $description = null,
        ?Activation $activation = null,
        ?array $meta = null,
        ?\DateTimeImmutable $occurredAt = null,
    ): DeviceLog {
        $log = new DeviceLog();
        $log->setDevice($device)
            ->setActivation($activation)
            ->setType($type)
            ->setDescription($description)
            ->setMeta($meta)
            ->setOccurredAt($occurredAt ?? new \DateTimeImmutable());

        $this->em->persist($log);
        $this->em->flush();

        return $log;
    }
}
