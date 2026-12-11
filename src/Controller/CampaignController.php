<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Campaign\Service\CampaignReportProvider;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Expose le dernier rapport de campagne en JSON — lu par le service partagé
 * (task 4.3, Q8).
 */
final class CampaignController extends AbstractController
{
    #[Route('/api/campaigns/latest', name: 'app_campaign_latest', methods: ['GET'])]
    public function latest(CampaignReportProvider $provider): Response
    {
        $report = $provider->latest();
        if ($report === null) {
            return new JsonResponse(['error' => 'Aucune campagne lancée.'], Response::HTTP_NOT_FOUND);
        }

        return new JsonResponse($report->jsonSerialize());
    }
}
