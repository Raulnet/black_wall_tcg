<?php

declare(strict_types=1);

namespace App\Api;

use App\Core\Game\Entity\Game;
use App\Core\Simulation\Native\NativeConfigFile;
use App\Core\Simulation\Native\NativeConfigUnreadable;
use App\Core\Simulation\Native\NativeGameEngineUnavailable;
use App\Core\Simulation\Service\SimulationCampaignService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Les réglages d'un jeu dans `native_config.json`, lus et écrits depuis l'admin (cyberpunk E14/4.1).
 *
 * <a id="ecrit-applique"></a>
 * **Écrits n'est pas appliqués** : le service lit le fichier à son démarrage, et rien ici ne peut le redémarrer.
 * Chaque réponse rend donc les deux côte à côte — `written`, la section du fichier, et `applied`, ce que le service
 * dit avoir lu — et la commande qui fait passer l'un dans l'autre. `applied` à `null`, avec sa raison : le service ne
 * répond pas, ou joue une campagne ; ce qui est écrit se lit et s'écrit quand même.
 */
#[Route('/api/{gameSlug}/simulation-settings', requirements: ['gameSlug' => '[a-z0-9_-]+'])]
final class SimulationSettingsController extends AbstractController
{
    /** L'attente du service, en secondes : occupé par une campagne, il ne répondrait qu'à la fin. */
    private const float PATIENCE = 2.0;

    private const string APPLY = 'docker compose restart engine';

    public function __construct(
        private readonly SimulationResponses $responses,
        private readonly SimulationCampaignService $campaigns,
        private readonly NativeConfigFile $file,
    ) {
    }

    #[Route('', name: 'api_simulation_settings_show', methods: ['GET'])]
    public function show(string $gameSlug): JsonResponse
    {
        $game = $this->responses->game($gameSlug, $this->getUser());

        return $game instanceof JsonResponse ? $game : $this->sideBySide($game);
    }

    /** `{settings}` : la section entière, qui remplace celle du jeu ; celles des autres jeux ne changent pas. */
    #[Route('', name: 'api_simulation_settings_write', methods: ['PUT'])]
    public function write(string $gameSlug, Request $request): JsonResponse
    {
        $game = $this->responses->game($gameSlug, $this->getUser());
        if ($game instanceof JsonResponse) {
            return $game;
        }
        $settings = $this->responses->body($request, 'settings')['settings'] ?? null;
        if (null === $settings) {
            return $this->responses->failure(
                'MALFORMED_BODY',
                'Attendu : {"settings": {…}}.',
                Response::HTTP_BAD_REQUEST,
            );
        }
        $violations = $this->campaigns->settingsViolations($game, $settings) ?? [];
        if ([] !== $violations || [] === $settings) {
            return $this->responses->failure(
                'INVALID_SETTINGS',
                'Les réglages sont refusés ; rien n\'est écrit.',
                Response::HTTP_UNPROCESSABLE_ENTITY,
                $violations,
            );
        }
        try {
            $this->file->write($gameSlug, $settings);
        } catch (NativeConfigUnreadable $unreadable) {
            return $this->unreadable($unreadable);
        }

        return $this->sideBySide($game);
    }

    private function sideBySide(Game $game): JsonResponse
    {
        try {
            $written = $this->file->section((string) $game->getSlug());
        } catch (NativeConfigUnreadable $unreadable) {
            return $this->unreadable($unreadable);
        }
        $applied = $silence = null;
        try {
            $applied = $this->campaigns->settings($game, self::PATIENCE);
        } catch (NativeGameEngineUnavailable $unavailable) {
            $silence = $unavailable->getMessage();
        }

        return $this->responses->success([
            'written' => $written,
            'applied' => $applied,
            'appliedError' => $silence,
            'applyWith' => self::APPLY,
        ]);
    }

    private function unreadable(NativeConfigUnreadable $unreadable): JsonResponse
    {
        return $this->responses->failure('UNREADABLE_SETTINGS', $unreadable->getMessage(), Response::HTTP_CONFLICT);
    }
}
