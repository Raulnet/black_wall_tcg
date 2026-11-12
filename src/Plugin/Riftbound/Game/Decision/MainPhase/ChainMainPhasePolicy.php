<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\MainPhase;

use App\Plugin\Riftbound\Game\Decision\Chain\ChainDecision;
use App\Plugin\Riftbound\Game\Decision\Chain\ChainView;
use App\Plugin\Riftbound\Game\Decision\Chain\DecisionSpace;
use App\Plugin\Riftbound\Game\Decision\Chain\Gate;
use App\Plugin\Riftbound\Game\Decision\Chain\LegalityResult;
use App\Plugin\Riftbound\Game\Decision\Chain\LineComparator;
use App\Plugin\Riftbound\Game\Decision\Chain\Option;
use App\Plugin\Riftbound\Game\Decision\Chain\OptionCandidate;
use App\Plugin\Riftbound\Game\Decision\Chain\SweepResult;
use App\Plugin\Riftbound\Game\Decision\Chain\Tiebreak;

/**
 * **La politique de la chaîne** — guideline §7.5 : « *une politique de phase principale de plus dans le catalogue
 * existant […] Elle lit des vues et le Snapshot de l'IA, jamais le plateau* » ; ⚖️ n°7 (ADR 0169) : son nom et sa
 * place, `Game/Decision/MainPhase/`, `behaviour` `chain:{profil}`. E3/2.18.
 *
 * <a id="forme"></a>
 * ## Elle se joue par `decide()`, pas par `choose()`
 *
 * La chaîne lit une {@see ChainView} — la {@see MainPhaseView} et tout le reste (options jouées sur une copie,
 * portes, `D(S)`, valeurs du deck, poids, graine) —, que seul l'arbitre sait construire (`ChainViewFactory`, E3/3.6).
 * Elle expose donc {@see self::decide()}, et {@see self::choose()} **lève** en le disant. C'est la forme qui laisse
 * {@see MainPhasePolicy} et les politiques existantes intactes : une vue posée sur la politique par un `withView()`
 * en ferait un objet à état entre deux appels, et une politique lue sans sa vue jouerait en silence.
 *
 * <a id="pure"></a>
 * ## Pure
 *
 * Aucun service qui lise l'état n'est injecté : tout vient de la vue. Le constructeur reçoit le **nom du profil**
 * (`name()`) et le **recours** ({@see Tiebreak}, que `DecisionDraw` implémente, E3/2.17) — une source de hasard
 * nommée par opération, pas une lecture de partie. Elle est reçue au constructeur plutôt que construite depuis
 * `ChainView::$seed` parce que la construire demanderait d'importer `Game\Random\`, hors de `Decision\` ; et parce que
 * **quelle** `RandomOperations` le recours tire (celle du plateau, ou une dérivée de la graine de la partie) est la
 * question que la 3.6 tranche, pas celle-ci.
 *
 * <a id="regle"></a>
 * ## La règle de décision
 *
 * 1. **La vue est celle du profil** : des poids d'un autre profil que celui du nom se refusent — `decided_by` dirait
 *    `chain:uniform` d'une décision notée par d'autres poids.
 * 2. **Porte 3 `refused`** : la séquence trouvée (porte 1 ou 2), rejouée, a été refusée par le moteur ; l'option qui
 *    regroupe son premier pas est **écartée** de `A(S)` et de `D(S)` avant la comparaison (`ChainDecision.php
 *    #ecartees`). Aucune autre option ne bouge.
 * 3. **`D(S)` vide sans porte qui tranche** : le repli, **dit** — `ChainDecision::fallback()`, raison
 *    `critical_space_without_gate`, ni littéral ni poids : la chaîne ne choisit rien et le repli nommé de l'appelant
 *    prend la main (guideline §7.2, E3/3.7).
 * 4. Sinon **`LineComparator::compare()`** : une porte 1 ou 2 `found` et acceptée y tranche déjà (six étages
 *    `silent`, le choix est le premier pas de la séquence — la séquence quand c'est la porte 1, la parade quand c'est
 *    la 2) ; sinon les cinq étages puis le recours. L'option retenue se joue par son **représentant**
 *    ({@see Option::representative()}, la première action de l'offre).
 * 5. **Le Pass rend `null`** : finir la phase, `MainPhasePolicy::choose()` `#null`. Un identifiant hors de l'offre
 *    se refuse — un défaut de l'arbitre, pas un refus poli.
 *
 * **La porte 4 ne bloque jamais** : sa classe est recopiée dans la décision (`ChainDecision.php#porte-4`).
 */
final readonly class ChainMainPhasePolicy implements MainPhasePolicy
{
    public const PREFIX = 'chain:';

    private LineComparator $comparator;

    public function __construct(
        private string $profile,
        private Tiebreak $tiebreak,
    ) {
        if ('' === trim($profile)) {
            throw new \InvalidArgumentException('The chain is named by its profile: none was given.');
        }
        $this->comparator = new LineComparator();
    }

    public function name(): string
    {
        return self::PREFIX . $this->profile;
    }

    /** `#forme` — la chaîne ne se joue pas sur une `MainPhaseView` seule. */
    public function choose(MainPhaseView $view): ?string
    {
        throw new \LogicException(sprintf(
            '%s reads a ChainView: it is played by the arbiter through ChainViewFactory (E3/3.6) and decide(), '
            . 'never through choose().',
            $this->name(),
        ));
    }

    /** `#regle` */
    public function decide(ChainView $view): ChainDecision
    {
        if ($view->weights->profile !== $this->profile) {
            throw new \InvalidArgumentException(sprintf(
                '%s decides with the weights of its own profile, not "%s".',
                $this->name(),
                $view->weights->profile,
            ));
        }
        $discarded = self::discardedByLegality($view);
        $view = self::without($view, $discarded);
        if (null === $view->gates->decided() && $view->space->isCritical()) {
            return ChainDecision::fallback(ChainDecision::CRITICAL_SPACE, $view->gates, $view->space, $discarded);
        }
        $trace = $this->comparator->compare($view, $this->tiebreak);
        $actionId = null === $view->gates->decided()
            ? $view->candidate($trace->chosen)->option->representative()
            : $trace->chosen;

        return ChainDecision::decided(self::unlessPass($view, $actionId), $trace, $view->space, $discarded);
    }

    /**
     * Ce que `session_decisions.detail` porte de cette décision (E3/3.7 l'écrit sous `detail.chain`).
     *
     * @return array<string, mixed>
     */
    public function explain(ChainDecision $decision): array
    {
        return $decision->toArray();
    }

    /**
     * `#regle` (2) — l'option du premier pas d'une séquence que le moteur a refusée, s'il y en a une.
     *
     * @return list<string>
     */
    private static function discardedByLegality(ChainView $view): array
    {
        $legality = $view->gates->first(Gate::LegalityAndArithmetic)->result;
        if (!$legality instanceof LegalityResult || $legality->accepted) {
            return [];
        }
        foreach ([Gate::ForcedWin, Gate::LossToPrevent] as $gate) {
            $sweep = $view->gates->first($gate)->result;
            $sequence = $sweep instanceof SweepResult ? $sweep->sequence : [];
            $step = reset($sequence);
            if (false !== $step) {
                foreach ($view->space->all as $option) {
                    if (\in_array($step, $option->actionIds, true)) {
                        return [$option->group->id()];
                    }
                }
            }
        }

        return [];
    }

    /**
     * La même vue, sans les options écartées — `A(S)`, `D(S)`, leurs pertinences et leurs candidates.
     *
     * @param list<string> $discarded
     */
    private static function without(ChainView $view, array $discarded): ChainView
    {
        if ([] === $discarded) {
            return $view;
        }
        $kept = static fn (Option $option): bool => !\in_array($option->group->id(), $discarded, true);
        $pertinence = array_diff_key($view->space->pertinence, array_flip($discarded));
        $space = new DecisionSpace(
            array_values(array_filter($view->space->all, $kept)),
            array_values(array_filter($view->space->retained, $kept)),
            $view->space->theta,
            $pertinence,
            $view->space->excluded,
        );
        $options = array_values(array_filter(
            $view->options,
            static fn (OptionCandidate $candidate): bool => !\in_array($candidate->id(), $discarded, true),
        ));

        return new ChainView(
            $view->main,
            $options,
            $view->state,
            $space,
            $view->gates,
            $view->deck,
            $view->weights,
            $view->seed,
            $view->decisionNumber,
            $view->versions,
            $view->activePlay,
            $view->servedPlays,
        );
    }

    /** `#regle` (5) — le genre est lu de l'offre, jamais déduit de l'identifiant (`MainPhaseActionKind`). */
    private static function unlessPass(ChainView $view, string $actionId): ?string
    {
        foreach ($view->main->actions as $action) {
            if ($action->id === $actionId) {
                return MainPhaseActionKind::Pass === $action->kind ? null : $actionId;
            }
        }

        throw new \InvalidArgumentException(sprintf(
            'The chain chose %s, which the Main Phase offer does not carry.',
            $actionId,
        ));
    }
}
