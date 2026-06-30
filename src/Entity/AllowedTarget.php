<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\DeviceType;
use App\Repository\AllowedTargetRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: AllowedTargetRepository::class)]
#[ORM\Table(name: 'allowed_targets')]
#[ORM\UniqueConstraint(name: 'allowed_targets_device_type_domain_pattern_unique', columns: ['device_type', 'domain_pattern'])]
class AllowedTarget
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: Types::BIGINT)]
    private ?int $id = null;

    #[ORM\Column(name: 'device_type', length: 8, enumType: DeviceType::class)]
    private DeviceType $deviceType = DeviceType::FB;

    #[ORM\Column(name: 'domain_pattern', length: 255)]
    private string $domainPattern = '';

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDeviceType(): DeviceType
    {
        return $this->deviceType;
    }

    public function setDeviceType(DeviceType $deviceType): static
    {
        $this->deviceType = $deviceType;

        return $this;
    }

    public function getDomainPattern(): string
    {
        return $this->domainPattern;
    }

    public function setDomainPattern(string $domainPattern): static
    {
        $this->domainPattern = $domainPattern;

        return $this;
    }
}
