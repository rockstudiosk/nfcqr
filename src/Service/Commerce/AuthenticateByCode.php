<?php

declare(strict_types=1);

namespace App\Service\Commerce;

use App\Entity\Customer;
use App\Exception\InvalidActivationCodeException;
use App\Repository\ActivationTokenRepository;
use Doctrine\ORM\EntityManagerInterface;

class AuthenticateByCode
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ActivationTokenRepository $tokens,
    ) {
    }

    public function __invoke(string $activationCode): Customer
    {
        $hash = hash('sha256', trim($activationCode));

        $token = $this->tokens->findOneByHash($hash);

        if ($token === null || !$token->isUsable()) {
            throw new InvalidActivationCodeException();
        }

        if ($token->getUsedAt() === null) {
            $token->setUsedAt(new \DateTimeImmutable());
            $this->em->flush();
        }

        $customer = $token->getCustomer();

        if ($customer === null) {
            throw new InvalidActivationCodeException();
        }

        return $customer;
    }
}
