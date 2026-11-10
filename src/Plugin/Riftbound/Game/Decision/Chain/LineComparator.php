<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Chain;

/**
 * **La comparaison de `D(S)` : cinq étages, chacun muet avant le précédent, puis un recours** — guideline §7.3,
 * `08-6-2` §8, cadrage E3 bloc E. Pur : une {@see ChainView} et un {@see Tiebreak} entrent, une
 * {@see ComparisonTrace} complète sort — un verdict par étage, dans l'ordre de {@see ComparisonStage}, avec son statut.
 *
 * <a id="etages"></a>
 * ## Les étages, sur `D(S)` (`ChainView::$space->retained`)
 *
 * 1. **Dominance** — {@see Dominance::narrow()} (2.15) : les options strictement dominées sortent ; pure, raison
 *    `pure_dominance:importance_classes_not_derived`, sur les 34 Playbooks.
 * 2. **Alignement** — {@see AlignmentStage} : les options qui servent le plus de Plays servis ; muet
 *    `no_play_served` quand aucun Play n'est servi.
 * 3. **Priorité des dimensions de coût** — {@see CostPriorityStage} : la moins coûteuse sur la dimension de plus haute
 *    priorité, la suivante en cas d'égalité ; muet `cost_priority_not_derived` sur un aveu.
 * 4. **Profil** — {@see ProfileStage} : `LinearFeatureScorer` sur `features` avec `ChainView::$weights` ; `decided`
 *    si un meilleur score est unique.
 * 5. **Mémoire du deck** — toujours muet, `deck_memory_empty_v1` (« *vide en v1* »).
 * 6. **Recours** — {@see Tiebreak::pick()} sur les options encore en lice, dans l'ordre de l'offre, et
 *    `ChainView::$decisionNumber`. L'opération `decision_tiebreak:{n}` est consignée si la vue porte une graine,
 *    `null` sinon (⚖️ E3-7 : la première option sans graine n'est pas une opération aléatoire) ; la raison du
 *    verdict est {@see Tiebreak::mode()} — `first_without_seed` quand l'ordre a remplacé le tirage (E3/2.17).
 *
 * <a id="muet-avant-le-precedent"></a>
 * ## Chacun muet avant le précédent, par construction
 *
 * Chaque étage ne reçoit **que** les candidates que le précédent a laissées, et n'est **appelé** que si rien n'a
 * tranché avant lui : sinon son verdict est `silent`, les options inchangées. Quand une porte a tranché
 * (`GateResults::decided()`), les six étages sont `silent` et le choix est le premier pas de la séquence trouvée
 * (`ComparisonTrace.php#chosen`). Un `D(S)` vide sans porte est une situation critique : ce n'est pas une
 * comparaison, le comparateur le refuse et le repli de la politique le prend (3.7).
 *
 * <a id="non-notee"></a>
 * ## Une option non notée
 *
 * Une option de `D(S)` sans pertinence mesurée (`DecisionSpace::unrated()`, 2.14) entre comme les autres. Aucun étage
 * ne lit la pertinence : la dominance lit les termes d'arrivée et le vecteur de coût, l'alignement la clef de groupe,
 * la priorité des coûts le vecteur de coût, le profil le vecteur `features`, et le recours la clef. Elle n'est ni
 * favorisée ni écartée parce qu'elle n'est pas notée.
 *
 * <a id="frontiere"></a>
 * ## Le deck filtre, le profil départage — RFT-IA-005
 *
 * La vue porte à la fois les valeurs du deck et les poids ; le comparateur est le seul à la lire, et ne passe à chaque
 * étage que ce que son côté autorise : aux étages 1 à 3 des candidates, les termes de l'état, `DeckValues` ou l'un de
 * ses termes, la liste des Plays servis — jamais `SeatWeights` ; à l'étage 4 des candidates et `SeatWeights` —
 * jamais `DeckValues`. Les verdicts ne portent aucun nombre : seuls des identifiants passent d'un étage au suivant.
 * `LineComparatorBoundaryTest` le lit dans les imports et les signatures des classes d'étage.
 */
final readonly class LineComparator
{
    public const DECK_MEMORY_EMPTY = 'deck_memory_empty_v1';

    private const DRAW_OPERATION = 'decision_tiebreak:';

    private Dominance $dominance;

    private AlignmentStage $alignment;

    private CostPriorityStage $costPriority;

    private ProfileStage $profile;

    public function __construct()
    {
        $this->dominance = new Dominance();
        $this->alignment = new AlignmentStage();
        $this->costPriority = new CostPriorityStage();
        $this->profile = new ProfileStage();
    }

    /**
     * @throws \InvalidArgumentException un `D(S)` vide sans porte (`#muet-avant-le-precedent`), un recours qui rend une
     *                                   clef hors des options en lice (`Tiebreak.php#contrat`)
     */
    public function compare(ChainView $view, Tiebreak $tiebreak): ComparisonTrace
    {
        $retained = array_map(static fn (Option $option): string => $option->group->id(), $view->space->retained);
        $gate = $view->gates->decided();
        if (null === $gate && [] === $retained) {
            throw new \InvalidArgumentException(
                'D(S) is empty and no gate decided: a critical situation is not a comparison, the fallback takes it.',
            );
        }
        $verdicts = [];
        $remaining = $retained;
        $decided = null !== $gate;
        foreach (ComparisonStage::cases() as $stage) {
            $verdict = $decided
                ? new StageVerdict($stage, StageStatus::Silent, null, $remaining)
                : $this->verdictOf($stage, $view, self::candidates($view, $remaining), $tiebreak);
            $verdicts[] = $verdict;
            $remaining = $verdict->remaining;
            $decided = $decided || StageStatus::Decided === $verdict->status;
        }

        return new ComparisonTrace(
            $view->gates,
            $view->space,
            $verdicts,
            null === $gate ? self::first($remaining) : self::firstStep($view, $gate),
            self::drawOperation($view, $verdicts),
        );
    }

    /** @param list<OptionCandidate> $candidates */
    private function verdictOf(
        ComparisonStage $stage,
        ChainView $view,
        array $candidates,
        Tiebreak $tiebreak,
    ): StageVerdict {
        return match ($stage) {
            ComparisonStage::Dominance => $this->dominance->narrow($candidates, $view->state, $view->deck),
            ComparisonStage::Alignment => $this->alignment->narrow($candidates, $view->servedPlays),
            ComparisonStage::CostPriority => $this->costPriority->narrow($candidates, $view->deck->costPriority),
            ComparisonStage::Profile => $this->profile->narrow($candidates, $view->weights),
            ComparisonStage::DeckMemory => new StageVerdict(
                $stage,
                StageStatus::MuteByDefault,
                self::DECK_MEMORY_EMPTY,
                Narrowing::ids($candidates),
            ),
            ComparisonStage::Draw => self::draw(Narrowing::ids($candidates), $view->decisionNumber, $tiebreak),
        };
    }

    /** @param list<string> $remaining */
    private static function draw(array $remaining, int $decisionNumber, Tiebreak $tiebreak): StageVerdict
    {
        $picked = $tiebreak->pick($remaining, $decisionNumber);
        if (!\in_array($picked, $remaining, true)) {
            throw new \InvalidArgumentException(sprintf(
                'The tiebreak picks one of the options in play (%s), not %s.',
                implode(', ', $remaining),
                $picked,
            ));
        }

        return new StageVerdict(
            ComparisonStage::Draw,
            StageStatus::Decided,
            $tiebreak->mode($decisionNumber),
            [$picked],
        );
    }

    /**
     * @param list<string> $ids
     *
     * @return list<OptionCandidate> dans l'ordre de `$ids`, celui de l'offre
     */
    private static function candidates(ChainView $view, array $ids): array
    {
        return array_map(static fn (string $id): OptionCandidate => $view->candidate($id), $ids);
    }

    /**
     * L'option qui reste après l'étage qui a tranché.
     *
     * @param list<string> $remaining
     */
    private static function first(array $remaining): string
    {
        $first = reset($remaining);
        if (false === $first) {
            throw new \LogicException('A stage decided: one option remains.');
        }

        return $first;
    }

    /** `ComparisonTrace.php#chosen` — le premier pas de la séquence trouvée par la porte. */
    private static function firstStep(ChainView $view, Gate $gate): string
    {
        $result = $view->gates->first($gate)->result;
        $sequence = $result instanceof SweepResult ? $result->sequence : [];
        $step = reset($sequence);
        if (false === $step) {
            throw new \InvalidArgumentException(sprintf('The gate %s decided without a sequence.', $gate->value));
        }

        return $step;
    }

    /** @param list<StageVerdict> $verdicts */
    private static function drawOperation(ChainView $view, array $verdicts): ?string
    {
        $draw = end($verdicts);
        if (false === $draw || StageStatus::Decided !== $draw->status || null === $view->seed) {
            return null;
        }

        return self::DRAW_OPERATION . $view->decisionNumber;
    }
}
