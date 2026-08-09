<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Exception;

use App\Core\Session\Exception\SessionSetupRefusedException;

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
 *
 * **Il étend le refus générique du Core** (`SessionSetupRefusedException`) plutôt que
 * `RuntimeException` : sans cela, un contrôleur générique devrait connaître le nom de
 * l'exception de chaque jeu pour traduire un refus en code de statut. Ce qu'il ajoute est le
 * nom du deck fautif, qui n'a de sens que pour un jeu où une partie se monte à partir de
 * listes nommées.
 */
final class GameSetupFailedException extends SessionSetupRefusedException
{
    public function __construct(
        string $message,
        string $rule,
        public readonly ?string $deckName = null,
    ) {
        parent::__construct($message, $rule);
    }
}
