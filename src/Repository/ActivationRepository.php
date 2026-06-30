<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Activation;
use App\Entity\OrderItem;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class ActivationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Activation::class);
    }

    public function save(Activation $entity, bool $flush = true): void
    {
        $this->getEntityManager()->persist($entity);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function countActiveForOrderItem(OrderItem $orderItem): int
    {
        return (int) $this->createQueryBuilder('a')
            ->select('COUNT(a.id)')
            ->where('a.orderItem = :orderItem')
            ->andWhere('a.deactivatedAt IS NULL')
            ->setParameter('orderItem', $orderItem)
            ->getQuery()
            ->getSingleScalarResult();
    }
}
