<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\ScanSource;
use App\Repository\ScanEventRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ScanEventRepository::class)]
#[ORM\Table(name: 'scan_events')]
#[ORM\Index(name: 'idx_device', columns: ['device_id', 'scanned_at'])]
class ScanEvent
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: Types::BIGINT)]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Device::class, inversedBy: 'scanEvents')]
    #[ORM\JoinColumn(name: 'device_id', referencedColumnName: 'id', nullable: false)]
    private ?Device $device = null;

    #[ORM\Column(name: 'scanned_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $scannedAt;

    #[ORM\Column(length: 16, enumType: ScanSource::class)]
    private ScanSource $source = ScanSource::Unknown;

    #[ORM\Column(name: 'is_bot', type: Types::BOOLEAN)]
    private bool $isBot = false;

    #[ORM\Column(name: 'ua_family', length: 64, nullable: true)]
    private ?string $uaFamily = null;

    #[ORM\Column(name: 'country_code', length: 2, nullable: true, options: ['fixed' => true])]
    private ?string $countryCode = null;

    public function __construct()
    {
        $this->scannedAt = new \DateTimeImmutable();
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

    public function getScannedAt(): \DateTimeImmutable
    {
        return $this->scannedAt;
    }

    public function setScannedAt(\DateTimeImmutable $scannedAt): static
    {
        $this->scannedAt = $scannedAt;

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

    public function isBot(): bool
    {
        return $this->isBot;
    }

    public function setIsBot(bool $isBot): static
    {
        $this->isBot = $isBot;

        return $this;
    }

    public function getUaFamily(): ?string
    {
        return $this->uaFamily;
    }

    public function setUaFamily(?string $uaFamily): static
    {
        $this->uaFamily = $uaFamily;

        return $this;
    }

    public function getCountryCode(): ?string
    {
        return $this->countryCode;
    }

    public function setCountryCode(?string $countryCode): static
    {
        $this->countryCode = $countryCode;

        return $this;
    }
}
