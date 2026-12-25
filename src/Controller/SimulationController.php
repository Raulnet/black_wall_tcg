<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Contract\SimulationScreenInterface;
use App\Core\Game\Context\CurrentGame;
use App\Core\Game\Entity\Game;
use App\Core\Simulation\Repository\SimulationCampaignRepository;
use App\Core\Simulation\Service\SimulationScreenService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Les écrans des campagnes de simulations d'un jeu (cyberpunk E14/5.1) : la liste, le formulaire, une campagne, deux
 * côte à côte, les réglages du moteur. Rien à voir avec {@see CampaignController}, le rapport de débit de Riftbound.
 *
 * Des coquilles : chaque page charge ses données par l'API ({@see \App\Api\SimulationCampaignController}), et ce qui
 * est propre au jeu vient de {@see SimulationScreenInterface}. Un compte partout, comme l'API ; un jeu sans ces
 * écrans répond `404`.
 */
#[IsGranted('ROLE_USER')]
#[Route('/games/{id}/simulations', requirements: ['id' => '\d+'])]
final class SimulationController extends AbstractController
{
    public function __construct(
        private readonly SimulationScreenService $screens,
        private readonly CurrentGame $currentGame,
    ) {
    }

    #[Route('', name: 'app_simulation_index', methods: ['GET'])]
    public function index(Game $game): Response
    {
        return $this->page('index', $game);
    }

    #[Route('/new', name: 'app_simulation_new', methods: ['GET'])]
    public function new(Game $game): Response
    {
        return $this->page('new', $game, ['choices' => $this->screen($game)->choices($game)]);
    }

    #[Route('/settings', name: 'app_simulation_settings', methods: ['GET'])]
    public function settings(Game $game): Response
    {
        return $this->page('settings', $game);
    }

    /** `?one=3&other=5` ; ce qui ne se compare pas est dit par l'API, à l'écran. */
    #[Route('/comparison', name: 'app_simulation_comparison', methods: ['GET'])]
    public function comparison(Game $game, Request $request): Response
    {
        return $this->page('comparison', $game, [
            'one' => $request->query->getString('one'),
            'other' => $request->query->getString('other'),
        ]);
    }

    #[Route('/{campaign}', name: 'app_simulation_show', requirements: ['campaign' => '\d{1,9}'], methods: ['GET'])]
    public function show(Game $game, int $campaign, SimulationCampaignRepository $campaigns): Response
    {
        if (0 === $campaigns->count(['id' => $campaign, 'game' => $game])) {
            throw $this->createNotFoundException(
                sprintf('%s has no simulation campaign %d.', (string) $game->getName(), $campaign),
            );
        }

        return $this->page('show', $game, ['campaign' => $campaign]);
    }

    /** @param array<string, mixed> $context */
    private function page(string $page, Game $game, array $context = []): Response
    {
        $screen = $this->screen($game);

        return $this->render("simulation/{$page}.html.twig", [
            ...$context,
            'game' => $this->currentGame->remember($game),
            'screen' => $screen,
            'names' => $screen->names($game),
        ]);
    }

    private function screen(Game $game): SimulationScreenInterface
    {
        return $this->screens->screen($game) ?? throw $this->createNotFoundException(
            sprintf('%s has no simulation campaigns to show.', (string) $game->getName()),
        );
    }
}
