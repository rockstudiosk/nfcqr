<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\DeviceType;
use App\Enum\ProductForm;
use App\Repository\OrderItemRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: OrderItemRepository::class)]
#[ORM\Table(name: 'order_items')]
#[ORM\Index(name: 'idx_quota', columns: ['order_id', 'device_type', 'product_form'])]
#[ORM\UniqueConstraint(name: 'order_items_shopify_line_item_id_unique', columns: ['shopify_line_item_id'])]
class OrderItem
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: Types::BIGINT)]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Order::class, inversedBy: 'items')]
    #[ORM\JoinColumn(name: 'order_id', referencedColumnName: 'id', nullable: false)]
    private ?Order $order = null;

    #[ORM\Column(name: 'shopify_line_item_id', type: Types::BIGINT, nullable: true)]
    private ?int $shopifyLineItemId = null;

    #[ORM\Column(name: 'device_type', length: 8, enumType: DeviceType::class)]
    private DeviceType $deviceType = DeviceType::FB;

    #[ORM\Column(name: 'product_form', length: 16, enumType: ProductForm::class)]
    private ProductForm $productForm = ProductForm::Stand;

    #[ORM\Column(type: Types::INTEGER)]
    private int $quantity = 0;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\OneToMany(targetEntity: Activation::class, mappedBy: 'orderItem')]
    private Collection $activations;

    public function __construct()
    {
        $this->activations = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getOrder(): ?Order
    {
        return $this->order;
    }

    public function setOrder(?Order $order): static
    {
        $this->order = $order;

        return $this;
    }

    public function getShopifyLineItemId(): ?int
    {
        return $this->shopifyLineItemId;
    }

    public function setShopifyLineItemId(?int $shopifyLineItemId): static
    {
        $this->shopifyLineItemId = $shopifyLineItemId;

        return $this;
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

    public function getProductForm(): ProductForm
    {
        return $this->productForm;
    }

    public function setProductForm(ProductForm $productForm): static
    {
        $this->productForm = $productForm;

        return $this;
    }

    public function getQuantity(): int
    {
        return $this->quantity;
    }

    public function setQuantity(int $quantity): static
    {
        $this->quantity = $quantity;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getActivations(): Collection
    {
        return $this->activations;
    }
}
