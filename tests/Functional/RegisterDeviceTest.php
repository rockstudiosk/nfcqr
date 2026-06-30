<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Customer;
use App\Entity\Device;
use App\Entity\Order;
use App\Entity\OrderItem;
use App\Entity\ProductionBatch;
use App\Enum\DeviceStatus;
use App\Enum\DeviceType;
use App\Enum\OrderStatus;
use App\Enum\ProductForm;
use App\Exception\AlreadyOwnedException;
use App\Exception\DeviceNotFoundException;
use App\Exception\DeviceUnavailableException;
use App\Exception\QuotaExceededException;
use App\Service\Device\RegisterDevice;

class RegisterDeviceTest extends DatabaseTestCase
{
    public function test_registration_consumes_quota_and_blocks_once_exhausted(): void
    {
        $register = $this->service(RegisterDevice::class);

        $customer = $this->makeCustomer();
        $this->makeOrderItem($customer, DeviceType::FB, ProductForm::Stand, quantity: 1);
        $batch = $this->makeBatch();

        $first = $this->makeDevice($batch, 'FB-SK-ABCDEFGH');
        $second = $this->makeDevice($batch, 'FB-SK-JKMNPQRS');

        $activation = $register($customer, $first->getPublicId());

        self::assertSame($customer->getId(), $activation->getCustomer()?->getId());
        self::assertNotNull($activation->getOrderItem(), 'quota line item is consumed');
        self::assertSame(DeviceStatus::Registered, $first->getStatus());

        $this->expectException(QuotaExceededException::class);
        $register($customer, $second->getPublicId());
    }

    public function test_out_of_range_grant_consumes_no_quota(): void
    {
        $register = $this->service(RegisterDevice::class);

        $customer = $this->makeCustomer();
        $device = $this->makeDevice($this->makeBatch(), 'FB-SK-ABCDEFGH');

        $activation = $register($customer, $device->getPublicId(), outOfRange: true);

        self::assertNull($activation->getOrderItem(), 'admin grant has no order line');
    }

    public function test_registering_an_owned_device_throws_already_owned(): void
    {
        $register = $this->service(RegisterDevice::class);

        $customer = $this->makeCustomer();
        $this->makeOrderItem($customer, DeviceType::FB, ProductForm::Stand, quantity: 2);
        $device = $this->makeDevice($this->makeBatch(), 'FB-SK-ABCDEFGH');

        $register($customer, $device->getPublicId());

        $this->expectException(AlreadyOwnedException::class);
        $register($customer, $device->getPublicId());
    }

    public function test_unknown_public_id_throws_device_not_found(): void
    {
        $register = $this->service(RegisterDevice::class);

        $this->expectException(DeviceNotFoundException::class);
        $register($this->makeCustomer(), 'FB-SK-ZZZZZZZZ');
    }

    public function test_blocked_device_is_unavailable(): void
    {
        $register = $this->service(RegisterDevice::class);

        $customer = $this->makeCustomer();
        $device = $this->makeDevice($this->makeBatch(), 'FB-SK-ABCDEFGH', DeviceStatus::Blocked);

        $this->expectException(DeviceUnavailableException::class);
        $register($customer, $device->getPublicId());
    }

    private function makeCustomer(): Customer
    {
        $customer = new Customer();
        $customer->setShopifyCustomerId(random_int(1, PHP_INT_MAX))
            ->setEmail('owner'.uniqid().'@example.com')
            ->setName('Owner');
        $this->em->persist($customer);
        $this->em->flush();

        return $customer;
    }

    private function makeOrderItem(Customer $customer, DeviceType $type, ProductForm $form, int $quantity): OrderItem
    {
        $order = new Order();
        $order->setShopifyOrderId(random_int(1, PHP_INT_MAX))
            ->setCustomer($customer)
            ->setStatus(OrderStatus::Paid);
        $this->em->persist($order);

        $item = new OrderItem();
        $item->setOrder($order)->setDeviceType($type)->setProductForm($form)->setQuantity($quantity);
        $this->em->persist($item);
        $this->em->flush();

        return $item;
    }

    private function makeBatch(): ProductionBatch
    {
        $batch = new ProductionBatch();
        $batch->setLabel('Test batch');
        $this->em->persist($batch);
        $this->em->flush();

        return $batch;
    }

    private function makeDevice(ProductionBatch $batch, string $publicId, DeviceStatus $status = DeviceStatus::Generated): Device
    {
        $device = new Device();
        $device->setPublicId($publicId)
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
