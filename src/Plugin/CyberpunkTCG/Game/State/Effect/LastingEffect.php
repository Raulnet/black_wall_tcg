<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\State\Effect;

use App\Plugin\CyberpunkTCG\Game\State\StateReader;

/**
 * An effect with a duration still applying (10.23): what a resolved instruction gave for a while — « give it +3 power
 * this turn », « until your next turn, rival Units can't steal … », « it may attack ready Units » the next time it
 * attacks this turn (ADR 0543).
 *
 * - `source`, `controller`, `line` — the card, the seat that controls the effect (« your », « friendly ») and the line
 *   of its CardAst, as for [an effect](EffectInstance.php);
 * - `at` — the place of the instruction that gave it ([`AbilityPath`](AbilityPath.php)): WHAT is given — a Power
 *   bonus, a permission (`modality: can`), a prohibition (`can't`), a keyword — is read from that node, never copied;
 *   since 1.10, a keyword of a line, `keywords.N` ({Go Solo}'s « It can attack this turn », E8/2.22);
 * - `cards` — the cards it was given to, chosen at resolution, by identity; empty when the node names a class (« rival
 *   Units ») read from the state at each reading;
 * - `amount` — the Power **frozen at resolution** (`+3 for each of its equipped Gears`, `countedAt: resolution`,
 *   ADR 0574), signed (`lose_power`), `null` when the instruction gives no amount;
 * - `duration` — [how long](EffectDuration.php), `while` — [when within it](EffectWhile.php), `null` for always;
 * - `turn` — the turn it began in: with `duration` and `controller`, it says when it ends (10.23.1), never stored.
 *
 * A persistent effect without duration (10.22) is NOT here: it applies while its source is in its area, and is read
 * from the CardAst at each reading (E8/2.20).
 */
final readonly class LastingEffect
{
    private const array KEYS = ['source', 'controller', 'line', 'at', 'cards', 'amount', 'duration', 'while', 'turn'];

    /** @param list<string> $cards */
    public function __construct(
        public EffectSource $source,
        public int $controller,
        public int $line,
        public string $at,
        public array $cards,
        public ?int $amount,
        public EffectDuration $duration,
        public ?EffectWhile $while,
        public int $turn,
    ) {
        AbilityPath::seat($controller, 'controller of an effect');
        AbilityPath::line($line);
        AbilityPath::check($at, 'instruction of a lasting effect');
        if ($turn < 1) {
            throw new \InvalidArgumentException(sprintf('An effect begins in a turn, from 1, not %d.', $turn));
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
            'cards' => $this->cards,
            'amount' => $this->amount,
            'duration' => $this->duration->value,
            'while' => $this->while?->value,
            'turn' => $this->turn,
        ];
    }

    /** @param array<mixed> $data */
    public static function fromArray(array $data): self
    {
        StateReader::exactKeys($data, self::KEYS, 'lasting effect');
        $while = StateReader::nullableString($data, 'while');

        return new self(
            EffectSource::fromArray(StateReader::array($data, 'source')),
            StateReader::int($data, 'controller'),
            StateReader::int($data, 'line'),
            StateReader::string($data, 'at'),
            AbilityPath::identities($data, 'cards'),
            StateReader::nullableInt($data, 'amount'),
            EffectDuration::from(StateReader::string($data, 'duration')),
            null === $while ? null : EffectWhile::from($while),
            StateReader::int($data, 'turn'),
        );
    }
}
