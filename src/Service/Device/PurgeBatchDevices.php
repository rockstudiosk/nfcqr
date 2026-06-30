<?php

declare(strict_types=1);

namespace App\Service\Device;

use App\Entity\ProductionBatch;
use Doctrine\ORM\EntityManagerInterface;

class PurgeBatchDevices
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    public function __invoke(ProductionBatch $batch): int
    {
        return $this->em->wrapInTransaction(function () use ($batch): int {
            $conn = $this->em->getConnection();

            $deviceIds = $conn->executeQuery(
                'SELECT id FROM devices WHERE batch_id = ?',
                [$batch->getId()],
            )->fetchFirstColumn();

            if ($deviceIds === []) {
                return 0;
            }

            $placeholders = implode(',', array_fill(0, count($deviceIds), '?'));

            $conn->executeStatement("DELETE FROM device_logs WHERE device_id IN ($placeholders)", $deviceIds);
            $conn->executeStatement("DELETE FROM redirects WHERE device_id IN ($placeholders)", $deviceIds);
            $conn->executeStatement("DELETE FROM activations WHERE device_id IN ($placeholders)", $deviceIds);

            return (int) $conn->executeStatement("DELETE FROM devices WHERE id IN ($placeholders)", $deviceIds);
        });
    }
}
