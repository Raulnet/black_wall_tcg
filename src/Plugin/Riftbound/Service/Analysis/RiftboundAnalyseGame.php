<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\Analysis;

use App\Core\Contract\AnalyseGameInterface;
use App\Core\Evaluation\Term;
use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;

/**
 * **Le contexte d'analyse d'une partie Riftbound** — l'implémentation de {@see AnalyseGameInterface} (fiche 3.4), le
 * jumeau de {@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayGame}. Elle vit avec le contexte d'analyse
 * qu'elle compose, hors de `Game/Decision/` : elle lit l'état complet, que le chemin de décision ne lit jamais
 * (RFT-IA-001, `DecisionAnalysisBoundaryTest`).
 *
 * <a id="composition"></a>
 * ## Elle compose, elle ne lit rien elle-même
 *
 * Le contexte est construit par {@see AnalyseGameContextFactory} (3.3) pour ses refus — un snapshot d'une autre
 * session est refusé avant toute restauration — et n'est pas lu ensuite, puisqu'aucun évaluateur ne le lit encore.
 *
 * <a id="no-evaluator"></a>
 * ## Un seul terme, l'aveu `no_evaluator`
 *
 * Le même aveu que la 3.2 (⚖️ n°2 de la task A) : le terme `evaluation`, `unavailable` pour la raison
 * `no_evaluator` — ni un tableau vide, qui dirait « aucun terme » comme une réponse du jeu, ni une exception, qui
 * ferait d'un manque connu un défaut. L'évaluateur de E3 lit les faits publics d'un siège, pas l'état complet :
 * ce que ce contexte rend est une question pour E5.
 */
final readonly class RiftboundAnalyseGame implements AnalyseGameInterface
{
    private const SLUG = 'riftbound';

    public function __construct(private AnalyseGameContextFactory $contexts)
    {
    }

    public function supports(Game $game): bool
    {
        return $game->getSlug() === self::SLUG;
    }

    public function analyseGame(GameSession $session, GameSnapshot $snapshot): array
    {
        $this->contexts->contextFor($session, $snapshot);

        $term = Term::unavailable('evaluation', 'no_evaluator');

        return [$term->name => $term];
    }
}
