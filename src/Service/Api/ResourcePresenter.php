<?php

declare(strict_types=1);

namespace App\Service\Api;

use App\Entity\Customer;
use App\Entity\Device;

class ResourcePresenter
{
    /**
     * @return array{id: int|null, email: string, name: string|null, locale: string|null}
     */
    public function customer(Customer $customer): array
    {
        return [
            'id' => $customer->getId(),
            'email' => $customer->getEmail(),
            'name' => $customer->getName(),
            'locale' => $customer->getLocale(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function device(Device $device): array
    {
        $activation = $device->getCurrentActivation();
        $redirect = $device->getActiveRedirect();

        return [
            'public_id' => $device->getPublicId(),
            'device_type' => $device->getDeviceType()->value,
            'product_form' => $device->getProductForm()->value,
            'status' => $device->getStatus()->value,
            'label' => $activation?->getLabel(),
            'registered_at' => $activation?->getRegisteredAt()?->format(\DateTimeInterface::ATOM),
            'redirect' => $redirect === null ? null : [
                'target_url' => $redirect->getTargetUrl(),
                'target_domain' => $redirect->getTargetDomain(),
            ],
        ];
    }

    /**
     * @param iterable<Device> $devices
     * @return list<array<string, mixed>>
     */
    public function devices(iterable $devices): array
    {
        $out = [];
        foreach ($devices as $device) {
            $out[] = $this->device($device);
        }

        return $out;
    }
}
