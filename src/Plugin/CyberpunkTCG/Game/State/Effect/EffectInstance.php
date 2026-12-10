<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\State\Effect;

use App\Plugin\CyberpunkTCG\Game\State\StateReader;

/**
 * ONE effect of a line of a card, become pending (10.11) or activated (10.20) — an entry of the queue, or the effect
 * under resolution ([`Resolution`](Resolution.php)).
 *
 * - `id` — its rank of arrival in the game, from 1 ([`Effects::$sequence`](Effects.php)): what a request designates
 *   it by (10.12, the order of one's pending effects — E8/1.8) and a view of a step names it by;
 * - `controller` — the seat that controls it and resolves it (10.1.6), fixed when it becomes pending;
 * - `source` — [the card it comes from](EffectSource.php), as last known (10.10.1);
 * - `line` — `AbilityLine::$index`, the line of the card's CardAst that carries it (E8/1.6): the text is re-read from
 *   the CardAst, never copied;
 * - `trigger` — the index of the trigger met among the line's `triggers` (10.17.1, two keywords before one effect),
 *   `null` for an activated effect, a Program's text and an effect a created trigger brings;
 * - `node` — the place of the `delayed` node whose `effects` it resolves, for an effect [a created
 *   trigger](DelayedTrigger.php) brings (`effects.1`), `null` for the line's own `effects`;
 * - `bound` — what the event that triggered it bound, [one binding per place](Binding.php)
 *   (`triggers.0.event.target`, the Gig stolen), and for a created trigger what the effect that created it bound.
 *
 * Not stored: the text, the instructions, the modality, the conditions (10.16.1.1: checked at resolution, from the
 * CardAst), and whether it is still valid (10.10: read from its source).
 */
final readonly class EffectInstance
{
    private const array KEYS = ['id', 'controller', 'source', 'line', 'trigger', 'node', 'bound'];

    /** @param list<Binding> $bound */
    public function __construct(
        public int $id,
        public int $controller,
        public EffectSource $source,
        public int $line,
        public ?int $trigger = null,
        public ?string $node = null,
        public array $bound = [],
    ) {
        if ($id < 1) {
            throw new \InvalidArgumentException(sprintf('An effect is ranked from 1, not %d.', $id));
        }
        AbilityPath::seat($controller, 'controller of an effect');
        AbilityPath::line($line);
        if (null !== $trigger && $trigger < 0) {
            throw new \InvalidArgumentException(sprintf('A trigger is indexed from 0, not %d.', $trigger));
        }
        if (null !== $node) {
            AbilityPath::check($node, 'delayed node');
        }
        if (null !== $trigger && null !== $node) {
            throw new \InvalidArgumentException('An effect is brought by a trigger of its line or by a created one.');
        }
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'controller' => $this->controller,
            'source' => $this->source->toArray(),
            'line' => $this->line,
            'trigger' => $this->trigger,
            'node' => $this->node,
            'bound' => Binding::listToArray($this->bound),
        ];
    }

    /** @param array<mixed> $data */
    public static function fromArray(array $data): self
    {
        StateReader::exactKeys($data, self::KEYS, 'effect');

        return new self(
            StateReader::int($data, 'id'),
            StateReader::int($data, 'controller'),
            EffectSource::fromArray(StateReader::array($data, 'source')),
            StateReader::int($data, 'line'),
            StateReader::nullableInt($data, 'trigger'),
            StateReader::nullableString($data, 'node'),
            Binding::listFrom($data, 'bound'),
        );
    }
}
