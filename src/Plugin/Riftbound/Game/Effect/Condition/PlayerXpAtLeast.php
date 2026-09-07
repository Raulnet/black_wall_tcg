<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect\Condition;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;

/**
 * **824.1.c — « *tant que vous avez N XP* »**, le premier prédicat de ce moteur qui lise une
 * ressource du JOUEUR plutôt qu'un objet du plateau.
 *
 * ```
 * 729.       XP is a resource that is accrued, spent, or otherwise modified by Players.
 * 731.       XP is not a Game Object.
 * 824.1.b.1. It is functionally short for "While you have [N] or more XP, this card gains '[Text]'."
 * 824.1.c.   As long as the controlling player has [N] XP, then the Dependent Ability will be
 *            Active on the card with Level.
 * 824.1.c.1. If the controller of the card with Level changes, then the Dependent Ability will be
 *            rendered Active or Inactive based on the new controller's XP.
 * ```
 *
 * <a id="le-joueur-et-pas-lobjet"></a>
 * ## `of: self` désigne le JOUEUR, et c'est le piège de nommage de cette famille
 *
 * L'artefact écrit la condition `stat_ref xp of {determiner: self}`, et ce `self`-là n'est **pas**
 * la portée `self` d'un `target` — celle que `PassiveAbility` `#pas-la-portee-self` refuse et qui
 * désigne l'objet source. La 824.1.b.1 écrit « *While **you** have* » : le sujet est le
 * **contrôleur**, pas la carte. Les deux mots sont le même, les deux questions ne le sont pas, et
 * les confondre ferait chercher un XP sur une unité, qui n'en porte jamais (731).
 *
 * <a id="le-seatindex-est-le-controleur"></a>
 * ## Il ne prend AUCUN argument de plus, et c'est la 740.1.a qui le permet
 *
 * `BoardPredicate::isSatisfiedBy()` reçoit déjà le **contrôleur** de la source — « *le `seatIndex`
 * … c'est lui que "friendly" désigne (740.1.a)* ». C'est exactement le « *you* » de la 824.1.b.1,
 * donc ce prédicat s'insère sans changer une signature, et la **824.1.c.1 est vraie sans une
 * ligne** : la relecture à chaque calcul (`LayersResolver` `#sept-sources`) lit le contrôleur
 * COURANT de la carte, donc un changement de contrôleur réévalue le niveau sans que rien n'ait à
 * s'en apercevoir.
 *
 * <a id="pas-de-sujet"></a>
 * ## Il n'a pas de sujet, comme `ChampionZoneIsEmpty`
 *
 * `BoardPredicate` `#le-sujet` prévoit qu'une condition parle de l'objet qu'une instruction
 * antérieure a visé (359.3.e.14) ; celle-ci parle d'une **ressource du contrôleur**, donc
 * l'argument est ignoré.
 */
final readonly class PlayerXpAtLeast implements BoardPredicate
{
    public function __construct(private int $threshold)
    {
    }

    public function rule(): string
    {
        return '824.1.c';
    }

    public function label(): string
    {
        return 'xp>='.$this->threshold;
    }

    public function isSatisfiedBy(Boardgame $game, int $seatIndex, ?string $subject, EventFacts $facts = new EventFacts()): bool
    {
        // `#pas-de-sujet` — l'XP est marqué sur le JOUEUR (729.1), jamais sur un objet.
        return $game->player($seatIndex)->xp() >= $this->threshold;
    }
}
