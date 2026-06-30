<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\Customer;
use App\Entity\PersonalAccessToken;
use Doctrine\ORM\EntityManagerInterface;

class PersonalAccessTokenManager
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    public function create(Customer $customer, string $name): string
    {
        $plain = bin2hex(random_bytes(24));

        $token = new PersonalAccessToken();
        $token->setCustomer($customer)
            ->setName($name)
            ->setToken(hash('sha256', $plain));

        $this->em->persist($token);
        $this->em->flush();

        return $token->getId().'|'.$plain;
    }

    public function revokeCurrent(Customer $customer, string $accessToken): void
    {
        $plain = str_contains($accessToken, '|') ? explode('|', $accessToken, 2)[1] : $accessToken;
        $hash = hash('sha256', $plain);

        $repo = $this->em->getRepository(PersonalAccessToken::class);
        $record = $repo->findOneBy(['token' => $hash, 'customer' => $customer]);

        if ($record !== null) {
            $this->em->remove($record);
            $this->em->flush();
        }
    }
}
