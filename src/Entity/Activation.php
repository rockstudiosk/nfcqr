<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\ActivationRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ActivationRepository::class)]
#[ORM\Table(name: 'activations')]
#[ORM\Index(name: 'activations_device_id_deactivated_at_index', columns: ['device_id', 'deactivated_at'])]
#[ORM\Index(name: 'activations_customer_id_deactivated_at_index', columns: ['customer_id', 'deactivated_at'])]
class Activation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: Types::BIGINT)]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Device::class, inversedBy: 'activations')]
    #[ORM\JoinColumn(name: 'device_id', referencedColumnName: 'id', nullable: false)]
    private ?Device $device = null;

    #[ORM\ManyToOne(targetEntity: Customer::class, inversedBy: 'activations')]
    #[ORM\JoinColumn(name: 'customer_id', referencedColumnName: 'id', nullable: false)]
    private ?Customer $customer = null;

    #[ORM\ManyToOne(targetEntity: OrderItem::class, inversedBy: 'activations')]
    #[ORM\JoinColumn(name: 'order_item_id', referencedColumnName: 'id', nullable: true)]
    private ?OrderItem $orderItem = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $label = null;

    #[ORM\Column(name: 'registered_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $registeredAt;

    #[ORM\Column(name: 'deactivated_at', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $deactivatedAt = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'deactivated_by', referencedColumnName: 'id', nullable: true)]
    private ?User $deactivatedBy = null;

    #[ORM\Column(name: 'deactivation_reason', length: 255, nullable: true)]
    private ?string $deactivationReason = null;

    public function __construct()
    {
        $this->registeredAt = new \DateTimeImmutable();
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

    public function getCustomer(): ?Customer
    {
        return $this->customer;
    }

    public function setCustomer(?Customer $customer): static
    {
        $this->customer = $customer;

        return $this;
    }

    public function getOrderItem(): ?OrderItem
    {
        return $this->orderItem;
    }

    public function setOrderItem(?OrderItem $orderItem): static
    {
        $this->orderItem = $orderItem;

        return $this;
    }

    public function getLabel(): ?string
    {
        return $this->label;
    }

    public function setLabel(?string $label): static
    {
        $this->label = $label;

        return $this;
    }

    public function getRegisteredAt(): \DateTimeImmutable
    {
        return $this->registeredAt;
    }

    public function setRegisteredAt(\DateTimeImmutable $registeredAt): static
    {
        $this->registeredAt = $registeredAt;

        return $this;
    }

    public function getDeactivatedAt(): ?\DateTimeImmutable
    {
        return $this->deactivatedAt;
    }

    public function setDeactivatedAt(?\DateTimeImmutable $deactivatedAt): static
    {
        $this->deactivatedAt = $deactivatedAt;

        return $this;
    }

    public function getDeactivatedBy(): ?User
    {
        return $this->deactivatedBy;
    }

    public function setDeactivatedBy(?User $deactivatedBy): static
    {
        $this->deactivatedBy = $deactivatedBy;

        return $this;
    }

    public function getDeactivationReason(): ?string
    {
        return $this->deactivationReason;
    }

    public function setDeactivationReason(?string $deactivationReason): static
    {
        $this->deactivationReason = $deactivationReason;

        return $this;
    }

    public function isCurrent(): bool
    {
        return $this->deactivatedAt === null;
    }
}
