<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Replacement;

use App\Plugin\CyberpunkTCG\Game\Ability\LineGenre;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolved;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolving;
use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * <a id="avant-l-instruction"></a>
 * The actions of ONE instruction of an effect, their replacements decided first — cyberpunk E8/2.21, 10.25: what a
 * verb handler that defeats or steals asks before it acts ([`Replacements::pass()`](Replacements.php#le-passage)).
 *
 * - a replacement still to offer: `$opened`, the handler's answer — the replacement resolving, this effect suspended
 *   at this instruction, which is done again once it has finished (`Resolved::$replacing`);
 * - every one decided: `$happen`, the actions to do, `$state` with their marks cleared — those replaced
 *   (`$replaced`) do not happen at all.
 *
 * **Inside a replacement nothing is replaced** (`effects.suspended` holds one effect): « defeat its "DEADMAN
 * TRANSMITTER" instead » is done as written — 10.29 (a replacement for the new action) is not read, the corpus meeting
 * it only with a Deadman Transmitter equipped to Jackie Welles gone solo (`{Go Solo}`, E8/2.22).
 */
final readonly class Replaced
{
    /**
     * @param list<Action> $happen
     * @param list<Action> $replaced
     */
    private function __construct(
        public GameState $state,
        public array $happen,
        public array $replaced = [],
        public ?Resolved $opened = null,
    ) {
    }

    /** @param list<Action> $actions */
    public static function of(Resolving $context, array $actions): self
    {
        $replacing = LineGenre::Replacement === $context->line->genre || [] === $actions
            ? null
            : Replacements::of($context->cards);
        if (null === $replacing) {
            return new self($context->state, $actions);
        }
        $pass = $replacing->pass($context->state, $actions);
        if (null !== $pass->open && null !== $pass->for) {
            [$opened, $revealed] = $replacing->open($pass->state, $pass->open, $pass->for);

            return new self($opened, [], [], new Resolved($opened, null, $revealed, [], true));
        }

        return new self($replacing->cleared($pass->state, $actions), $pass->happen, $pass->replaced);
    }

    /** @return array<string, mixed> what the step shows of the actions replaced, nothing when none was */
    public function revealed(): array
    {
        return [] === $this->replaced ? [] : ['replaced' => array_map(
            static fn (Action $action): array => $action->toArray(),
            $this->replaced,
        )];
    }
}
