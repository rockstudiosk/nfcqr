<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\MilestoneAchievement;
use App\Entity\MilestoneRule;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class MilestoneAchievementRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, MilestoneAchievement::class);
    }

    public function save(MilestoneAchievement $entity, bool $flush = true): void
    {
        $this->getEntityManager()->persist($entity);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(MilestoneAchievement $entity, bool $flush = true): void
    {
        $this->getEntityManager()->remove($entity);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * @param list<int> $deviceIds
     * @return list<int>
     */
    public function firedDeviceIds(MilestoneRule $rule, array $deviceIds): array
    {
        if ($deviceIds === []) {
            return [];
        }

        $rows = $this->createQueryBuilder('m')
            ->select('IDENTITY(m.device) AS device_id')
            ->where('m.rule = :rule')
            ->andWhere('m.device IN (:deviceIds)')
            ->setParameter('rule', $rule)
            ->setParameter('deviceIds', $deviceIds)
            ->getQuery()
            ->getScalarResult();

        return array_map(static fn (array $row): int => (int) $row['device_id'], $rows);
    }
}
