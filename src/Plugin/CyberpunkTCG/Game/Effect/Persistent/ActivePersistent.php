<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Persistent;

use App\Plugin\CyberpunkTCG\Game\Ability\AbilityLine;
use App\Plugin\CyberpunkTCG\Game\Ability\Effect;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;

/**
 * One persistent instruction that applies now — cyberpunk E8/2.20, what {@see Persistents::active()} reads: its
 * `$controller` (the seat whose area holds its source, 3.18.2), its `$source` card, the `$holder` a Gear's inherited
 * line reads as printed on (4.11.3, `null` for a line of the card itself), its line and the instruction at `$at`.
 * Never stored: a new reading rebuilds it from the state (10.22).
 */
final readonly class ActivePersistent
{
    public function __construct(
        public int $controller,
        public CardInstance $source,
        public ?string $holder,
        public AbilityLine $line,
        public Effect $effect,
        public string $at,
    ) {
    }

    /** « this »: the card the line reads as printed on — a Gear's holder, else the source. */
    public function self(): string
    {
        return $this->holder ?? $this->source->id;
    }
}
