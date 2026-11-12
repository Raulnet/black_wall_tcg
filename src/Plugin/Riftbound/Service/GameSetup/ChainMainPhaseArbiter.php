<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Plugin\Riftbound\Game\AwaitingKind;
use App\Plugin\Riftbound\Game\Decision\MainPhase\ChainMainPhasePolicy;
use App\Plugin\Riftbound\Game\Decision\MainPhase\MainPhaseActionKind;
use App\Plugin\Riftbound\Game\Decision\MainPhase\MainPhaseView;
use App\Plugin\Riftbound\Game\Decision\MainPhase\OfferedAction;
use App\Repository\SessionDecisionRepository;
use Psr\Log\LoggerInterface;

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
 * - `copies` — le budget de copies de la décision (E3/3.5.1, `CopyBudget::toArray()`) : copies jouées (`played`), de
 *   recherche, d'arrivée, le budget, les états reconnus, et la porte qui l'a atteint (`exhausted_at`, `null` sinon) ;
 * - `committed_by` — sur une ligne ENGAGÉE seulement (`#decision-engagee`, 3.7.1), et alors seule : le rang de la
 *   ligne qui a porté la décision de la chaîne ; aucune vue n'a été construite, donc ni `chain`, ni `versions`, ni
 *   `copies` ;
 * - `chain_fallback` — sous un `D(S)` critique seulement, la raison (`critical_space_without_gate`) : la main passe
 *   alors au repli nommé (`ChainFallbackMainPhasePolicy`, la Main Phase de `deck_plan`), et `decided_by` le dit.
 *
 * **Le numéro de décision est le RANG du snapshot lu** : unique dans une partie, relu tel quel par un rejeu, et c'est
 * lui que l'opération du recours porte (`decision_tiebreak:{rang}`, `RiftboundSeatPolicyResolver` `#le-tirage`).
 *
 * <a id="budget-atteint"></a>
 * ## Le budget atteint se NOTE (ADR 0174, point 4)
 *
 * Trois endroits, et aucun n'est facultatif — un budget atteint en silence serait une décision prise sur une lecture
 * tronquée sans que personne le sache : **la trace** (`detail.chain`, le résultat de la porte porte
 * `search_budget_exhausted` et `copies_played` ; `detail.copies`), **le journal du serveur** (une ligne `warning` par
 * décision qui l'atteint : session, rang, siège, porte, copies jouées, budget), et **`riftbound:game:measure`**, qui
 * compte ces décisions et la distribution des copies depuis `detail.copies`.
 *
 * <a id="porte-2-sans-parade"></a>
 * **Une porte 2 trouvée sans parade d'un geste joue la passe** — la ligne adverse est le résultat de la porte, et la
 * politique joue son premier pas, la nôtre (`ChainViewFactory` 3.6, `ChainMainPhasePolicy` 2.18). C'est gardé tel
 * quel : une parade de plusieurs gestes est E4.
 *
 * <a id="decision-engagee"></a>
 * ## Une décision ENGAGÉE se lit dans le journal (E3/3.7.1)
 *
 * Quand le Rune Pool ne couvre pas l'action retenue, le pas du siège est un tap (`RiftboundAdvanceSession`
 * `#tape-puis-pose`, 357.1.a / 445.2.c), et la chaîne a décidé sur ce tap : la ligne porte `chain`, `versions`,
 * `copies` et `detail.paysFor = X`. Au pas suivant, **avant de construire la vue**, l'arbitre lit la dernière décision
 * appliquée de ce siège (`SessionDecisionRepository::lastOfSeat()`) ; la décision est engagée quand c'est un tap
 * (`kind = discretionary`, `detail.paysFor = X`) **du même tour**, et que **X est encore offert**. L'arbitre rend
 * alors X sans vue : `RiftboundAdvanceSession` poursuit le paiement par la politique de paiement tant que le pool ne
 * couvre pas X (`decided_by = most_runes_ready`, `paysFor`, ni `chain`, ni `versions`, ni `copies`), puis joue X.
 * Chaque ligne engagée porte `detail.committed_by` : le rang (`session_decisions.sequence`) de la ligne qui a porté
 * la décision de la chaîne — le premier tap —, recopié de tap en tap pour que la trace se retrouve d'une lecture.
 *
 * **L'engagement tombe** quand X n'est plus offert, quand le tour a changé, ou quand la dernière décision du siège n'est
 * plus ce tap (le siège a répondu à autre chose : il n'est plus dans la Main Phase où il payait) : la chaîne décide à
 * nouveau, vue reconstruite. Une réaction adverse qui changerait l'offre (430.3) n'ouvre pas de fenêtre au milieu d'un
 * paiement de Main Phase ; si elle retirait X, l'engagement tomberait avec l'offre.
 *
 * **Une copie n'a pas de journal** (`RiftboundLookahead` : session non persistée, `id` nul) : aucune dernière décision
 * n'y existe, l'engagement ne s'y applique pas — et la copie n'a de toute façon pas d'arbitre, son siège `chain:` joue
 * le repli nommé (3.7). Un journal qui n'écrit rien (le simulateur sans base) rend la même réponse : rien d'engagé.
 *
 * <a id="sans-move-simultane"></a>
 * **Un Move SIMULTANÉ n'entre pas dans la vue** (144.3) : aucun siège CPU ne le joue (`MainPhaseActionKind::MoveGroup`
 * `#le-cpu-ne-le-choisit-pas`, ADR 0065), et la chaîne ne fait pas exception — il reste une alternative du journal.
 */
final readonly class ChainMainPhaseArbiter
{
    public const BUDGET_REACHED = 'Chain decision reached its copy budget';

    public function __construct(
        private ChainViews $views,
        private LoggerInterface $logger,
        private SessionDecisionRepository $journal,
    ) {
    }

    public function decide(
        GameSession $session,
        GameSnapshot $snapshot,
        MainPhaseView $offer,
        ChainMainPhasePolicy $policy,
        ChainSeat $chain,
    ): ChainTurn {
        $committed = $this->committed($session, $snapshot, $offer, $policy, $chain);
        if (null !== $committed) {
            return $committed;
        }
        $built = $this->views->counted(
            $session,
            $snapshot,
            $offer->seatIndex,
            self::withoutGroupMoves($offer),
            $chain->weights,
            $snapshot->getSequence(),
        );
        $view = $built->view;
        $this->noteBudget($session, $snapshot, $offer->seatIndex, $built->copies);
        $decision = $policy->decide($view);
        $detail = [
            'chain' => $policy->explain($decision),
            'versions' => $view->versions->toArray(),
            'copies' => $built->copies->toArray(),
        ];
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

    /** `#decision-engagee` — l'action que la chaîne a engagée et que le siège paie encore, ou `null`. */
    private function committed(
        GameSession $session,
        GameSnapshot $snapshot,
        MainPhaseView $offer,
        ChainMainPhasePolicy $policy,
        ChainSeat $chain,
    ): ?ChainTurn {
        $last = null === $session->getId() ? null : $this->journal->lastOfSeat($session, $offer->seatIndex);
        $paysFor = $last?->getDetail()['paysFor'] ?? null;
        if (null === $last || !\is_string($paysFor) || AwaitingKind::Discretionary->value !== $last->getKind()) {
            return null;
        }
        if ($last->getSnapshot()?->getTurnNumber() !== $snapshot->getTurnNumber()
            || [] === array_filter($offer->actions, static fn (OfferedAction $a): bool => $a->id === $paysFor)) {
            return null;
        }
        $rank = $last->getDetail()['committed_by'] ?? $last->getSequence();
        \assert(\is_int($rank));
        $decision = $rank === $last->getSequence() ? $last : $this->journal->findOneBy([
            'session' => $session,
            'seatIndex' => $offer->seatIndex,
            'sequence' => $rank,
        ]);
        $reason = $decision?->getDetail()['chain_fallback'] ?? null;

        return new ChainTurn(
            $paysFor,
            \is_string($reason) ? $chain->fallback->because($reason)->name() : $policy->name(),
            ['committed_by' => $rank],
        );
    }

    /** `#budget-atteint` — la ligne du journal du serveur, une par décision qui a atteint son budget. */
    private function noteBudget(GameSession $session, GameSnapshot $snapshot, int $seat, CopyBudget $copies): void
    {
        $gate = $copies->exhaustedAt();
        if (null === $gate) {
            return;
        }
        $this->logger->warning(self::BUDGET_REACHED, [
            'session' => $session->getId(),
            'rank' => $snapshot->getSequence(),
            'seat' => $seat,
            'gate' => $gate->value,
            'copies_played' => $copies->played(),
            'budget' => $copies->copies,
        ]);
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
