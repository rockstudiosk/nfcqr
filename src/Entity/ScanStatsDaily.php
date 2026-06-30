<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\ScanSource;
use App\Repository\ScanStatsDailyRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ScanStatsDailyRepository::class)]
#[ORM\Table(name: 'scan_stats_daily')]
#[ORM\UniqueConstraint(name: 'scan_stats_daily_device_id_stat_date_source_unique', columns: ['device_id', 'stat_date', 'source'])]
class ScanStatsDaily
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: Types::BIGINT)]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Device::class, inversedBy: 'scanStats')]
    #[ORM\JoinColumn(name: 'device_id', referencedColumnName: 'id', nullable: false)]
    private ?Device $device = null;

    #[ORM\Column(name: 'stat_date', type: Types::DATE_IMMUTABLE)]
    private \DateTimeImmutable $statDate;

    #[ORM\Column(length: 16, enumType: ScanSource::class)]
    private ScanSource $source = ScanSource::Unknown;

    #[ORM\Column(name: 'human_scans', type: Types::INTEGER)]
    private int $humanScans = 0;

    #[ORM\Column(name: 'bot_scans', type: Types::INTEGER)]
    private int $botScans = 0;

    public function __construct()
    {
        $this->statDate = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDevice(): ?Device
    {
        return $this->device;
    }

    public function setDevice(?Device $device): static
    {
        $this->device = $device;

        return $this;
    }

    public function getStatDate(): \DateTimeImmutable
    {
        return $this->statDate;
    }

    public function setStatDate(\DateTimeImmutable $statDate): static
    {
        $this->statDate = $statDate;

        return $this;
    }

    public function getSource(): ScanSource
    {
        return $this->source;
    }

    public function setSource(ScanSource $source): static
    {
        $this->source = $source;

        return $this;
    }

    public function getHumanScans(): int
    {
        return $this->humanScans;
    }

    public function setHumanScans(int $humanScans): static
    {
        $this->humanScans = $humanScans;

        return $this;
    }

    public function getBotScans(): int
    {
        return $this->botScans;
    }

    public function setBotScans(int $botScans): static
    {
        $this->botScans = $botScans;

        return $this;
    }
}
