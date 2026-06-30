<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\DeviceStatus;
use App\Enum\DeviceType;
use App\Enum\ProductForm;
use App\Repository\DeviceRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: DeviceRepository::class)]
#[ORM\Table(name: 'devices')]
#[ORM\Index(name: 'devices_status_index', columns: ['status'])]
#[ORM\Index(name: 'devices_country_index', columns: ['country'])]
#[ORM\UniqueConstraint(name: 'devices_public_id_unique', columns: ['public_id'])]
class Device
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: Types::BIGINT)]
    private ?int $id = null;

    #[ORM\Column(name: 'public_id', length: 20)]
    private string $publicId = '';

    #[ORM\Column(name: 'device_type', length: 8, enumType: DeviceType::class)]
    private DeviceType $deviceType = DeviceType::FB;

    #[ORM\Column(name: 'product_form', length: 16, enumType: ProductForm::class)]
    private ProductForm $productForm = ProductForm::Stand;

    #[ORM\Column(length: 2, options: ['fixed' => true])]
    private string $country = '';

    #[ORM\ManyToOne(targetEntity: ProductionBatch::class, inversedBy: 'devices')]
    #[ORM\JoinColumn(name: 'batch_id', referencedColumnName: 'id', nullable: false)]
    private ?ProductionBatch $batch = null;

    #[ORM\Column(length: 20, enumType: DeviceStatus::class)]
    private DeviceStatus $status = DeviceStatus::Generated;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\OneToMany(targetEntity: Activation::class, mappedBy: 'device')]
    private Collection $activations;

    #[ORM\OneToMany(targetEntity: DeviceLog::class, mappedBy: 'device')]
    #[ORM\OrderBy(['occurredAt' => 'ASC'])]
    private Collection $logs;

    #[ORM\OneToMany(targetEntity: Redirect::class, mappedBy: 'device')]
    private Collection $redirects;

    #[ORM\OneToMany(targetEntity: ScanEvent::class, mappedBy: 'device')]
    private Collection $scanEvents;

    #[ORM\OneToMany(targetEntity: ScanStatsDaily::class, mappedBy: 'device')]
    private Collection $scanStats;

    public function __construct()
    {
        $this->activations = new ArrayCollection();
        $this->logs = new ArrayCollection();
        $this->redirects = new ArrayCollection();
        $this->scanEvents = new ArrayCollection();
        $this->scanStats = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPublicId(): string
    {
        return $this->publicId;
    }

    public function setPublicId(string $publicId): static
    {
        $this->publicId = $publicId;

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

    public function getCountry(): string
    {
        return $this->country;
    }

    public function setCountry(string $country): static
    {
        $this->country = strtoupper($country);

        return $this;
    }

    public function getBatch(): ?ProductionBatch
    {
        return $this->batch;
    }

    public function setBatch(?ProductionBatch $batch): static
    {
        $this->batch = $batch;

        return $this;
    }

    public function getStatus(): DeviceStatus
    {
        return $this->status;
    }

    public function setStatus(DeviceStatus $status): static
    {
        $this->status = $status;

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

    public function getCurrentActivation(): ?Activation
    {
        foreach ($this->activations as $activation) {
            if ($activation->getDeactivatedAt() === null) {
                return $activation;
            }
        }

        return null;
    }

    public function getLogs(): Collection
    {
        return $this->logs;
    }

    public function getRedirects(): Collection
    {
        return $this->redirects;
    }

    public function getActiveRedirect(): ?Redirect
    {
        foreach ($this->redirects as $redirect) {
            if ($redirect->isActive()) {
                return $redirect;
            }
        }

        return null;
    }

    public function getScanEvents(): Collection
    {
        return $this->scanEvents;
    }

    public function getScanStats(): Collection
    {
        return $this->scanStats;
    }

    public function __toString(): string
    {
        return $this->publicId;
    }
}
