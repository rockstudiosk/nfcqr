<?php

declare(strict_types=1);

namespace App\Service\Device;

use App\Entity\Device;
use App\Entity\ProductionBatch;
use App\Enum\DeviceLogType;
use App\Enum\DeviceStatus;
use App\Enum\DeviceType;
use App\Enum\ProductForm;
use App\Service\Support\PublicIdGenerator;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;

class GenerateBatch
{
    private const MAX_COLLISION_RETRIES = 5;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly PublicIdGenerator $generator,
        private readonly RecordDeviceLog $recordLog,
    ) {
    }

    public function __invoke(
        string $label,
        DeviceType $deviceType,
        ProductForm $productForm,
        string $country,
        int $quantity,
        ?\DateTimeImmutable $manufacturedAt = null,
        ?string $notes = null,
    ): ProductionBatch {
        $country = strtoupper($country);

        return $this->em->wrapInTransaction(function () use ($label, $deviceType, $productForm, $country, $quantity, $manufacturedAt, $notes): ProductionBatch {
            $batch = new ProductionBatch();
            $batch->setLabel($label)
                ->setManufacturedAt($manufacturedAt)
                ->setNotes($notes);
            $this->em->persist($batch);
            $this->em->flush();

            for ($i = 0; $i < $quantity; $i++) {
                $this->createDevice($batch, $deviceType, $productForm, $country);
            }

            return $batch;
        });
    }

    private function createDevice(ProductionBatch $batch, DeviceType $deviceType, ProductForm $productForm, string $country): void
    {
        $attempts = 0;

        while (true) {
            try {
                $device = new Device();
                $device->setPublicId($this->generator->generate($deviceType, $country))
                    ->setDeviceType($deviceType)
                    ->setProductForm($productForm)
                    ->setCountry($country)
                    ->setBatch($batch)
                    ->setStatus(DeviceStatus::Generated);
                $this->em->persist($device);
                $this->em->flush();

                ($this->recordLog)($device, DeviceLogType::Generated);

                return;
            } catch (UniqueConstraintViolationException $e) {
                if (++$attempts >= self::MAX_COLLISION_RETRIES) {
                    throw $e;
                }
            }
        }
    }
}
