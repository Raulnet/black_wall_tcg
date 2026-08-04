<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Exception;

use RuntimeException;

/**
 * A deck that cannot be put into play, refused on the setup rule it fails.
 *
 * The rule number is a required constructor argument, as in
 * `DeckMutationRefusedException` and for the same reason: setup is the moment a deck stops
 * being a list and becomes a game, and "this deck cannot start a game" is useless to whoever
 * has to fix it unless it also says which rule was not met.
 *
 * Setup refuses rather than improvises. A deck missing its Champion Legend could be started
 * with an empty Legend Zone, and a deck with two Battlefields could be started with two —
 * both would produce a game state that is valid JSON and wrong at rule level, which
 * PROJECT_GUIDELINES principle 3 rules out: an unmet requirement is not a default to invent.
 */
final class GameSetupFailedException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly string $rule,
        public readonly ?string $deckName = null,
    ) {
        parent::__construct($message);
    }
}
