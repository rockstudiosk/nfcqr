<?php

declare(strict_types=1);

namespace App\Service\Stats;

use App\Entity\Customer;
use App\Repository\DeviceRepository;
use Doctrine\DBAL\Query\QueryBuilder;

class CustomerScanStatsQuery
{
    public function __construct(
        private readonly ScanStatsQuery $scanStats,
        private readonly DeviceRepository $devices,
    ) {
    }

    /**
     * @param array<string, mixed> $filters
     */
    public function base(Customer $customer, array $filters): QueryBuilder
    {
        $deviceIds = $this->devices->ownedDeviceIds($customer, $filters['device_id'] ?? null);

        $qb = $this->scanStats->base($filters);

        if ($deviceIds === []) {
            return $qb->andWhere('1 = 0');
        }

        return $qb->andWhere('s.device_id IN (:ownedDeviceIds)')
            ->setParameter('ownedDeviceIds', $deviceIds, \Doctrine\DBAL\ArrayParameterType::INTEGER);
    }
}
