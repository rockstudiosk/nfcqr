<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\CustomerRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\UserInterface;

#[ORM\Entity(repositoryClass: CustomerRepository::class)]
#[ORM\Table(name: 'customers')]
#[ORM\Index(name: 'customers_email_index', columns: ['email'])]
#[ORM\UniqueConstraint(name: 'customers_shopify_customer_id_unique', columns: ['shopify_customer_id'])]
class Customer implements UserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: Types::BIGINT)]
    private ?int $id = null;

    #[ORM\Column(name: 'shopify_customer_id', type: Types::BIGINT)]
    private int $shopifyCustomerId = 0;

    #[ORM\Column(length: 255)]
    private string $email = '';

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $name = null;

    #[ORM\Column(length: 5, nullable: true)]
    private ?string $locale = null;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(name: 'updated_at', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\Column(name: 'deleted_at', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $deletedAt = null;

    #[ORM\OneToMany(targetEntity: Order::class, mappedBy: 'customer')]
    private Collection $orders;

    #[ORM\OneToMany(targetEntity: ActivationToken::class, mappedBy: 'customer')]
    private Collection $activationTokens;

    #[ORM\OneToMany(targetEntity: Activation::class, mappedBy: 'customer')]
    private Collection $activations;

    #[ORM\OneToMany(targetEntity: PushToken::class, mappedBy: 'customer')]
    private Collection $pushTokens;

    public function __construct()
    {
        $this->orders = new ArrayCollection();
        $this->activationTokens = new ArrayCollection();
        $this->activations = new ArrayCollection();
        $this->pushTokens = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getShopifyCustomerId(): int
    {
        return $this->shopifyCustomerId;
    }

    public function setShopifyCustomerId(int $shopifyCustomerId): static
    {
        $this->shopifyCustomerId = $shopifyCustomerId;

        return $this;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = $email;

        return $this;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(?string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getLocale(): ?string
    {
        return $this->locale;
    }

    public function setLocale(?string $locale): static
    {
        $this->locale = $locale;

        return $this;
    }

    public function preferredLocale(): ?string
    {
        return $this->locale;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(?\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(?\DateTimeImmutable $updatedAt): static
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }

    public function getDeletedAt(): ?\DateTimeImmutable
    {
        return $this->deletedAt;
    }

    public function setDeletedAt(?\DateTimeImmutable $deletedAt): static
    {
        $this->deletedAt = $deletedAt;

        return $this;
    }

    public function getOrders(): Collection
    {
        return $this->orders;
    }

    public function getActivationTokens(): Collection
    {
        return $this->activationTokens;
    }

    public function getActivations(): Collection
    {
        return $this->activations;
    }

    public function getPushTokens(): Collection
    {
        return $this->pushTokens;
    }

    /**
     * @return list<string>
     */
    public function routeNotificationForFcm(): array
    {
        return array_values(array_map(
            static fn (PushToken $token): string => $token->getToken(),
            $this->pushTokens->toArray(),
        ));
    }

    public function getUserIdentifier(): string
    {
        return (string) $this->id;
    }

    public function getRoles(): array
    {
        return ['ROLE_CUSTOMER'];
    }

    public function eraseCredentials(): void
    {
    }
}
