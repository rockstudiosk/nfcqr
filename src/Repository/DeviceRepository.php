<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Customer;
use App\Entity\Device;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class DeviceRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Device::class);
    }

    public function save(Device $entity, bool $flush = true): void
    {
        $this->getEntityManager()->persist($entity);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(Device $entity, bool $flush = true): void
    {
        $this->getEntityManager()->remove($entity);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function findOneByPublicId(string $publicId): ?Device
    {
        return $this->findOneBy(['publicId' => $publicId]);
    }

    /**
     * @return list<Device>
     */
    public function findOwnedByCustomer(Customer $customer): array
    {
        return $this->createQueryBuilder('d')
            ->innerJoin('d.activations', 'a', 'WITH', 'a.deactivatedAt IS NULL AND a.customer = :customer')
            ->setParameter('customer', $customer)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return list<int>
     */
    public function ownedDeviceIds(Customer $customer, ?int $deviceId = null): array
    {
        $qb = $this->createQueryBuilder('d')
            ->select('d.id')
            ->innerJoin('d.activations', 'a', 'WITH', 'a.deactivatedAt IS NULL AND a.customer = :customer')
            ->setParameter('customer', $customer);

        if ($deviceId !== null) {
            $qb->andWhere('d.id = :deviceId')->setParameter('deviceId', $deviceId);
        }

        return array_map(static fn (array $row): int => (int) $row['id'], $qb->getQuery()->getScalarResult());
    }

    public function claimGenerated(int $deviceId): int
    {
        return (int) $this->createQueryBuilder('d')
            ->update()
            ->set('d.status', ':registered')
            ->where('d.id = :id')
            ->andWhere('d.status = :generated')
            ->setParameter('registered', \App\Enum\DeviceStatus::Registered->value)
            ->setParameter('generated', \App\Enum\DeviceStatus::Generated->value)
            ->setParameter('id', $deviceId)
            ->getQuery()
            ->execute();
    }
}
