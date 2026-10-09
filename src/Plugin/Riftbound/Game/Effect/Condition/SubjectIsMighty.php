<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect\Condition;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Cleanup\UnitMight;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;

/**
 * <a id="mighty-ou-quil-soit"></a>
 * **707 / 708 / 711 — l'objet désigné est-il [Mighty] ?** (task-212, `Raving Witness` : « *reveal the top card of
 * your Main Deck. If it's [Mighty], draw it. Otherwise, recycle it.* »)
 *
 * ```
 * 707. Mighty is a description that applies to some units.
 * 708. A Unit "is Mighty" as long as its Might is 5 or greater.
 * 710. Units on the board are evaluated according to their current Might.
 * 711. Units in Non-Board Zones are evaluated according to their printed Might.
 * ```
 *
 * À la différence de {@see SubjectMightIs}, qui lit la Might d'un objet DU BOARD et répond non ailleurs (la borne
 * d'un « *If it has 3 [M] or less* » parle d'une unité désignée sur le plateau), la description de la 707 vaut
 * **dans toute zone** : une carte révélée du dessus du Main Deck (425.1.a.2) est Mighty si son imprimée vaut 5 ou
 * plus. La lecture est celle de `UnitMight::of()`, qui rend l'imprimée hors du Board (711) et `null` pour ce qui
 * n'est pas une unité — et une carte qui n'est pas une unité n'est pas Mighty (707 : « *applies to some units* »).
 */
final readonly class SubjectIsMighty implements BoardPredicate
{
    private const THRESHOLD = 5;

    public function __construct(private UnitMight $might)
    {
    }

    public function rule(): string
    {
        return '708';
    }

    public function label(): string
    {
        return 'is_mighty';
    }

    public function isSatisfiedBy(Boardgame $game, int $seatIndex, ?string $subject, EventFacts $facts = new EventFacts()): bool
    {
        $card = $subject === null ? null : $game->findCard($subject);
        $might = $card === null ? null : $this->might->of($game, $card);

        return $might !== null && $might >= self::THRESHOLD;
    }
}
