<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\Device;
use App\Entity\MilestoneAchievement;
use App\Repository\DeviceRepository;
use App\Repository\MilestoneAchievementRepository;
use App\Repository\MilestoneRuleRepository;
use App\Repository\ScanStatsDailyRepository;
use App\Service\Notification\FcmSender;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:evaluate-milestones', description: 'Notify customers when their devices cross configured scan milestones.')]
class EvaluateMilestonesCommand extends Command
{
    public function __construct(
        private readonly MilestoneRuleRepository $rules,
        private readonly MilestoneAchievementRepository $achievements,
        private readonly ScanStatsDailyRepository $stats,
        private readonly DeviceRepository $devices,
        private readonly FcmSender $fcm,
        private readonly EntityManagerInterface $em,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $notified = 0;

        foreach ($this->rules->findBy(['isActive' => true]) as $rule) {
            $totals = $this->stats->deviceHumanTotalsAtLeast($rule->getThreshold());

            if ($totals === []) {
                continue;
            }

            $deviceIds = array_keys($totals);

            $alreadyFired = $this->achievements->firedDeviceIds($rule, $deviceIds);
            $pending = array_diff($deviceIds, $alreadyFired);

            if ($pending === []) {
                continue;
            }

            foreach ($pending as $deviceId) {
                $device = $this->devices->find($deviceId);
                $customer = $device?->getCurrentActivation()?->getCustomer();

                if ($device === null || $customer === null) {
                    continue;
                }

                $achievement = new MilestoneAchievement();
                $achievement->setRule($rule)->setDevice($device)->setCustomer($customer);
                $this->em->persist($achievement);
                $this->em->flush();

                $deviceName = $device->getCurrentActivation()?->getLabel() ?: $device->getPublicId();

                $this->fcm->sendToCustomer(
                    $customer,
                    $this->render($rule->getTitle(), $deviceName, $rule->getThreshold()),
                    $this->render($rule->getBody(), $deviceName, $rule->getThreshold()),
                    [
                        'type' => 'milestone',
                        'device_public_id' => $device->getPublicId(),
                        'threshold' => (string) $rule->getThreshold(),
                    ],
                );

                $notified++;
            }
        }

        $io->success("Milestone evaluation complete. Notifications dispatched: {$notified}.");

        return Command::SUCCESS;
    }

    private function render(string $template, string $deviceName, int $threshold): string
    {
        return strtr($template, [
            '{device}' => $deviceName,
            '{count}' => number_format($threshold),
        ]);
    }
}
