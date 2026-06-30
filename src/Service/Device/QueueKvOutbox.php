<?php

declare(strict_types=1);

namespace App\Service\Device;

use App\Entity\KvOutbox;
use App\Repository\KvOutboxRepository;
use Doctrine\ORM\EntityManagerInterface;

class QueueKvOutbox
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly KvOutboxRepository $outbox,
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function __invoke(string $publicId, array $payload): KvOutbox
    {
        $version = $this->outbox->maxVersionFor($publicId) + 1;

        $row = new KvOutbox();
        $row->setPublicId($publicId)
            ->setVersion($version)
            ->setPayload(array_merge($payload, ['v' => $version]));

        $this->em->persist($row);
        $this->em->flush();

        return $row;
    }
}
