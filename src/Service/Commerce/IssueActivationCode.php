<?php

declare(strict_types=1);

namespace App\Service\Commerce;

use App\Entity\ActivationToken;
use App\Entity\Customer;
use App\Repository\ActivationTokenRepository;
use Doctrine\ORM\EntityManagerInterface;

class IssueActivationCode
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ActivationTokenRepository $tokens,
        private readonly ActivationCodeGenerator $generator,
    ) {
    }

    public function __invoke(Customer $customer): string
    {
        $code = $this->generator->generate();

        $this->em->wrapInTransaction(function () use ($customer, $code): void {
            $this->tokens->revokeAllFor($customer, new \DateTimeImmutable());

            $token = new ActivationToken();
            $token->setCustomer($customer)
                ->setTokenHash(hash('sha256', $code))
                ->setExpiresAt(null);
            $this->em->persist($token);
            $this->em->flush();
        });

        return $code;
    }
}
