<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Repository\DeviceRepository;
use App\Repository\ScanStatsDailyRepository;
use App\Security\DeviceVoter;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

class DeviceStatsController extends AbstractApiController
{
    #[Route('/api/app/devices/{publicId}/stats', name: 'api_app_devices_stats', methods: ['GET'])]
    public function show(
        string $publicId,
        Request $request,
        DeviceRepository $devices,
        ScanStatsDailyRepository $stats,
    ): JsonResponse {
        $device = $devices->findOneByPublicId($publicId) ?? throw new NotFoundHttpException();
        $this->denyAccessUnlessGranted(DeviceVoter::MANAGE, $device);

        $range = $request->query->getString('range', 'month');
        if (!in_array($range, ['day', 'week', 'month', 'year'], true)) {
            $range = 'month';
        }

        $days = match ($range) {
            'day' => 1,
            'week' => 7,
            'year' => 365,
            default => 30,
        };

        $result = $stats->deviceSeries($device, $days);

        return new JsonResponse([
            'range' => $range,
            'totals' => $result['totals'],
            'series' => $result['series'],
        ]);
    }
}
