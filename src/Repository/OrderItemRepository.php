<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Customer;
use App\Entity\OrderItem;
use App\Enum\DeviceType;
use App\Enum\ProductForm;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class OrderItemRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, OrderItem::class);
    }

    /**
     * @return list<int>
     */
    public function quotaCandidateIds(Customer $customer, DeviceType $type, ProductForm $form): array
    {
        $rows = $this->createQueryBuilder('oi')
            ->select('oi.id')
            ->innerJoin('oi.order', 'o')
            ->where('o.customer = :customer')
            ->andWhere('oi.deviceType = :type')
            ->andWhere('oi.productForm = :form')
            ->setParameter('customer', $customer)
            ->setParameter('type', $type)
            ->setParameter('form', $form)
            ->orderBy('o.createdAt', 'ASC')
            ->addOrderBy('oi.id', 'ASC')
            ->getQuery()
            ->getScalarResult();

        return array_map(static fn (array $row): int => (int) $row['id'], $rows);
    }
}
