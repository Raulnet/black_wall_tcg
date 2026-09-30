<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Scoring;

use App\Core\AI\Scoring\LinearFeatureScorer;

/**
 * **`best_after:{profil}` — la réponse dont l'état résultant score le mieux** (task-176, ⚖️ n°2 option A).
 *
 * <a id="une-politique-pour-tous-les-genres"></a>
 * ## Une seule politique, et elle répond à tous les genres qu'on lui tend
 *
 * Coût optionnel, porte de résolution, remplacement, forme d'un jeu, fenêtre de Reactions, prédiction, choix de
 * carte, cible, mode, case : la QUESTION diffère, la réponse a toujours la même forme — un identifiant parmi ceux
 * que le moteur offre. L'arbitre (`RiftboundAdvanceSession`) joue chacun sur une copie et tend à cette politique
 * les lectures de l'état qui suit ; elle rend l'identifiant du meilleur. `session_decisions.kind` dit le genre,
 * `decided_by` dit ce qui a répondu — deux colonnes, jamais un nom par genre pour un seul comportement.
 *
 * **« S'arrêter » est une réponse comme une autre** : `done`, `keep`, `decline` et la passe concourent au même
 * titre, et un ex æquo garde la première de l'offre ({@see ActionScoring} `#egalite`) — donc une réponse qui ne
 * change rien à l'état ne l'emporte jamais sur celle qui vient avant elle.
 *
 * Aucun littéral numérique : les poids sont ceux de `SeatWeights`, `uniform` pour le profil `plays_everything`.
 */
final readonly class BestAfterStatePolicy implements ScoringPolicy
{
    public const PREFIX = 'best_after:';

    private ActionScoring $scoring;

    public function __construct(
        private SeatWeights $weights,
    ) {
        $this->scoring = new ActionScoring(new LinearFeatureScorer(), $weights);
    }

    /** Toutes les lectures d'état à 1 — voir {@see StateReading::uniform()}. */
    public static function uniform(): self
    {
        return new self(SeatWeights::named(SeatWeights::UNIFORM, StateReading::uniform()));
    }

    public function name(): string
    {
        return self::PREFIX . $this->weights->profile;
    }

    public function choose(AfterStateView $view): string
    {
        return $this->scoring->best($view->candidates)
            ?? throw new \LogicException('A look-ahead was ranked with no candidate.');
    }

    public function explain(array $candidates): array
    {
        return $this->scoring->explain($candidates);
    }
}
