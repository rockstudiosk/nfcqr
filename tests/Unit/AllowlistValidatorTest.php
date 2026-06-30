<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Entity\AllowedTarget;
use App\Enum\DeviceType;
use App\Exception\TargetNotAllowedException;
use App\Repository\AllowedTargetRepository;
use App\Service\Support\AllowlistValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class AllowlistValidatorTest extends TestCase
{
    public function test_exact_host_matches_and_returns_normalized_host(): void
    {
        $validator = $this->validatorWith('facebook.com');

        self::assertSame('facebook.com', $validator->validate(DeviceType::FB, 'https://facebook.com/page'));
    }

    public function test_wildcard_suffix_matches_subdomain_and_apex(): void
    {
        $validator = $this->validatorWith('*.facebook.com');

        self::assertSame('www.facebook.com', $validator->validate(DeviceType::FB, 'https://www.facebook.com/'));
        self::assertSame('facebook.com', $validator->validate(DeviceType::FB, 'https://facebook.com/'));
    }

    #[DataProvider('rejectedUrls')]
    public function test_disallowed_targets_are_rejected(string $url): void
    {
        $validator = $this->validatorWith('facebook.com');

        $this->expectException(TargetNotAllowedException::class);
        $validator->validate(DeviceType::FB, $url);
    }

    /**
     * @return iterable<string, array{0: string}>
     */
    public static function rejectedUrls(): iterable
    {
        yield 'different host' => ['https://evil.example.com'];
        yield 'substring is not a match' => ['https://notfacebook.com'];
        yield 'userinfo trick' => ['https://facebook.com@evil.com/'];
        yield 'punycode host' => ['https://xn--fcebook-r5a.com/'];
        yield 'non-http scheme' => ['ftp://facebook.com'];
    }

    private function validatorWith(string $pattern): AllowlistValidator
    {
        $target = (new AllowedTarget())->setDeviceType(DeviceType::FB)->setDomainPattern($pattern);

        $repository = $this->createMock(AllowedTargetRepository::class);
        $repository->method('findBy')->willReturn([$target]);

        return new AllowlistValidator($repository);
    }
}
