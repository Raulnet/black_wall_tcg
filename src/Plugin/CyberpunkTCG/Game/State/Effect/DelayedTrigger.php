<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\State\Effect;

use App\Plugin\CyberpunkTCG\Game\State\StateReader;

/**
 * A trigger an effect created (a `delayed` node of the CardAst), waiting for its moment: « the next time a friendly
 * Unit attacks this turn, … », « defeat it at the end of this turn » (8.16.1). When it fires, its `effects` become
 * pending as [an effect](EffectInstance.php) whose `node` is `at` (10.4.1, 10.16.1).
 *
 * - `source`, `controller`, `line` — the card, the seat and the line of the effect that created it;
 * - `at` — the place of the `delayed` node in that line's ability ([`AbilityPath`](AbilityPath.php)): its event, its
 *   condition (`since: resolution`, ADR 0544) and its effects are read from that node;
 * - `timing` — [when it fires](DelayedTiming.php), `turn` — the turn it was created in: its deadline, « this turn » or
 *   « your turn », is read from both and from `controller`;
 * - `bound` — what the effect that created it bound and its node designates (« that Unit », the Unit chosen at
 *   resolution, `chosenAt: resolution`, ADR 0573), [one binding per place](Binding.php).
 *
 * « The next time » fires once and is gone (FAQ Q42); one that never fires is gone at its deadline.
 */
final readonly class DelayedTrigger
{
    private const array KEYS = ['source', 'controller', 'line', 'at', 'timing', 'turn', 'bound'];

    /** @param list<Binding> $bound */
    public function __construct(
        public EffectSource $source,
        public int $controller,
        public int $line,
        public string $at,
        public DelayedTiming $timing,
        public int $turn,
        public array $bound = [],
    ) {
        AbilityPath::seat($controller, 'controller of an effect');
        AbilityPath::line($line);
        AbilityPath::check($at, 'delayed node');
        if ($turn < 1) {
            throw new \InvalidArgumentException(sprintf('A trigger is created in a turn, from 1, not %d.', $turn));
        }
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'source' => $this->source->toArray(),
            'controller' => $this->controller,
            'line' => $this->line,
            'at' => $this->at,
            'timing' => $this->timing->value,
            'turn' => $this->turn,
            'bound' => Binding::listToArray($this->bound),
        ];
    }

    /** @param array<mixed> $data */
    public static function fromArray(array $data): self
    {
        StateReader::exactKeys($data, self::KEYS, 'delayed trigger');

        return new self(
            EffectSource::fromArray(StateReader::array($data, 'source')),
            StateReader::int($data, 'controller'),
            StateReader::int($data, 'line'),
            StateReader::string($data, 'at'),
            DelayedTiming::from(StateReader::string($data, 'timing')),
            StateReader::int($data, 'turn'),
            Binding::listFrom($data, 'bound'),
        );
    }
}
