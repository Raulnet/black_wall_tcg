<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect\Condition;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;

/**
 * **Une DISJONCTION de prédicats** — le « *ou* » d'une condition `logical`, le jumeau d'{@see AllOf}.
 *
 * Tout ce qu'{@see AllOf} dit d'elle-même vaut ici mot pour mot — elle ne lit aucun plateau
 * (`#pas-un-predicat-de-plus`), elle rend la règle de son **premier** membre
 * (`#la-regle-est-celle-du-premier`), et elle refuse d'être vide. Deux choses changent :
 *
 * - **le vide serait `false` et non `true`**, ce qui est l'erreur symétrique et tout aussi
 *   silencieuse : une condition qui n'en est pas une, mais dans l'autre sens ;
 * - **le séparateur du libellé est `|`**, parce qu'un lecteur de couverture doit distinguer
 *   `a&b` de `a|b` sans ouvrir le code.
 */
final readonly class AnyOf implements BoardPredicate
{
    /** @var non-empty-list<BoardPredicate> */
    private array $members;

    /**
     * @param list<BoardPredicate> $members
     */
    public function __construct(array $members)
    {
        if ($members === []) {
            throw new \LogicException('An empty disjunction is not a condition: it would be false forever.');
        }

        $this->members = $members;
    }

    public function rule(): string
    {
        return $this->members[0]->rule();
    }

    public function label(): string
    {
        return implode('|', array_map(static fn (BoardPredicate $p): string => $p->label(), $this->members));
    }

    public function isSatisfiedBy(Boardgame $game, int $seatIndex, ?string $subject, EventFacts $facts = new EventFacts()): bool
    {
        foreach ($this->members as $member) {
            if ($member->isSatisfiedBy($game, $seatIndex, $subject, $facts)) {
                return true;
            }
        }

        return false;
    }
}
