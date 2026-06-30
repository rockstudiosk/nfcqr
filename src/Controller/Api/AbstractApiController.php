<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Entity\Customer;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

abstract class AbstractApiController extends AbstractController
{
    protected function customer(): Customer
    {
        $user = $this->getUser();

        if (!$user instanceof Customer) {
            throw new AccessDeniedHttpException('Customer authentication required.');
        }

        return $user;
    }
}
