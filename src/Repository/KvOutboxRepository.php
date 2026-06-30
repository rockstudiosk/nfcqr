<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\KvOutbox;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class KvOutboxRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, KvOutbox::class);
    }

    public function save(KvOutbox $entity, bool $flush = true): void
    {
        $this->getEntityManager()->persist($entity);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function maxVersionFor(string $publicId): int
    {
        $max = $this->createQueryBuilder('k')
            ->select('MAX(k.version)')
            ->where('k.publicId = :publicId')
            ->setParameter('publicId', $publicId)
            ->getQuery()
            ->getSingleScalarResult();

        return (int) $max;
    }

    /**
     * @return list<KvOutbox>
     */
    public function pending(): array
    {
        return $this->createQueryBuilder('k')
            ->where('k.status = :pending')
            ->setParameter('pending', 'pending')
            ->orderBy('k.id', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
