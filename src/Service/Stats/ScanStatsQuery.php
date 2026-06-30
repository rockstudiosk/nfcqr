<?php

declare(strict_types=1);

namespace App\Service\Stats;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Platforms\SQLitePlatform;
use Doctrine\DBAL\Query\QueryBuilder;

class ScanStatsQuery
{
    public function __construct(private readonly Connection $connection)
    {
    }

    /**
     * @param array<string, mixed> $filters
     */
    public function base(array $filters): QueryBuilder
    {
        [$from, $until] = $this->range($filters);
        $untilExclusive = (new \DateTimeImmutable($until))->modify('+1 day')->format('Y-m-d');

        $qb = $this->connection->createQueryBuilder()
            ->from('scan_stats_daily', 's')
            ->join('s', 'devices', 'd', 'd.id = s.device_id')
            ->where('s.stat_date >= :from')
            ->andWhere('s.stat_date < :until')
            ->setParameter('from', $from)
            ->setParameter('until', $untilExclusive);

        $dimensions = [
            'device_type' => 'd.device_type',
            'product_form' => 'd.product_form',
            'country' => 'd.country',
            'source' => 's.source',
        ];

        foreach ($dimensions as $key => $column) {
            if (!empty($filters[$key])) {
                $qb->andWhere(sprintf('%s = :%s', $column, $key))
                    ->setParameter($key, $filters[$key]);
            }
        }

        return $qb;
    }

    /**
     * @param array<string, mixed> $filters
     * @return array{0: string, 1: string}
     */
    public function range(array $filters): array
    {
        $from = !empty($filters['from'])
            ? (new \DateTimeImmutable($filters['from']))->format('Y-m-d')
            : (new \DateTimeImmutable('-30 days'))->format('Y-m-d');

        $until = !empty($filters['until'])
            ? (new \DateTimeImmutable($filters['until']))->format('Y-m-d')
            : (new \DateTimeImmutable('today'))->format('Y-m-d');

        return [$from, $until];
    }

    /**
     * @param array<string, mixed> $filters
     */
    public function scansSum(array $filters): string
    {
        return match ($filters['bot'] ?? 'all') {
            'human' => 'COALESCE(SUM(s.human_scans), 0)',
            'bot' => 'COALESCE(SUM(s.bot_scans), 0)',
            default => 'COALESCE(SUM(s.human_scans + s.bot_scans), 0)',
        };
    }

    public function bucketExpr(string $granularity): string
    {
        $sqlite = $this->connection->getDatabasePlatform() instanceof SQLitePlatform;

        return match ($granularity) {
            'week' => $sqlite ? "strftime('%Y-W%W', s.stat_date)" : "DATE_FORMAT(s.stat_date, '%x-W%v')",
            'month' => $sqlite ? "strftime('%Y-%m', s.stat_date)" : "DATE_FORMAT(s.stat_date, '%Y-%m')",
            'year' => $sqlite ? "strftime('%Y', s.stat_date)" : "DATE_FORMAT(s.stat_date, '%Y')",
            default => $sqlite ? "strftime('%Y-%m-%d', s.stat_date)" : "DATE_FORMAT(s.stat_date, '%Y-%m-%d')",
        };
    }
}
