<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect\Condition;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;

/**
 * **359.3.e.14 — « *if there's an enemy unit alone at THAT battlefield* »** (task-183, `Isolate`) : une
 * population comptée à la Location qu'un rang ANTÉRIEUR a nommée.
 *
 * ```
 * 359.3.e.14. Some instructions may reference Game Objects affected by … other instructions in a
 *             card. The referenced and referencing instructions are called "linked instructions."
 * 448.1.      A Location is a place on the Board that a Game Object can be.
 * ```
 *
 * <a id="le-lieu-du-rang-lie"></a>
 * ## Le sujet est l'objet du rang lié, et sa Location se LIT selon ce qu'il est
 *
 * La grammaire écrit « *Move an enemy unit from a battlefield …* » avec une liaison sur la Location
 * d'origine, et « *at that battlefield* » la relit. Le rang lié est celui du Move ; son objet a déjà
 * QUITTÉ cette Location quand la condition se pose, donc ce qui la dit est la case notée avant le
 * déplacement ({@see \App\Plugin\Riftbound\Game\CardInstance} `#la-case-davant`). Un rang qui a
 * désigné un BATTLEFIELD lui-même nomme sa propre case (`Boardgame::locationOfDesignated()`).
 *
 * La population est celle du compte de la 355.9, bornée à cette case par le même chemin que la
 * Location d'un fait ({@see CountMatches} `#le-lieu-du-fait`) — rien n'en est stocké. Sans case
 * lisible, la question n'a pas de réponse vraie : `false`.
 */
final readonly class AtTheBoundLocation implements BoardPredicate
{
    public function __construct(private EventLocatedPredicate $population)
    {
    }

    public function rule(): string
    {
        return '359.3.e.14';
    }

    public function label(): string
    {
        return 'at_bound_location:' . $this->population->label();
    }

    public function isSatisfiedBy(Boardgame $game, int $seatIndex, ?string $subject, EventFacts $facts = new EventFacts()): bool
    {
        if ($subject === null) {
            return false;
        }

        // 199.1 — un Battlefield désigné EST sa case ; tout autre objet a quitté la sienne, notée.
        $location = $game->findCard($subject)?->boardLocationBeforeLeaving()
            ?? $game->locationOfDesignated($subject);

        return $location !== null
            && $this->population->atEventLocation($location)->isSatisfiedBy($game, $seatIndex, $subject, $facts);
    }
}
