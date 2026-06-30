<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Customer;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class CustomerRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Customer::class);
    }

    public function save(Customer $entity, bool $flush = true): void
    {
        $this->getEntityManager()->persist($entity);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * @return list<array{device_type: string, product_form: string, quantity: int, used: int, remaining: int}>
     */
    public function entitlements(Customer $customer): array
    {
        $conn = $this->getEntityManager()->getConnection();

        $sql = <<<'SQL'
            SELECT oi.device_type AS device_type,
                   oi.product_form AS product_form,
                   SUM(oi.quantity) AS quantity,
                   COALESCE(SUM(ac.used_count), 0) AS used
            FROM order_items oi
            JOIN orders o ON o.id = oi.order_id
            LEFT JOIN (
                SELECT order_item_id, COUNT(*) AS used_count
                FROM activations
                WHERE deactivated_at IS NULL
                GROUP BY order_item_id
            ) ac ON ac.order_item_id = oi.id
            WHERE o.customer_id = :customerId
            GROUP BY oi.device_type, oi.product_form
            SQL;

        $rows = $conn->executeQuery($sql, ['customerId' => $customer->getId()])->fetchAllAssociative();

        return array_map(static function (array $row): array {
            $quantity = (int) $row['quantity'];
            $used = (int) $row['used'];

            return [
                'device_type' => (string) $row['device_type'],
                'product_form' => (string) $row['product_form'],
                'quantity' => $quantity,
                'used' => $used,
                'remaining' => max(0, $quantity - $used),
            ];
        }, $rows);
    }
}
