<?php

declare(strict_types=1);

namespace App\Api;

use App\Core\Game\Entity\Game;
use App\Core\Session\SeedFactory;
use App\Core\Simulation\Entity\SimulationCampaign;
use App\Core\Simulation\Repository\SimulationCampaignRepository;
use App\Core\Simulation\Service\SimulationCampaignLauncher;
use App\Core\Simulation\Service\SimulationCampaignQueue;
use App\Core\Simulation\Service\SimulationCampaignService;
use App\Core\Simulation\Service\SimulationCampaignTracker;
use App\Core\Simulation\SimulationCampaignAlreadyLaunched;
use App\Core\Simulation\SimulationCampaignRefused;
use App\Core\Simulation\SimulationScenarioRefused;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Les campagnes de simulations d'un jeu — les lister, en créer une, la lire, la lancer, en comparer deux (cyberpunk
 * E14/4.1). Rien à voir avec {@see \App\Controller\CampaignController}, le rapport de débit de Riftbound.
 *
 * **Aucune de ces routes n'interroge le moteur** : un service à un fil ne répond à rien pendant qu'il joue une
 * campagne, et une campagne en cours doit se lire. Lancer rend la main tout de suite ({@see
 * SimulationCampaignQueue}).
 *
 * La configuration, les réglages et la synthèse sont au plugin : ils traversent sans être lus.
 */
#[Route('/api/{gameSlug}/simulation-campaigns', requirements: ['gameSlug' => '[a-z0-9_-]+'])]
final class SimulationCampaignController extends AbstractController
{
    public function __construct(
        private readonly SimulationResponses $responses,
        private readonly SimulationCampaignRepository $campaigns,
        private readonly SimulationCampaignService $service,
        private readonly SimulationCampaignLauncher $launcher,
        private readonly SimulationCampaignQueue $queue,
        private readonly SimulationCampaignTracker $tracker,
        private readonly SeedFactory $seeds,
        private readonly EntityManagerInterface $manager,
    ) {
    }

    /** De la plus récente à la plus ancienne, sans leur synthèse. */
    #[Route('', name: 'api_simulation_campaign_index', methods: ['GET'])]
    public function index(string $gameSlug): JsonResponse
    {
        $game = $this->responses->game($gameSlug, $this->getUser());

        return $game instanceof JsonResponse ? $game : $this->responses->success(array_map(
            function (array $campaign): array {
                ['progress' => $progress, 'progressAt' => $at] = $campaign;
                unset($campaign['progressAt']);

                return [
                    ...$campaign,
                    'progress' => $this->tracker->read($campaign['status'], $progress, $at),
                    'createdAt' => $campaign['createdAt']->format(\DateTimeInterface::ATOM),
                ];
            },
            $this->campaigns->summaries($game),
        ));
    }

    /** `{configuration, seed?, scenario?}` : une graine absente est tirée, sans scénario, seule. Rien n'est joué. */
    #[Route('', name: 'api_simulation_campaign_create', methods: ['POST'])]
    public function create(string $gameSlug, Request $request): JsonResponse
    {
        $game = $this->responses->game($gameSlug, $this->getUser());
        if ($game instanceof JsonResponse) {
            return $game;
        }
        $body = $this->responses->body($request, 'configuration', ['seed', 'scenario']);
        $seed = $body['seed'] ?? null;
        $scenario = $body['scenario'] ?? null;
        if (null === $body || (null !== $seed && !\is_int($seed)) || (null !== $scenario && !\is_string($scenario))) {
            return $this->responses->failure(
                'MALFORMED_BODY',
                'Attendu : {"configuration": {…}, "seed": <entier, facultatif>, "scenario": <texte, facultatif>}.',
                Response::HTTP_BAD_REQUEST,
            );
        }
        try {
            $campaign = $this->launcher->create(
                $game,
                $body['configuration'],
                $this->seeds->resolve($seed),
                $scenario,
            );
        } catch (SimulationCampaignRefused $refused) {
            return $this->responses->failure(
                'INVALID_CONFIGURATION',
                'La configuration est refusée ; rien n\'est créé.',
                Response::HTTP_UNPROCESSABLE_ENTITY,
                $refused->violations,
            );
        } catch (SimulationScenarioRefused $refused) {
            return $this->responses->failure(
                'INVALID_SCENARIO',
                $refused->getMessage(),
                Response::HTTP_UNPROCESSABLE_ENTITY,
            );
        } catch (\InvalidArgumentException) {
            return $this->responses->failure(
                'INVALID_SEED',
                sprintf('Une graine va de 0 à %d.', SeedFactory::MAX_SEED),
                Response::HTTP_UNPROCESSABLE_ENTITY,
            );
        }

        return $this->responses->success($this->read($campaign), Response::HTTP_CREATED);
    }

    /** La campagne, et ce que son jeu montre d'un coup de sa synthèse quand elle est finie. */
    #[Route('/{id}', name: 'api_simulation_campaign_show', requirements: ['id' => '\d{1,9}'], methods: ['GET'])]
    public function show(string $gameSlug, int $id): JsonResponse
    {
        $campaign = $this->campaign($gameSlug, $id);

        if ($campaign instanceof JsonResponse) {
            return $campaign;
        }
        $synthesis = $campaign->getSynthesis();

        return $this->responses->success($this->read($campaign) + [
            'synthesis' => null === $synthesis ? null : $this->service->shown($campaign->getGame(), $synthesis),
        ]);
    }

    /** `202` : elle est `running`, et un autre processus la jouera. */
    #[Route(
        '/{id}/launch',
        name: 'api_simulation_campaign_launch',
        requirements: ['id' => '\d{1,9}'],
        methods: ['POST'],
    )]
    public function launch(string $gameSlug, int $id): JsonResponse
    {
        $campaign = $this->campaign($gameSlug, $id);
        if ($campaign instanceof JsonResponse) {
            return $campaign;
        }
        try {
            $this->queue->launch($campaign);
        } catch (SimulationCampaignAlreadyLaunched $launched) {
            return $this->responses->failure('ALREADY_LAUNCHED', $launched->getMessage(), Response::HTTP_CONFLICT);
        }

        return $this->responses->success($this->read($campaign), Response::HTTP_ACCEPTED);
    }

    /**
     * `?one=3&other=5` : les deux campagnes, et leurs synthèses côte à côte dans les clefs du plugin.
     *
     * Chacune est réduite à ce que son jeu en montre avant que l'autre soit lue : entière, une synthèse peut prendre
     * 180 Mo une fois décodée.
     */
    #[Route('/comparison', name: 'api_simulation_campaign_compare', methods: ['GET'])]
    public function compare(string $gameSlug, Request $request): JsonResponse
    {
        $read = [];
        $syntheses = [];
        foreach (['one', 'other'] as $side) {
            $id = $request->query->getString($side);
            $campaign = $this->campaign($gameSlug, 1 === preg_match('/^\d{1,9}$/', $id) ? (int) $id : 0);
            if ($campaign instanceof JsonResponse) {
                return $campaign;
            }
            $synthesis = $campaign->getSynthesis();
            if (null === $synthesis) {
                return $this->responses->failure(
                    'NO_SYNTHESIS',
                    sprintf('La campagne %s n\'a pas de synthèse : elle est `%s`.', $id, $campaign->getStatus()->value),
                    Response::HTTP_CONFLICT,
                );
            }
            $read[$side] = $this->read($campaign);
            $game = $campaign->getGame();
            $syntheses[] = $this->service->shown($game, $synthesis) ?? [];
            $this->manager->detach($campaign);
            unset($campaign, $synthesis);
        }

        return $this->responses->success([...$read, 'comparison' => $this->service->compare($game, ...$syntheses)]);
    }

    /** La campagne de ce jeu, ou le refus : celle d'un autre jeu n'existe pas ici. */
    private function campaign(string $gameSlug, int $id): SimulationCampaign|JsonResponse
    {
        $game = $this->responses->game($gameSlug, $this->getUser());

        return $game instanceof Game
            ? $this->campaigns->findOneBy(['id' => $id, 'game' => $game]) ?? $this->responses->failure(
                'UNKNOWN_CAMPAIGN',
                sprintf('Le jeu « %s » n\'a pas cette campagne.', $gameSlug),
                Response::HTTP_NOT_FOUND,
            )
            : $game;
    }

    /** @return array<string, mixed> la campagne sans sa synthèse, comme la liste la rend */
    private function read(SimulationCampaign $campaign): array
    {
        return [
            'id' => $campaign->getId(),
            'status' => $campaign->getStatus(),
            'seed' => $campaign->getSeed(),
            'scenario' => $campaign->getScenario(),
            'games' => $campaign->getGames(),
            'progress' => $this->tracker->read(
                $campaign->getStatus(),
                $campaign->getProgress(),
                $campaign->getProgressAt(),
            ),
            'configuration' => $campaign->getConfiguration(),
            'settings' => $campaign->getSettings(),
            'createdAt' => $campaign->getCreatedAt()->format(\DateTimeInterface::ATOM),
        ];
    }
}
