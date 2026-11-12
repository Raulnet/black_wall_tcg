<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Chain;

/**
 * **Ce que la politique de la chaîne rend** — E3/2.18 : l'identifiant choisi et sa trace (cadrage E3, bloc E : « *rend
 * l'identifiant choisi avec sa trace (quelle porte, `|D|`, quel étage a tranché)* »). Elle porte, elle ne décide pas :
 * la décision est `ChainMainPhasePolicy::decide()`.
 *
 * <a id="deux-formes"></a>
 * ## Deux formes, et une seule est une décision de la chaîne
 *
 * - **décidée** : une {@see ComparisonTrace} complète ; `actionId` est l'identifiant d'action à jouer, ou `null` pour
 *   **finir la phase** (305) quand l'option retenue est le Pass — la distinction de `MainPhasePolicy::choose()`
 *   `#null`, recopiée ;
 * - **repli** (`#repli`) : `D(S)` vide sans porte qui tranche — une situation critique (guideline §7.2, « *le repli
 *   prend la main* »). La chaîne ne choisit rien : `trace` et `actionId` sont `null`, `fallback` nomme la raison, et
 *   l'appelant (E3/3.7) passe la main à la politique de repli nommée. Ici `actionId` `null` ne veut **pas** dire
 *   « finir la phase » : {@see self::isFallback()} se lit d'abord.
 *
 * <a id="ecartees"></a>
 * ## Les options écartées par la porte 3
 *
 * `discarded` liste les {@see OptionGroup::id()} qu'une porte 3 `refused` a retirées de l'espace avant la comparaison
 * (la séquence trouvée rejouée et refusée par le moteur écarte l'option de son premier pas). `excluded` dit, à côté, ce
 * que `A(S)` n'a jamais porté : les gestes de rune de l'offre, comptés (`DecisionSpace#ecartees`, ADR 0175) — une
 * offre de gestes de rune et de la passe se lit `space.all = [pass]` et `excluded.rune_gestures` non nul.
 *
 * <a id="porte-4"></a>
 * ## La porte 4 ne bloque jamais
 *
 * La classe de l'audit de réponse ({@see ResponseAuditResult} `#ne-bloque-pas`) est recopiée en tête de
 * {@see self::toArray()}, `response_audit`, `null` quand la porte s'est tue : elle qualifie la décision, elle ne la
 * change pas.
 */
final readonly class ChainDecision
{
    /** `#repli` — la seule raison de repli de la chaîne en E3/2.18. */
    public const CRITICAL_SPACE = 'critical_space_without_gate';

    /** `#repli` — ce que `decidedBy()` rend quand la chaîne n'a rien choisi. */
    public const FALLBACK = 'fallback';

    /** @var array<string, mixed> le {@see DecisionSpace::toArray()} lu par la décision */
    public array $space;

    /** @var array<string, int> `#ecartees` — {@see DecisionSpace::$excluded} */
    public array $excluded;

    /**
     * @param list<string> $discarded `#ecartees`
     */
    private function __construct(
        public ?string $actionId,
        public ?ComparisonTrace $trace,
        public ?string $fallback,
        public GateResults $gates,
        DecisionSpace $space,
        public array $discarded,
    ) {
        $this->space = $space->toArray();
        $this->excluded = $space->excluded;
    }

    /**
     * @param string|null  $actionId  `null` pour finir la phase (305)
     * @param list<string> $discarded `#ecartees`
     */
    public static function decided(
        ?string $actionId,
        ComparisonTrace $trace,
        DecisionSpace $space,
        array $discarded,
    ): self {
        return new self($actionId, $trace, null, $trace->gates, $space, $discarded);
    }

    /**
     * `#repli`
     *
     * @param list<string> $discarded `#ecartees`
     */
    public static function fallback(string $reason, GateResults $gates, DecisionSpace $space, array $discarded): self
    {
        if ('' === trim($reason)) {
            throw new \InvalidArgumentException('A fallback names its reason.');
        }

        return new self(null, null, $reason, $gates, $space, $discarded);
    }

    public function isFallback(): bool
    {
        return null !== $this->fallback;
    }

    /** La porte ou l'étage qui a tranché (`ComparisonTrace::decidedBy()`), `fallback` sous un repli. */
    public function decidedBy(): string
    {
        return null === $this->trace ? self::FALLBACK : $this->trace->decidedBy()->value;
    }

    /** `#porte-4` — la classe de l'audit, `null` quand la porte s'est tue. */
    public function responseAudit(): ?ResponseClass
    {
        $result = $this->gates->first(Gate::ResponseAudit)->result;

        return $result instanceof ResponseAuditResult ? $result->class : null;
    }

    /**
     * Ce que `detail` porte (E3/3.7) : la trace de {@see ComparisonTrace::toArray()}, plus l'action, le repli, les
     * options écartées et la classe de l'audit — les mêmes clefs sous les deux formes, triées.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $trace = $this->trace?->toArray() ?? [
            'chosen' => null,
            'decided_by' => self::FALLBACK,
            'draw_operation' => null,
            'gates' => $this->gates->toArray(),
            'space' => $this->space,
            'stages' => [],
        ];
        $trace['action_id'] = $this->actionId;
        $trace['discarded'] = $this->discarded;
        $trace['excluded'] = $this->excluded;
        $trace['fallback'] = $this->fallback;
        $trace['response_audit'] = $this->responseAudit()?->value;
        ksort($trace, \SORT_STRING);

        return $trace;
    }
}
