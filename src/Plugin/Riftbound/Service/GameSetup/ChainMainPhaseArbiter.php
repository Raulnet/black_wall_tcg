<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Plugin\Riftbound\Game\Decision\MainPhase\ChainMainPhasePolicy;
use App\Plugin\Riftbound\Game\Decision\MainPhase\MainPhaseActionKind;
use App\Plugin\Riftbound\Game\Decision\MainPhase\MainPhaseView;
use App\Plugin\Riftbound\Game\Decision\MainPhase\OfferedAction;

/**
 * **L'arbitre d'une Main Phase sous `chain:{profil}`** (E3/3.7, guideline §7.5) : il construit la vue
 * (`ChainViewFactory`, 3.6), la tend à la politique pure (`ChainMainPhasePolicy::decide()`, 2.18), et rend ce que le
 * journal consigne.
 *
 * <a id="detail"></a>
 * ## Ce que `detail` porte
 *
 * - `chain` — `ChainMainPhasePolicy::explain()`, soit `ChainDecision::toArray()` : la trace de comparaison
 *   (`ComparisonTrace::toArray()`) plus l'action, le repli, les options écartées et la classe de l'audit ;
 * - `versions` — `DecisionVersions::toArray()` de la vue (⚖️ E3-10), écrit parce que la chaîne a LU ces données ;
 * - `chain_fallback` — sous un `D(S)` critique seulement, la raison (`critical_space_without_gate`) : la main passe
 *   alors au repli nommé (`ChainFallbackMainPhasePolicy`, la Main Phase de `deck_plan`), et `decided_by` le dit.
 *
 * **Le numéro de décision est le RANG du snapshot lu** : unique dans une partie, relu tel quel par un rejeu, et c'est
 * lui que l'opération du recours porte (`decision_tiebreak:{rang}`, `RiftboundSeatPolicyResolver` `#le-tirage`).
 *
 * <a id="porte-2-sans-parade"></a>
 * **Une porte 2 trouvée sans parade d'un geste joue la passe** — la ligne adverse est le résultat de la porte, et la
 * politique joue son premier pas, la nôtre (`ChainViewFactory` 3.6, `ChainMainPhasePolicy` 2.18). C'est gardé tel
 * quel : une parade de plusieurs gestes est E4.
 *
 * <a id="sans-move-simultane"></a>
 * **Un Move SIMULTANÉ n'entre pas dans la vue** (144.3) : aucun siège CPU ne le joue (`MainPhaseActionKind::MoveGroup`
 * `#le-cpu-ne-le-choisit-pas`, ADR 0065), et la chaîne ne fait pas exception — il reste une alternative du journal.
 */
final readonly class ChainMainPhaseArbiter
{
    public function __construct(private ChainViewFactory $views)
    {
    }

    public function decide(
        GameSession $session,
        GameSnapshot $snapshot,
        MainPhaseView $offer,
        ChainMainPhasePolicy $policy,
        ChainSeat $chain,
    ): ChainTurn {
        $view = $this->views->build(
            $session,
            $snapshot,
            $offer->seatIndex,
            self::withoutGroupMoves($offer),
            $chain->weights,
            $snapshot->getSequence(),
        );
        $decision = $policy->decide($view);
        $detail = ['chain' => $policy->explain($decision), 'versions' => $view->versions->toArray()];
        if (!$decision->isFallback()) {
            return new ChainTurn($decision->actionId, $policy->name(), $detail);
        }

        $fallback = $chain->fallback->because((string) $decision->fallback);

        return new ChainTurn(
            $fallback->choose($offer),
            $fallback->name(),
            [...$detail, 'chain_fallback' => $fallback->reason()],
        );
    }

    /** `#sans-move-simultane`. */
    private static function withoutGroupMoves(MainPhaseView $offer): MainPhaseView
    {
        return new MainPhaseView($offer->seatIndex, array_values(array_filter(
            $offer->actions,
            static fn (OfferedAction $action): bool => MainPhaseActionKind::MoveGroup !== $action->kind,
        )));
    }
}
