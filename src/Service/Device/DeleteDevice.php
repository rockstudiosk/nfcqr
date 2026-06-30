<?php

declare(strict_types=1);

namespace App\Service\Device;

use App\Entity\Device;
use Doctrine\ORM\EntityManagerInterface;

class DeleteDevice
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    public function __invoke(Device $device): void
    {
        $this->em->wrapInTransaction(function () use ($device): void {
            $conn = $this->em->getConnection();
            $deviceId = $device->getId();

            $conn->executeStatement('DELETE FROM device_logs WHERE device_id = ?', [$deviceId]);
            $conn->executeStatement('DELETE FROM redirects WHERE device_id = ?', [$deviceId]);
            $conn->executeStatement('DELETE FROM scan_events WHERE device_id = ?', [$deviceId]);
            $conn->executeStatement('DELETE FROM scan_stats_daily WHERE device_id = ?', [$deviceId]);
            $conn->executeStatement('DELETE FROM activations WHERE device_id = ?', [$deviceId]);

            $this->em->remove($device);
            $this->em->flush();
        });
    }
}
