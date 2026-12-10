<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\State\Effect;

use App\Plugin\CyberpunkTCG\Game\State\StateReader;

/**
 * The effect under resolution (10.2), at most one (10.2.3), and where it stands: what lets it resume after a request.
 *
 * - `effect` — [the effect](EffectInstance.php) taken from the queue (10.12) or activated (10.20.6);
 * - `next` — the place of the instruction to resolve next ([`AbilityPath`](AbilityPath.php), `effects.1`,
 *   `options.0.effects.0`): the instructions resolve in the order they appear (10.2), and when one stops to ask a
 *   seat, `next` is that one, its request open in `GameState::$request`;
 * - `done` — [what each instruction already chose or did](Binding.php), in order: the cards searched a later one
 *   chooses among, the target « it » designates, the option chosen, whether « if you do » holds (10.3.3: conditions
 *   are checked when their part resolves, from the state and from these).
 *
 * The effect is resolved when no instruction is left: `Effects::$resolving` returns to `null`, and nothing of it stays
 * but what it changed — an effect with a duration ([`LastingEffect`](LastingEffect.php)) or a created trigger
 * ([`DelayedTrigger`](DelayedTrigger.php)).
 */
final readonly class Resolution
{
    private const array KEYS = ['effect', 'next', 'done'];

    /** @param list<Binding> $done */
    public function __construct(public EffectInstance $effect, public string $next, public array $done = [])
    {
        AbilityPath::check($next, 'next instruction');
    }

    /** @return array{effect: array<string, mixed>, next: string, done: list<array<string, mixed>>} */
    public function toArray(): array
    {
        return [
            'effect' => $this->effect->toArray(),
            'next' => $this->next,
            'done' => Binding::listToArray($this->done),
        ];
    }

    /** @param array<mixed> $data */
    public static function fromArray(array $data): self
    {
        StateReader::exactKeys($data, self::KEYS, 'resolution');

        return new self(
            EffectInstance::fromArray(StateReader::array($data, 'effect')),
            StateReader::string($data, 'next'),
            Binding::listFrom($data, 'done'),
        );
    }
}
