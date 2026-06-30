<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Device;
use App\Entity\ScanStatsDaily;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class ScanStatsDailyRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ScanStatsDaily::class);
    }

    public function save(ScanStatsDaily $entity, bool $flush = true): void
    {
        $this->getEntityManager()->persist($entity);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * @return array{totals: array{human: int, bot: int}, series: list<array{date: string, human: int, bot: int}>}
     */
    public function deviceSeries(Device $device, int $days): array
    {
        $start = (new \DateTimeImmutable('today'))->modify('-'.($days - 1).' days')->format('Y-m-d');

        $rows = $this->createQueryBuilder('s')
            ->select('s.statDate AS stat_date', 's.humanScans AS human', 's.botScans AS bot')
            ->where('s.device = :device')
            ->andWhere('s.statDate >= :start')
            ->setParameter('device', $device)
            ->setParameter('start', $start)
            ->getQuery()
            ->getArrayResult();

        $series = [];
        $totalHuman = 0;
        $totalBot = 0;

        foreach ($rows as $row) {
            $date = $row['stat_date'] instanceof \DateTimeInterface
                ? $row['stat_date']->format('Y-m-d')
                : (string) $row['stat_date'];
            $human = (int) $row['human'];
            $bot = (int) $row['bot'];

            if (!isset($series[$date])) {
                $series[$date] = ['date' => $date, 'human' => 0, 'bot' => 0];
            }
            $series[$date]['human'] += $human;
            $series[$date]['bot'] += $bot;
            $totalHuman += $human;
            $totalBot += $bot;
        }

        ksort($series);

        return [
            'totals' => ['human' => $totalHuman, 'bot' => $totalBot],
            'series' => array_values($series),
        ];
    }

    /**
     * @return array<int, int>
     */
    public function deviceHumanTotalsAtLeast(int $threshold): array
    {
        $rows = $this->createQueryBuilder('s')
            ->select('IDENTITY(s.device) AS device_id', 'SUM(s.humanScans) AS total')
            ->groupBy('s.device')
            ->having('SUM(s.humanScans) >= :threshold')
            ->setParameter('threshold', $threshold)
            ->getQuery()
            ->getArrayResult();

        $totals = [];
        foreach ($rows as $row) {
            $totals[(int) $row['device_id']] = (int) $row['total'];
        }

        return $totals;
    }
}
