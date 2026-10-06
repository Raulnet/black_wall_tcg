<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect\Condition;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Play\MightBound;
use App\Plugin\Riftbound\Game\Trigger\EventFact;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;

/**
 * **808.1.d.3 — une condition de Deathknell lue sur la NOTE prise à la mort** (task-165).
 *
 * ```
 * 808.1.d.3. Before the card is moved to the Trash, note its location, its attributes, and any
 *            other details related to the effect of its triggered ability …
 * 707.       Mighty is a description that applies to some units.
 * 740.2.a.   A unit is alone when there are no other friendly units at the same location.
 * ```
 *
 * Quand un Deathknell résout, sa source est au Trash (808.1.d.2) : la lire sur le plateau
 * répondrait sur un objet qui n'y est plus (359.3.e.12). Ce prédicat ne pose donc AUCUNE question
 * au plateau — il lit la charge utile du fait `permanent_killed`, que
 * {@see \App\Plugin\Riftbound\Game\Action\DepartureNote} a remplie avant le déplacement et que
 * l'item a gardée (`EventFact` `#la-note-de-depart`). C'est la stance d'{@see EventFactIs}, pour
 * deux questions que le fait ne mesurait pas encore.
 *
 * **Une clef absente répond `false`**, la stance d'`EventFactIs` `#absente-repond-non` : une note
 * que personne n'a prise ne prouve ni la solitude ni le seuil de 708.
 */
final readonly class NotedAtDeparture implements BoardPredicate
{
    private function __construct(private EventFact $fact, private bool $accompanied = false)
    {
    }

    /** 740.2.a — « *If I died alone* ». */
    public static function alone(): self
    {
        return new self(EventFact::Alone);
    }

    /**
     * <a id="pas-mort-seul"></a>
     * 740.2.a — « *If I didn't die alone* » (`Loyal Poro`, task-184) : la note a été PRISE (elle
     * porte la Might, que `DepartureNote` pose pour toute unité) et n'a pas constaté la solitude.
     * Ce n'est pas un `Not` de {@see self::alone()} : une note que personne n'a prise ne prouve pas
     * plus la compagnie que la solitude, donc elle répond `false` ici aussi.
     */
    public static function accompanied(): self
    {
        return new self(EventFact::Alone, true);
    }

    /** 707 / 708 — « *If I was [Mighty]* ». */
    public static function mighty(): self
    {
        return new self(EventFact::Might);
    }

    public function rule(): string
    {
        return '808.1.d.3';
    }

    public function label(): string
    {
        return 'noted:' . ($this->accompanied ? 'not_' : '') . $this->fact->value;
    }

    public function isSatisfiedBy(Boardgame $game, int $seatIndex, ?string $subject, EventFacts $facts = new EventFacts()): bool
    {
        if ($this->accompanied) {
            return $facts->count(EventFact::Might) !== null && $facts->flag(EventFact::Alone) !== true;
        }

        return $this->fact === EventFact::Alone
            ? $facts->flag(EventFact::Alone) === true
            : MightBound::mighty()->admits($facts->count(EventFact::Might), null);
    }
}
