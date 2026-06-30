<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\ActivationToken;
use App\Entity\Customer;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class ActivationTokenRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ActivationToken::class);
    }

    public function save(ActivationToken $entity, bool $flush = true): void
    {
        $this->getEntityManager()->persist($entity);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function findOneByHash(string $hash): ?ActivationToken
    {
        return $this->findOneBy(['tokenHash' => $hash]);
    }

    public function revokeAllFor(Customer $customer, \DateTimeImmutable $at): void
    {
        $this->createQueryBuilder('t')
            ->update()
            ->set('t.revokedAt', ':at')
            ->where('t.customer = :customer')
            ->andWhere('t.revokedAt IS NULL')
            ->setParameter('at', $at)
            ->setParameter('customer', $customer)
            ->getQuery()
            ->execute();
    }
}
