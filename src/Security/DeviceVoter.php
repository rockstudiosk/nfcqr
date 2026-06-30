<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\Customer;
use App\Entity\Device;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

class DeviceVoter extends Voter
{
    public const MANAGE = 'manage';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $attribute === self::MANAGE && $subject instanceof Device;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $customer = $token->getUser();

        if (!$customer instanceof Customer || !$subject instanceof Device) {
            return false;
        }

        $current = $subject->getCurrentActivation();

        return $current !== null
            && $current->getCustomer()?->getId() === $customer->getId();
    }
}
