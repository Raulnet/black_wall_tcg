<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Event;

use App\Plugin\CyberpunkTCG\Game\State\DieIdentity;

/**
 * <a id="un-evenement"></a>
 * An event of the game that a trigger written in words may wait for — cyberpunk E8/2.18, 10.16, 10.17: « When a
 * friendly Unit steals a d6 », « When this Unit or Legend is spent », « The first time this Unit wins a fight each
 * turn ». It is built once, where the engine does the thing, and heard by every line that waits for it
 * ([`Turn\Triggering::heard()`](../../Turn/Triggering.php#les-evenements)).
 *
 * - `verb` — one of {@see VERBS}, the CardAst's verb of the event;
 * - `seat` — the seat that does it: the actor's controller, or the player (« you play », « a Rival adjusts »);
 * - `actor` — the piece that does it (« this Unit steals », « a friendly ARASAKA Unit attacks »), `null` for a player;
 * - `target` — the piece it is done to (« is spent », « is defeated », the card played, the opposing Unit of a fight);
 * - `dice` — the Gigs it moved or changed, each with its value after and the seat that controlled it before
 *   (11.5.1.6.2: two Gigs stolen together are two stolen Gigs);
 * - `keyword` — the keyword a piece uses (`use`, E8/2.22: « When this Unit uses {Blocker} », 11.28), `null` else.
 */
final readonly class Occurrence
{
    /**
     * What the engine emits today, each at one place (E8/2.18) — `fight` each fighter of a fight (11.4.2.2.1),
     * `roll_in` the Gig rolled in (8.6.5) and `roll` every roll of a Gig, rolled in or rerolled (6.2), since E8/2.23.3.
     */
    public const array VERBS = [
        'adjust', 'attack', 'defeat', 'fight', 'lose_fight', 'play', 'roll', 'roll_in', 'spend', 'steal', 'swap', 'use',
        'win_fight',
    ];

    /**
     * @param list<array{die: DieIdentity, value: int, seat: int}> $dice
     */
    public function __construct(
        public string $verb,
        public int $seat,
        public ?Seen $actor = null,
        public ?Seen $target = null,
        public array $dice = [],
        public ?string $keyword = null,
    ) {
        if (!\in_array($verb, self::VERBS, true)) {
            throw new \InvalidArgumentException(sprintf('« %s » is no event the engine emits.', $verb));
        }
    }
}
