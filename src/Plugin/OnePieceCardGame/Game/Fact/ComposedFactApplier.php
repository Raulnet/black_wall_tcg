<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Fact;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\GameState;

/**
 * The composition of the rule appliers: each fact goes to the ONE applier that writes its kind.
 *
 * Two appliers claiming the same kind is refused at construction — a fact must have one meaning. A fact whose kind no
 * applier writes yet THROWS, naming the kind and its rule: an unwritten rule is a named gap, never a silent no-op.
 */
#[Draft]
final readonly class ComposedFactApplier implements FactApplier
{
    /** @var array<string, FactApplier> keyed by `FactKind` value */
    private array $byKind;

    public function __construct(FactApplier ...$appliers)
    {
        $byKind = [];
        foreach ($appliers as $applier) {
            foreach ($applier->kinds() as $kind) {
                if (isset($byKind[$kind->value])) {
                    throw new \InvalidArgumentException(sprintf('Two appliers write the kind %s.', $kind->value));
                }
                $byKind[$kind->value] = $applier;
            }
        }
        $this->byKind = $byKind;
    }

    public function kinds(): array
    {
        return array_values(array_filter(
            FactKind::cases(),
            fn (FactKind $kind): bool => isset($this->byKind[$kind->value]),
        ));
    }

    public function apply(GameState $state, Fact $fact): GameState
    {
        $applier = $this->byKind[$fact->kind->value] ?? throw new \LogicException(sprintf(
            'No rule applies a %s fact yet (%s).',
            $fact->kind->value,
            $fact->kind->rule(),
        ));

        return $applier->apply($state, $fact);
    }
}
