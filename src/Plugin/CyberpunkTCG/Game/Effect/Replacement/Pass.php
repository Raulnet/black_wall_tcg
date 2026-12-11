<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Replacement;

use App\Plugin\CyberpunkTCG\Game\State\Effect\ReplacedMark;
use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * What [`Replacements::pass()`](Replacements.php#le-passage) leaves — cyberpunk E8/2.21: the state with the
 * replacements met marked, and either the one to open now (`$open`, for `$for`) or, every one decided, the actions that
 * happen and those that were replaced (10.25).
 */
final readonly class Pass
{
    /**
     * @param list<Action> $happen
     * @param list<Action> $replaced
     */
    public function __construct(
        public GameState $state,
        public array $happen,
        public array $replaced,
        public ?ReplacedMark $open = null,
        public ?Action $for = null,
    ) {
    }

    /** Whether `$action` was replaced. */
    public function replaces(Action $action): bool
    {
        return \in_array($action, $this->replaced, false);
    }
}
