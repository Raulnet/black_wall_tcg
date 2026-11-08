<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\Contract\PlayGameInterface;
use App\Core\Evaluation\Term;
use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Plugin\Riftbound\Game\Decision\Context\PlayGameContext;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBoxes;

/**
 * **Le contexte de jeu d'un siège Riftbound** — l'implémentation de {@see PlayGameInterface} (fiche 3.2). Elle vit
 * à côté de {@see PlayGameContextFactory}, avec les fabriques de vue, et non dans `Game/Decision/` : elle lit des
 * entités Doctrine.
 *
 * <a id="composition"></a>
 * ## Elle compose, elle ne lit rien elle-même
 *
 * Les identifiants de cases deviennent un {@see InformationBoxes} par le chemin de partie (`forPlay: true`), donc
 * `full_state` et un identifiant inconnu sont refusés avant tout ; le contexte du siège est ensuite construit par
 * la 3.1, qui porte ses propres refus (siège hors du Duel, snapshot étranger, siège sans deck).
 *
 * <a id="no-evaluator"></a>
 * ## Un seul terme, l'aveu `no_evaluator`
 *
 * Aucun évaluateur n'existe encore : la réponse est le terme `evaluation`, `unavailable` pour la raison
 * `no_evaluator` (⚖️ n°2 de la task A) — ni un tableau vide, qui dirait « aucun terme » comme une réponse du jeu,
 * ni une exception, qui ferait d'un manque connu un défaut. E3 remplace ce terme par les siens.
 */
final readonly class RiftboundPlayGame implements PlayGameInterface
{
    private const SLUG = 'riftbound';

    public function __construct(private PlayGameContextFactory $contexts)
    {
    }

    public function supports(Game $game): bool
    {
        return $game->getSlug() === self::SLUG;
    }

    public function playGame(GameSession $session, GameSnapshot $snapshot, int $seat, array $boxes): array
    {
        return $this->terms(
            $this->contexts->contextFor($session, $snapshot, $seat, InformationBoxes::fromIds($boxes, forPlay: true)),
        );
    }

    /**
     * <a id="sans-session"></a>
     * **Les termes d'un contexte déjà construit** — la moitié de {@see self::playGame()} qui ne lit aucune entité
     * (task 3.10). Le coureur de scénario l'appelle sur une partie jouée EN MÉMOIRE, qu'aucune `GameSession` en base
     * ne porte (⚖️ B1) : son contexte est construit sans session, avec `Knowledge::empty()` (le contexte sans
     * session que la 3.9 garde), et la réponse est celle de `playGame()` sur le même siège.
     *
     * @return array<string, Term> le nom du terme => le terme
     */
    public function terms(PlayGameContext $context): array
    {
        $term = Term::unavailable('evaluation', 'no_evaluator');

        return [$term->name => $term];
    }
}
