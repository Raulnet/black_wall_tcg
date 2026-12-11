<?php

declare(strict_types=1);

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Expose le dernier rapport de campagne en JSON — lu depuis le fichier écrit par
 * `riftbound:game:campagne --output=...` (task 4.3, Q8).
 */
final class CampaignController extends AbstractController
{
    private const LATEST_JSON = '/var/campaign-latest.json';

    #[Route('/api/campaigns/latest', name: 'app_campaign_latest', methods: ['GET'])]
    public function latest(): Response
    {
        $path = $this->getParameter('kernel.project_dir') . self::LATEST_JSON;
        if (!is_file($path)) {
            return new JsonResponse(['error' => 'Aucune campagne lancée.'], Response::HTTP_NOT_FOUND);
        }

        return new JsonResponse(
            json_decode((string) file_get_contents($path), true),
            Response::HTTP_OK,
            ['Content-Type' => 'application/json'],
            true
        );
    }
}
