<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect\Condition;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;

/**
 * **Une CONJONCTION de prédicats, et rien d'autre** — le « *et* » d'une condition `logical`.
 *
 * <a id="pas-un-predicat-de-plus"></a>
 * ## Elle ne lit AUCUN plateau, et c'est ce qui la distingue des cinq autres
 *
 * `BoardPredicate` `#ferme` dit que chaque implémentation « *porte une forme de condition que le
 * corpus écrit et que le règlement nomme* ». Celle-ci n'en porte aucune : elle **compose**. Son
 * `isSatisfiedBy()` ne touche ni le `Boardgame` ni le `seatIndex` autrement qu'en les passant, donc
 * le dictionnaire fermé des lectures de plateau ne gagne pas une entrée — c'est la stance que le
 * cadrage de la task-64 demandait (« *une composition, jamais un cinquième prédicat* »).
 *
 * <a id="la-regle-est-celle-du-premier"></a>
 * ## ⚠️ Une conjonction n'a pas de règle à elle, et elle rend celle de son PREMIER membre
 *
 * `rule()` est ce qu'un refus et un journal citent. Un « et » n'a rien à citer — ce qui est fondé
 * est chacun de ses membres —, donc elle rend la règle du premier, qui est celui que le texte écrit
 * en premier. `label()`, lui, les porte **tous** (`xp>=3&xp<6`) : c'est lui que la couverture lit,
 * et il ne doit rien perdre.
 *
 * **Elle refuse d'être vide** : une conjonction sans membre serait `true` pour toujours, c'est-à-dire
 * une condition qui n'en est pas une. Le lecteur qui la construit (`XpConditionShape`) refuse déjà
 * ce cas par son nom ; ce `LogicException` est la garde d'un appelant qui contournerait ce lecteur.
 */
final readonly class AllOf implements BoardPredicate
{
    /** @var non-empty-list<BoardPredicate> */
    private array $members;

    /**
     * @param list<BoardPredicate> $members
     */
    public function __construct(array $members)
    {
        if ($members === []) {
            throw new \LogicException('An empty conjunction is not a condition: it would be true forever.');
        }

        $this->members = $members;
    }

    public function rule(): string
    {
        // `#la-regle-est-celle-du-premier` — l'ordre du texte, jamais une règle inventée pour le « et ».
        return $this->members[0]->rule();
    }

    public function label(): string
    {
        return implode('&', array_map(static fn (BoardPredicate $p): string => $p->label(), $this->members));
    }

    public function isSatisfiedBy(Boardgame $game, int $seatIndex, ?string $subject, EventFacts $facts = new EventFacts()): bool
    {
        foreach ($this->members as $member) {
            if (!$member->isSatisfiedBy($game, $seatIndex, $subject, $facts)) {
                return false;
            }
        }

        return true;
    }
}
