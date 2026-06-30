<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\KvOutbox;
use App\Repository\KvOutboxRepository;
use App\Service\Support\CloudflareKv;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Console\Input\InputInterface;

#[AsCommand(name: 'kv:flush', description: 'Publish pending device redirect changes from kv_outbox to Cloudflare KV.')]
class FlushKvOutboxCommand extends Command
{
    private const BULK_LIMIT = 10000;

    private const MAX_ATTEMPTS = 5;

    public function __construct(
        private readonly KvOutboxRepository $outbox,
        private readonly CloudflareKv $kv,
        private readonly EntityManagerInterface $em,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        if (!$this->kv->isConfigured()) {
            $io->warning('Cloudflare KV not configured (CLOUDFLARE_* env); skipping.');

            return Command::SUCCESS;
        }

        $pending = $this->outbox->pending();

        if ($pending === []) {
            $io->info('kv_outbox: nothing pending.');

            return Command::SUCCESS;
        }

        $latest = [];
        foreach ($pending as $row) {
            $key = $row->getPublicId();
            if (!isset($latest[$key]) || $row->getVersion() > $latest[$key]->getVersion()) {
                $latest[$key] = $row;
            }
        }

        $items = array_values(array_map(
            static fn (KvOutbox $row): array => [
                'key' => $row->getPublicId(),
                'value' => json_encode($row->getPayload(), JSON_THROW_ON_ERROR),
            ],
            $latest,
        ));

        $ids = array_map(static fn (KvOutbox $row): int => (int) $row->getId(), $pending);

        $ok = true;
        try {
            foreach (array_chunk($items, self::BULK_LIMIT) as $batch) {
                if (!$this->kv->writeMany($batch)) {
                    $ok = false;
                    break;
                }
            }
        } catch (\Throwable $e) {
            $io->error($e->getMessage());
            $ok = false;
        }

        $conn = $this->em->getConnection();
        $placeholders = implode(',', array_fill(0, count($ids), '?'));

        if ($ok) {
            $conn->executeStatement(
                "UPDATE kv_outbox SET status = 'delivered', delivered_at = NOW() WHERE id IN ($placeholders)",
                $ids,
            );
            $io->success(sprintf('Flushed %d key(s) to Cloudflare KV; %d row(s) delivered.', count($latest), count($ids)));

            return Command::SUCCESS;
        }

        $conn->executeStatement("UPDATE kv_outbox SET attempts = attempts + 1 WHERE id IN ($placeholders)", $ids);
        $conn->executeStatement(
            "UPDATE kv_outbox SET status = 'failed' WHERE attempts >= ? AND id IN ($placeholders)",
            array_merge([self::MAX_ATTEMPTS], $ids),
        );
        $io->error('Cloudflare KV write failed; rows left pending for retry.');

        return Command::FAILURE;
    }
}
