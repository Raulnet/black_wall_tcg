<?php

declare(strict_types=1);

namespace App\Api;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Service\DeckChainsService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Les chaînes d'un deck — quelles cartes de sa liste s'enchaînent, et laquelle son plan retient.
 *
 * **Ce contrôleur ne nomme aucun jeu**, comme la création de partie et l'analyse de deck : il
 * résout un identifiant de deck, en déduit le jeu, et demande à `DeckChainsService` le plugin qui
 * sait répondre (`.agent/routing.md`). Toute la règle — ce qu'est une chaîne, ce qui en écarte
 * une, quel critère nomme celle du plan — vit dans le plugin ; il ne reste ici que du HTTP.
 *
 * <a id="pourquoi-async"></a>
 * **Pourquoi une route et pas le rendu de la page.** `/decks/{id}/analyse` rend la **dernière
 * analyse stockée** sans rien recalculer, ce qui est ce qui rend son déterminisme vérifiable. Les
 * chaînes, elles, ne sont stockées nulle part : les dériver pendant le rendu ferait payer à cette
 * page un calcul — l'index d'interactions et un KPI 6 sur chaque appariement — que tout le reste
 * de l'écran évite délibérément. La page sert donc sa coque immédiatement et cette route remplit
 * la section, exactement le découpage que `DeckAnalysisController` documente pour les KPI.
 *
 * **La lecture est publique**, comme `/decks` et `/cards` : une étude de deck est un résultat de
 * mesure, et ce projet publie ses mesures. Rien de secret n'y passe — une chaîne ne porte que des
 * identifiants de cartes d'une liste que la fiche du deck affiche déjà.
 *
 * Cette phrase citait `/sessions` jusqu'au 2026-08-16, et l'appui a cédé : tout le bloc « session »
 * est passé derrière l'authentification (`.agent/routing.md`). Le motif de CETTE route-ci n'a pas
 * bougé pour autant — ce qui a changé est qu'un écran de jeu n'est pas une publication, là où une
 * fiche de deck en est une.
 */
#[Route('/api/decks/{id}/chains', requirements: ['id' => '\d+'])]
final class DeckChainsController extends AbstractController
{
    public function __construct(
        private readonly DeckChainsService $chains,
    ) {
    }

    #[Route('', name: 'api_deck_chains_show', methods: ['GET'])]
    public function show(Deck $deck): JsonResponse
    {
        $chains = $this->chains->chains($deck);

        if ($chains === null) {
            // Un jeu « règlement seul » n'a ni corpus ni index d'interactions, donc pas de
            // chaînes — ce n'est pas un deck sans chaîne, et les deux ne doivent pas rendre la
            // même chose. L'écran, lui, ne demande même pas : il n'affiche pas la section.
            return $this->json([
                'success' => false,
                'error' => [
                    'code' => 'UNSUPPORTED_GAME',
                    'message' => 'This game does not derive chains.',
                ],
            ], Response::HTTP_NOT_FOUND);
        }

        return $this->json([
            'success' => true,
            'data' => $chains,
            'meta' => ['revision' => $deck->getRevision()],
        ]);
    }
}
