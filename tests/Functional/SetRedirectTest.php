<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\AllowedTarget;
use App\Entity\Device;
use App\Entity\KvOutbox;
use App\Entity\ProductionBatch;
use App\Enum\DeviceStatus;
use App\Enum\DeviceType;
use App\Enum\ProductForm;
use App\Exception\DeviceUnavailableException;
use App\Exception\TargetNotAllowedException;
use App\Service\Device\SetRedirect;

class SetRedirectTest extends DatabaseTestCase
{
    public function test_allowed_target_goes_live_and_queues_kv_event(): void
    {
        $this->allow(DeviceType::FB, 'facebook.com');
        $setRedirect = $this->service(SetRedirect::class);
        $device = $this->registeredDevice();

        $redirect = $setRedirect($device, 'https://facebook.com/my-page');

        self::assertSame('facebook.com', $redirect->getTargetDomain());
        self::assertTrue($redirect->isActive());
        self::assertSame(DeviceStatus::Live, $device->getStatus());

        $outbox = $this->em->getRepository(KvOutbox::class)->findOneBy(['publicId' => $device->getPublicId()]);
        self::assertNotNull($outbox);
        self::assertSame('live', $outbox->getPayload()['s']);
        self::assertSame(1, $outbox->getPayload()['v'], 'first KV write is version 1');
    }

    public function test_wildcard_suffix_pattern_matches_subdomains(): void
    {
        $this->allow(DeviceType::FB, '*.facebook.com');
        $setRedirect = $this->service(SetRedirect::class);
        $device = $this->registeredDevice();

        $redirect = $setRedirect($device, 'https://www.facebook.com/page');

        self::assertSame('www.facebook.com', $redirect->getTargetDomain());
    }

    public function test_off_allowlist_target_is_rejected(): void
    {
        $this->allow(DeviceType::FB, 'facebook.com');
        $setRedirect = $this->service(SetRedirect::class);
        $device = $this->registeredDevice();

        $this->expectException(TargetNotAllowedException::class);
        $setRedirect($device, 'https://evil.example.com');
    }

    public function test_userinfo_host_is_rejected(): void
    {
        $this->allow(DeviceType::FB, 'facebook.com');
        $setRedirect = $this->service(SetRedirect::class);
        $device = $this->registeredDevice();

        $this->expectException(TargetNotAllowedException::class);
        $setRedirect($device, 'https://facebook.com@evil.com/');
    }

    public function test_punycode_host_is_rejected(): void
    {
        $this->allow(DeviceType::FB, 'facebook.com');
        $setRedirect = $this->service(SetRedirect::class);
        $device = $this->registeredDevice();

        $this->expectException(TargetNotAllowedException::class);
        $setRedirect($device, 'https://xn--fcebook-r5a.com/');
    }

    public function test_generated_device_cannot_take_a_redirect(): void
    {
        $this->allow(DeviceType::FB, 'facebook.com');
        $setRedirect = $this->service(SetRedirect::class);
        $device = $this->registeredDevice(DeviceStatus::Generated);

        $this->expectException(DeviceUnavailableException::class);
        $setRedirect($device, 'https://facebook.com/page');
    }

    private function allow(DeviceType $type, string $pattern): void
    {
        $target = new AllowedTarget();
        $target->setDeviceType($type)->setDomainPattern($pattern);
        $this->em->persist($target);
        $this->em->flush();
    }

    private function registeredDevice(DeviceStatus $status = DeviceStatus::Registered): Device
    {
        $batch = new ProductionBatch();
        $batch->setLabel('Batch');
        $this->em->persist($batch);

        $device = new Device();
        $device->setPublicId('FB-SK-ABCDEFGH')
            ->setDeviceType(DeviceType::FB)
            ->setProductForm(ProductForm::Stand)
            ->setCountry('SK')
            ->setBatch($batch)
            ->setStatus($status);
        $this->em->persist($device);
        $this->em->flush();

        return $device;
    }
}
