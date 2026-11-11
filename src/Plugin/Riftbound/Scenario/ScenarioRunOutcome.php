<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Scenario;

use App\Core\Evaluation\Term;
use App\Core\Evaluation\TermStatus;

/**
 * **L'issue d'un scénario joué, à ses deux niveaux** (task 3.10, guideline §9.2 : « *une bonne réponse pour une
 * mauvaise raison est signalée* »). Nommée `ScenarioRunOutcome` parce que {@see ScenarioOutcome} est déjà
 * `$defs.Outcome` du schéma (ce qu'une ligne donne dans une issue propre, gênée ou punitive).
 *
 * - **Verdict** : `$verdict`, avec l'action prise (`$takenAction`) et l'attendue (`$expectedAction`, la première de
 *   `expected_line`), le `decided_by` de la ligne de journal et le rang du snapshot que la décision a produit.
 * - **Explication** : `$terms`, les termes du contexte de jeu du siège à cet instant. `$explanation` est
 *   `measured` seulement si TOUS les termes le sont ; sinon c'est le statut du premier terme qui ne l'est pas, et
 *   `$explanationReason` sa raison — un refus NOMMÉ et jamais un vert silencieux (les termes de `StateEvaluator`
 *   depuis la task E3/3.4, dont les différés ne sont jamais mesurés). Un contexte sans terme est `unavailable` pour la raison `no_terms`.
 * - **Graine** : `null` pour une position `from_start` (une partie déclarée n'a pas de graine), la graine entière
 *   de la session reprise pour `from_snapshot`.
 */
final readonly class ScenarioRunOutcome
{
    public const NO_TERMS = 'no_terms';

    public TermStatus $explanation;

    public ?string $explanationReason;

    /**
     * @param array<string, Term> $terms le nom du terme => le terme
     */
    public function __construct(
        public ScenarioVerdictStatus $verdict,
        public string $takenAction,
        public string $expectedAction,
        public ?string $decidedBy,
        public int $decisionSequence,
        public array $terms,
        public ?int $seed,
    ) {
        $first = null;
        foreach ($terms as $term) {
            if ($term->status !== TermStatus::Measured) {
                $first = $term;
                break;
            }
        }
        $this->explanation = $terms === [] ? TermStatus::Unavailable : ($first->status ?? TermStatus::Measured);
        $this->explanationReason = $terms === [] ? self::NO_TERMS : $first?->reason;
    }
}
