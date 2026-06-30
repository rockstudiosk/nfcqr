<?php

declare(strict_types=1);

namespace App\Security;

use App\Repository\PersonalAccessTokenRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;

class BearerTokenAuthenticator extends AbstractAuthenticator
{
    public function __construct(
        private readonly PersonalAccessTokenRepository $tokens,
        private readonly EntityManagerInterface $em,
    ) {
    }

    public function supports(Request $request): ?bool
    {
        return str_starts_with($request->headers->get('Authorization', ''), 'Bearer ');
    }

    public function authenticate(Request $request): Passport
    {
        $accessToken = substr($request->headers->get('Authorization', ''), 7);
        $plain = $accessToken;
        $expectedId = null;

        if (str_contains($accessToken, '|')) {
            [$expectedId, $plain] = explode('|', $accessToken, 2);
        }

        $record = $this->tokens->findOneByHash(hash('sha256', $plain));

        if ($record === null || $record->isExpired()) {
            throw new CustomUserMessageAuthenticationException('Invalid bearer token.');
        }

        if ($expectedId !== null && (string) $record->getId() !== $expectedId) {
            throw new CustomUserMessageAuthenticationException('Invalid bearer token.');
        }

        $customer = $record->getCustomer();

        if ($customer === null) {
            throw new CustomUserMessageAuthenticationException('Invalid bearer token.');
        }

        $record->setLastUsedAt(new \DateTimeImmutable());
        $this->em->flush();

        return new SelfValidatingPassport(new UserBadge($customer->getUserIdentifier()));
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response
    {
        return null;
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): ?Response
    {
        return new JsonResponse([
            'error_code' => 'UNAUTHENTICATED',
            'message' => 'Authentication is required.',
        ], Response::HTTP_UNAUTHORIZED);
    }
}
