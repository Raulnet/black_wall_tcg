<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect\Condition;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;

/**
 * **343.1 / 344.1 — « *While I'm in a showdown* », et son resserrement « *in combat* ».**
 *
 * ```
 * 343.1. A Showdown or Combat in progress puts the game in the Showdown State.
 * 344.1. A Showdown happens AT a Battlefield.
 * ```
 *
 * Un objet n'est « dans » un Showdown ni par un marqueur ni par une désignation : il y est parce
 * qu'il est **à la Location où le Showdown a lieu** (344.1). Le prédicat est donc une composition
 * de deux faits que le plateau porte déjà — un Showdown existe, et la source est à *son*
 * Battlefield —, et rien n'est stocké pour lui.
 *
 * <a id="deux-mots-un-prédicat"></a>
 * ## `$combatOnly` distingue deux conditions du corpus, et la règle les sépare
 *
 * La 466 fait d'un **Combat** un Showdown qui a franchi une étape de plus (`Showdown::isCombat()`,
 * 323.13) : « *in combat* » est donc strictement plus étroit que « *in a showdown* », et les deux
 * existent au corpus sur des cartes différentes. Un booléen plutôt que deux classes parce que la
 * lecture du plateau est **la même** à un `&&` près ; le `label()` reste distinct, sans quoi un
 * refus nommé ne dirait pas laquelle des deux conditions n'a pas été honorée.
 */
final readonly class SourceIsInShowdown implements BoardPredicate
{
    public function __construct(private bool $combatOnly = false)
    {
    }

    public function rule(): string
    {
        return $this->combatOnly ? '466.1' : '343.1';
    }

    public function label(): string
    {
        return $this->combatOnly ? 'is_in_combat' : 'is_in_showdown';
    }

    public function isSatisfiedBy(Boardgame $game, int $seatIndex, ?string $subject, EventFacts $facts = new EventFacts()): bool
    {
        if ($subject === null) {
            return false;
        }

        $showdown = $game->showdown();

        if ($showdown === null || ($this->combatOnly && !$showdown->isCombat())) {
            return false;
        }

        // 344.1 — « à » ce Battlefield-là, et pas à un autre : une unité qui se bat ailleurs n'est
        // pas dans ce Showdown, et le plateau n'en connaît qu'un à la fois (335).
        // 190 / 359.3.f.1 (task-201) — le carton d'un Battlefield EST sa Location (« *During showdowns here* »,
        // `Mystic Vortex`) : `locationOfDesignated()` le dit, et rend `locationOf()` pour tout autre objet.
        return $game->locationOfDesignated($subject) === 'battlefield:'.$showdown->battlefieldIndex;
    }
}
