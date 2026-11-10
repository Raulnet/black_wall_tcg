<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Chain;

/**
 * **Ce que la décision consigne** — cadrage E3 bloc E : la politique rend « *l'identifiant choisi avec sa trace (quelle
 * porte, `|D|`, quel étage a tranché)* ». Les quatre portes ({@see GateResults}), l'espace de décision
 * ({@see DecisionSpace::toArray()}), les six étages ({@see StageVerdict}) dans l'ordre de {@see ComparisonStage}, ce
 * qui a été choisi et, si le recours a tiré, sous quelle opération. C'est la forme que la 3.7 écrit dans
 * `detail.chain` ; ce type ne compare rien (2.16) et ne tire rien (2.17), il **porte** et refuse ce qui se contredit.
 *
 * <a id="muet-avant-le-precedent"></a>
 * ## Chacun muet avant le précédent — guideline §7.3
 *
 * Un étage est `silent` **si et seulement si** quelque chose a tranché avant lui : une porte
 * ({@see GateResults::decided()}) ou un étage précédent `decided`. La forme de {@see GateResults} `#qui-parle`
 * appliquée aux étages : un étage qui tranche après un étage qui a tranché se refuse (le suivant doit se taire), un
 * étage qui se tait alors que rien n'a tranché aussi — il doit parler, ou se dire muet par défaut avec sa raison
 * (⚖️ E3-2).
 *
 * <a id="remaining"></a>
 * ## Les options en lice ne font que se resserrer
 *
 * Le `remaining` du premier étage se lit contre `D(S)` (`retained` de l'espace), celui de chaque étage contre le
 * précédent : il en est un **sous-ensemble** — un étage ne rappelle jamais une option écartée. `silent` et
 * `mute_by_default` le laissent **inchangé** : un étage qui n'a rien lu n'a rien écarté.
 *
 * <a id="recours"></a>
 * ## Le recours tranche toujours — ⚖️ E3-7
 *
 * Quand aucune porte n'a tranché, un étage **doit** trancher, au plus tard le tirage : le recours est par définition
 * ce qui départage ce que les cinq étages ont laissé (tirage à graine, ou première option d'un ordre stable sans
 * graine). Une trace où rien n'a tranché se refuse, ce qui refuse aussi un `D(S)` vide sans porte : une situation
 * critique n'est pas une comparaison, le repli la prend (§7.3 « *Lecture du portefeuille* », 3.7) et ne laisse pas
 * de trace de comparaison. `drawOperation` (`decision_tiebreak:{n}`) n'existe que si le tirage a tranché, et vaut
 * `null` sous un tirage sans graine — la première option n'est pas une opération aléatoire.
 *
 * <a id="chosen"></a>
 * ## Ce qui a été choisi — une option, ou une action
 *
 * Si un étage a tranché, `chosen` est l'**`id()` d'option** ({@see OptionGroup::id()}), l'unique `remaining` de cet
 * étage. Si une porte a tranché, il n'y a pas d'option choisie mais une **séquence trouvée** : `chosen` est alors
 * l'**identifiant d'action** de son premier pas ({@see SweepResult::$sequence}), celui que le siège joue maintenant.
 * La forme se lit par {@see self::decidedBy()} : une {@see Gate} dit un identifiant d'action, un
 * {@see ComparisonStage} un identifiant d'option ; la 3.7 traduit une option en action par
 * {@see Option::representative()}.
 *
 * <a id="aucun-nombre"></a>
 * ## Aucun score de profil dans un étage 1 à 3 — RFT-IA-005
 *
 * Les étages ne portent aucun nombre ({@see StageVerdict} `#aucun-nombre`) : la trace dit qui a tranché et qui
 * restait, jamais un score. Les seuls nombres qu'elle recopie sont ceux de l'espace (`|D|`, les pertinences et `θ`),
 * en amont de la comparaison.
 */
final readonly class ComparisonTrace
{
    private const DRAW_OPERATION = 'decision_tiebreak:';

    /** @var array<string, mixed> le {@see DecisionSpace::toArray()} */
    public array $space;

    /** @var list<StageVerdict> */
    public array $stages;

    /**
     * @param list<StageVerdict> $stages les six étages, dans l'ordre de {@see ComparisonStage}
     * @param string             $chosen `#chosen` — un identifiant d'action si une porte a tranché, d'option sinon
     *
     * @throws \InvalidArgumentException `#muet-avant-le-precedent`, `#remaining`, `#recours`, `#chosen`
     */
    public function __construct(
        public GateResults $gates,
        DecisionSpace $space,
        array $stages,
        public string $chosen,
        public ?string $drawOperation,
    ) {
        self::assertOrder($stages);
        $retained = array_map(static fn (Option $option): string => $option->group->id(), $space->retained);
        $decider = self::walk($stages, $retained, null !== $gates->decided());
        if (null === $decider && null === $gates->decided()) {
            throw new \InvalidArgumentException('Nothing decided: when no gate decides, the draw always does.');
        }
        self::assertDrawOperation($stages, $drawOperation);
        $this->space = $space->toArray();
        $this->stages = $stages;
        $this->assertChosen($decider);
    }

    /** `#chosen` — la porte qui a tranché, sinon le premier étage `decided`, sinon le recours. */
    public function decidedBy(): ComparisonStage|Gate
    {
        $gate = $this->gates->decided();
        if (null !== $gate) {
            return $gate;
        }
        foreach ($this->stages as $verdict) {
            if (StageStatus::Decided === $verdict->status) {
                return $verdict->stage;
            }
        }

        return ComparisonStage::Draw;
    }

    /**
     * Clefs triées ; les étages et les portes restent dans leur ordre, qui est leur sens.
     *
     * @return array{
     *     chosen: string,
     *     decided_by: string,
     *     draw_operation: ?string,
     *     gates: list<array<string, mixed>>,
     *     space: array<string, mixed>,
     *     stages: list<array{reason: ?string, remaining: list<string>, stage: string, status: string}>,
     * }
     */
    public function toArray(): array
    {
        return [
            'chosen' => $this->chosen,
            'decided_by' => $this->decidedBy()->value,
            'draw_operation' => $this->drawOperation,
            'gates' => $this->gates->toArray(),
            'space' => $this->space,
            'stages' => array_map(static fn (StageVerdict $verdict): array => $verdict->toArray(), $this->stages),
        ];
    }

    /** @param list<StageVerdict> $stages */
    private static function assertOrder(array $stages): void
    {
        $given = array_map(static fn (StageVerdict $verdict): string => $verdict->stage->value, $stages);
        $order = array_map(static fn (ComparisonStage $stage): string => $stage->value, ComparisonStage::cases());
        if ($given !== $order) {
            throw new \InvalidArgumentException(sprintf(
                'The stages answer once each, in order (%s), not %s.',
                implode(', ', $order),
                [] === $given ? 'nothing' : implode(', ', $given),
            ));
        }
    }

    /**
     * `#muet-avant-le-precedent`, `#remaining` — rend l'étage qui a tranché, `null` si aucun.
     *
     * @param list<StageVerdict> $stages
     * @param list<string>       $previous `D(S)`, les options en lice avant le premier étage
     */
    private static function walk(array $stages, array $previous, bool $decided): ?StageVerdict
    {
        $decider = null;
        foreach ($stages as $verdict) {
            self::assertSilence($verdict, $decided || null !== $decider);
            self::assertNarrowing($verdict, $previous);
            if (StageStatus::Decided === $verdict->status) {
                $decider = $verdict;
            }
            $previous = $verdict->remaining;
        }

        return $decider;
    }

    private static function assertSilence(StageVerdict $verdict, bool $decidedBefore): void
    {
        $silent = StageStatus::Silent === $verdict->status;
        if ($decidedBefore && !$silent) {
            throw new \InvalidArgumentException(sprintf(
                'The stage %s is %s although a gate or a stage before it decided: it must be silent.',
                $verdict->stage->value,
                $verdict->status->value,
            ));
        }
        if (!$decidedBefore && $silent) {
            throw new \InvalidArgumentException(sprintf(
                'The stage %s is silent although nothing decided before it: it speaks, or says why it is mute.',
                $verdict->stage->value,
            ));
        }
    }

    /** @param list<string> $previous */
    private static function assertNarrowing(StageVerdict $verdict, array $previous): void
    {
        $added = array_diff($verdict->remaining, $previous);
        if ([] !== $added) {
            throw new \InvalidArgumentException(sprintf(
                'The options in play never grow: the stage %s brings back %s.',
                $verdict->stage->value,
                implode(', ', $added),
            ));
        }
        $unchanged = \in_array($verdict->status, [StageStatus::Silent, StageStatus::MuteByDefault], true);
        if ($unchanged && [] !== array_diff($previous, $verdict->remaining)) {
            throw new \InvalidArgumentException(sprintf(
                'The stage %s is %s: it read nothing and drops nothing.',
                $verdict->stage->value,
                $verdict->status->value,
            ));
        }
    }

    /** @param list<StageVerdict> $stages */
    private static function assertDrawOperation(array $stages, ?string $drawOperation): void
    {
        if (null === $drawOperation) {
            return;
        }
        $draw = null;
        foreach ($stages as $verdict) {
            $draw = ComparisonStage::Draw === $verdict->stage ? $verdict : $draw;
        }
        if (StageStatus::Decided !== $draw?->status) {
            throw new \InvalidArgumentException(sprintf(
                'A draw operation (%s) exists only when the draw decided, not when it is %s.',
                $drawOperation,
                $draw?->status->value,
            ));
        }
        $rank = substr($drawOperation, \strlen(self::DRAW_OPERATION));
        if (!str_starts_with($drawOperation, self::DRAW_OPERATION) || !ctype_digit($rank)) {
            throw new \InvalidArgumentException(sprintf(
                'The draw operation is decision_tiebreak:{n}, not %s.',
                $drawOperation,
            ));
        }
    }

    private function assertChosen(?StageVerdict $decider): void
    {
        $gate = $this->gates->decided();
        $expected = null !== $gate ? $this->firstStepOf($gate) : $decider?->remaining;
        if (null === $expected || !\in_array($this->chosen, $expected, true)) {
            throw new \InvalidArgumentException(sprintf(
                'The chosen %s is not what %s decided (%s).',
                $this->chosen,
                $this->decidedBy()->value,
                implode(', ', $expected ?? []),
            ));
        }
    }

    /** @return list<string> le premier pas de la séquence trouvée par la porte */
    private function firstStepOf(Gate $gate): array
    {
        $result = $this->gates->first($gate)->result;
        if (!$result instanceof SweepResult || [] === $result->sequence) {
            return [];
        }

        return [$result->sequence[array_key_first($result->sequence)]];
    }
}
