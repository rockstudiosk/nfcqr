<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\MilestoneAchievementRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: MilestoneAchievementRepository::class)]
#[ORM\Table(name: 'milestone_achievements')]
#[ORM\UniqueConstraint(name: 'milestone_achievements_rule_device_unique', columns: ['milestone_rule_id', 'device_id'])]
class MilestoneAchievement
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: Types::BIGINT)]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: MilestoneRule::class, inversedBy: 'achievements')]
    #[ORM\JoinColumn(name: 'milestone_rule_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private ?MilestoneRule $rule = null;

    #[ORM\ManyToOne(targetEntity: Device::class)]
    #[ORM\JoinColumn(name: 'device_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private ?Device $device = null;

    #[ORM\ManyToOne(targetEntity: Customer::class)]
    #[ORM\JoinColumn(name: 'customer_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private ?Customer $customer = null;

    #[ORM\Column(name: 'achieved_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $achievedAt;

    public function __construct()
    {
        $this->achievedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getRule(): ?MilestoneRule
    {
        return $this->rule;
    }

    public function setRule(?MilestoneRule $rule): static
    {
        $this->rule = $rule;

        return $this;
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

    public function getCustomer(): ?Customer
    {
        return $this->customer;
    }

    public function setCustomer(?Customer $customer): static
    {
        $this->customer = $customer;

        return $this;
    }

    public function getAchievedAt(): \DateTimeImmutable
    {
        return $this->achievedAt;
    }

    public function setAchievedAt(\DateTimeImmutable $achievedAt): static
    {
        $this->achievedAt = $achievedAt;

        return $this;
    }
}
