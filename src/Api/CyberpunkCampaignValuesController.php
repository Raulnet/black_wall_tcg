<?php

declare(strict_types=1);

namespace App\Api;

use App\Core\Game\Entity\Game;
use App\Core\Simulation\Repository\SimulationCampaignRepository;
use App\Core\Simulation\SimulationCampaignStatus;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Simulation\Values\CampaignValues;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Les values des campagnes de Cyberpunk TCG (cyberpunk E16/4.1) : celles d'une campagne dans le pool de son
 * scénario, et celles de plusieurs côte à côte contre leur moyenne commune. Le reste d'une campagne est servi par {@see
 * SimulationCampaignController}, générique ; une value n'a de sens que pour ce jeu, d'où un chemin à lui.
 *
 * **Rien ne se calcule ici** : la lecture est au plugin ({@see CampaignValues}), un niveau à la fois.
 *
 * <a id="trois-reponses"></a>
 * **Trois réponses distinctes** : `404 UNKNOWN_CAMPAIGN`, elle n'existe pas ; `409 NO_SYNTHESIS`, elle n'est pas
 * finie ; `200` avec `reading: null`, elle n'a pas compté ses values — une réponse, pas une erreur.
 *
 * @phpstan-import-type Summary from SimulationCampaignRepository
 */
#[Route('/api/cyberpunk/simulation-campaigns')]
final class CyberpunkCampaignValuesController extends AbstractController
{
    public function __construct(
        private readonly SimulationResponses $responses,
        private readonly SimulationCampaignRepository $campaigns,
        private readonly CampaignValues $values,
    ) {
    }

    /** `?level=byOpponent` ; sans lui, `all`. */
    #[Route(
        '/{id}/values',
        name: 'api_cyberpunk_campaign_values',
        requirements: ['id' => '\d{1,9}'],
        methods: ['GET'],
    )]
    public function show(int $id, Request $request): JsonResponse
    {
        $game = $this->responses->game(CyberpunkGame::SLUG, $this->getUser());
        if ($game instanceof JsonResponse) {
            return $game;
        }
        $level = $this->level($request);
        if ($level instanceof JsonResponse) {
            return $level;
        }
        $campaigns = $this->finished($game, [$id]);
        if ($campaigns instanceof JsonResponse) {
            return $campaigns;
        }

        return $this->responses->success([
            'campaign' => self::row($campaigns[0]),
            'level' => $level,
            ...$this->values->of($game, $campaigns[0], $level),
        ]);
    }

    /** `?campaigns=3,5,8&level=all` : au moins deux, rendues dans cet ordre. */
    #[Route('/values', name: 'api_cyberpunk_campaign_values_side_by_side', methods: ['GET'])]
    public function sideBySide(Request $request): JsonResponse
    {
        $game = $this->responses->game(CyberpunkGame::SLUG, $this->getUser());
        if ($game instanceof JsonResponse) {
            return $game;
        }
        $level = $this->level($request);
        if ($level instanceof JsonResponse) {
            return $level;
        }
        $asked = $request->query->getString('campaigns');
        $ids = 1 === preg_match('/^\d{1,9}(,\d{1,9})+$/D', $asked) ? array_map(intval(...), explode(',', $asked)) : [];
        if ([] === $ids || $ids !== array_unique($ids)) {
            return $this->responses->failure(
                'INVALID_CAMPAIGNS',
                'Attendu : ?campaigns=3,5 — au moins deux campagnes, chacune une fois.',
                Response::HTTP_UNPROCESSABLE_ENTITY,
            );
        }
        $campaigns = $this->finished($game, $ids);

        return $campaigns instanceof JsonResponse ? $campaigns : $this->responses->success([
            'level' => $level,
            'campaigns' => array_map(
                static fn (array $campaign, ?array $reading): array => [
                    'campaign' => self::row($campaign),
                    'reading' => $reading,
                ],
                $campaigns,
                $this->values->sideBySide($campaigns, $level),
            ),
        ]);
    }

    private function level(Request $request): string|JsonResponse
    {
        $level = $request->query->getString('level', CampaignValues::LEVELS[0]);

        return \in_array($level, CampaignValues::LEVELS, true) ? $level : $this->responses->failure(
            'INVALID_LEVEL',
            sprintf('Un niveau est l\'un de : %s.', implode(', ', CampaignValues::LEVELS)),
            Response::HTTP_UNPROCESSABLE_ENTITY,
        );
    }

    /**
     * Ces campagnes sans leur synthèse, ou le refus de la première qui n'existe pas ou n'est pas finie.
     *
     * @param non-empty-list<int> $ids
     *
     * @return non-empty-list<Summary>|JsonResponse
     */
    private function finished(Game $game, array $ids): array|JsonResponse
    {
        $known = array_column($this->campaigns->summaries($game), null, 'id');
        $campaigns = [];
        foreach ($ids as $id) {
            $campaign = $known[$id] ?? null;
            if (null === $campaign) {
                return $this->responses->failure(
                    'UNKNOWN_CAMPAIGN',
                    sprintf('Le jeu « %s » n\'a pas la campagne %d.', CyberpunkGame::SLUG, $id),
                    Response::HTTP_NOT_FOUND,
                );
            }
            if (SimulationCampaignStatus::Finished !== $campaign['status']) {
                return $this->responses->failure(
                    'NO_SYNTHESIS',
                    sprintf('La campagne %d n\'a pas de synthèse : elle est `%s`.', $id, $campaign['status']->value),
                    Response::HTTP_CONFLICT,
                );
            }
            $campaigns[] = $campaign;
        }

        return $campaigns;
    }

    /**
     * La campagne comme la liste des campagnes la rend.
     *
     * @param Summary $campaign
     *
     * @return array<string, mixed>
     */
    private static function row(array $campaign): array
    {
        return [...$campaign, 'createdAt' => $campaign['createdAt']->format(\DateTimeInterface::ATOM)];
    }
}
