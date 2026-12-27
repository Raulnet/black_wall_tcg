<?php

declare(strict_types=1);

namespace App\Api;

use App\Core\Simulation\Repository\SimulationCampaignRepository;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Simulation\CampaignCombos;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Les combos d'une campagne de Cyberpunk TCG (cyberpunk E15/3.3), contre une signature adverse et à une position à la fois :
 * une position en pèse environ un mégaoctet, et {@see SimulationCampaignController} sert la campagne sans elles.
 *
 * **Trois réponses distinctes** : `404 UNKNOWN_CAMPAIGN`, elle n'existe pas ; `409 NO_SYNTHESIS`, elle n'est pas finie ;
 * `200` avec `combos: null`, elle ne les a pas comptées.
 */
#[Route('/api/cyberpunk/simulation-campaigns')]
final class CyberpunkCampaignCombosController extends AbstractController
{
    public function __construct(
        private readonly SimulationResponses $responses,
        private readonly SimulationCampaignRepository $campaigns,
    ) {
    }

    /** `?opponent=bbg&position=first`, les deux obligatoires. */
    #[Route(
        '/{id}/combos',
        name: 'api_cyberpunk_campaign_combos',
        requirements: ['id' => '\d{1,9}'],
        methods: ['GET'],
    )]
    public function show(int $id, Request $request): JsonResponse
    {
        $game = $this->responses->game(CyberpunkGame::SLUG, $this->getUser());
        if ($game instanceof JsonResponse) {
            return $game;
        }
        $position = $request->query->getString('position');
        if (!\in_array($position, CampaignCombos::POSITIONS, true)) {
            return $this->responses->failure(
                'INVALID_POSITION',
                sprintf('Une position est l\'une de : %s.', implode(', ', CampaignCombos::POSITIONS)),
                Response::HTTP_UNPROCESSABLE_ENTITY,
            );
        }
        $campaign = $this->campaigns->findOneBy(['id' => $id, 'game' => $game]);
        if (null === $campaign) {
            return $this->responses->failure(
                'UNKNOWN_CAMPAIGN',
                sprintf('Le jeu « %s » n\'a pas la campagne %d.', CyberpunkGame::SLUG, $id),
                Response::HTTP_NOT_FOUND,
            );
        }
        $synthesis = $campaign->getSynthesis();
        if (null === $synthesis) {
            return $this->responses->failure(
                'NO_SYNTHESIS',
                sprintf('La campagne %d n\'a pas de synthèse : elle est `%s`.', $id, $campaign->getStatus()->value),
                Response::HTTP_CONFLICT,
            );
        }
        $opponent = $request->query->getString('opponent');
        try {
            $combos = CampaignCombos::at($synthesis, $opponent, $position);
        } catch (\OutOfBoundsException $unknown) {
            return $this->responses->failure(
                'UNKNOWN_OPPONENT',
                $unknown->getMessage(),
                Response::HTTP_UNPROCESSABLE_ENTITY,
            );
        }

        return $this->responses->success([
            'opponent' => $opponent,
            'position' => $position,
            'combos' => $combos,
        ]);
    }
}
