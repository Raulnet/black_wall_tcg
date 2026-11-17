<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game;

/**
 * Marks a class of the One Piece engine as DRAFT code (ADR 0250, E5-1 and E5-2).
 *
 * The Draft is an in-memory engine with no stable contract: no table, no route, no screen, nothing in `make db`, no
 * promised state version, none of the Core's seat contracts. What carries this attribute may be rewritten or thrown
 * away, and leaving the Draft is an ADR.
 *
 * <a id="ou-vit-l-attribut"></a>
 * **Why the attribute lives HERE, inside `Game/`, and carries itself.** It is draft code like the rest: the day the
 * engine leaves the Draft, the attribute goes with it, and nothing outside `Game/` has a reason to know it ever
 * existed. Placing it in the plugin root would make it the one Draft artefact the guard has to exempt; here, the two
 * halves of the guard hold without exception — every class of `Game/` carries it (this one too), and no class outside
 * `Game/` imports a class that carries it (`DraftGuardTest`).
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
#[Draft]
final readonly class Draft
{
    public const string ADR = 'docs/adr/0250-e5-one-piece-s-ouvre-en-draft-un-moteur-en-memoire-sur-les-quatre-'
        . 'decks-en-place.md';

    public function __construct(
        public string $reason = 'One Piece engine in Draft: in memory, no stable contract, may be rewritten or '
            . 'discarded (ADR 0250)',
    ) {
    }
}
