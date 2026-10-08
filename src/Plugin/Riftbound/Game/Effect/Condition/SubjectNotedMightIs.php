<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect\Condition;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Effect\StepBinding;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;

/**
 * **« *Kill a unit at a battlefield. Then, if it HAD 3 [M] or less* »** — la Might d'un objet qu'un rang
 * antérieur a fait PARTIR du Board, notée avant son départ et comparée à un nombre (task-203,
 * `Death from Below`).
 *
 * ```
 * 808.1.d.3.  Before the card is moved to the Trash, note its location, its attributes, and any other
 *             details related to the effect …
 * 710.        Units on the board are evaluated according to their current Might.
 * 359.3.e.12. … A unit that is no longer on the board is treated as having null Might …
 * ```
 *
 * <a id="la-note-du-rang"></a>
 * ## Le jumeau de {@see SubjectMightIs}, lu sur la NOTE et non sur le Board
 *
 * {@see SubjectMightIs} lit la Might COURANTE d'un objet seulement désigné ; ici le rang lié a tué ou
 * banni son objet, qui n'a plus de Might sur le Board (359.3.e.12). Le texte dit « *had* » : il regarde
 * en arrière, ce que la 808.1.d.3 règle pour un Deathknell par une note prise avant le départ. La note
 * est prise par `EffectExecutor` (`#la-might-notee-avant-le-depart`) sur l'item qui résout, au rang du
 * départ, et relue ici par le seul lecteur des liaisons de pas ({@see StepBinding::notedMight()}).
 * **Rien de noté répond non** — c'est la 359.3.e.12 : un objet qui n'était pas une unité, ou une cible
 * partie avant le rang, n'a pas de Might, et la branche est ignorée.
 */
final readonly class SubjectNotedMightIs implements BoardPredicate
{
    public function __construct(
        public StatComparison $comparison,
        public int $quantity,
        public int $rank,
    ) {
    }

    public function rule(): string
    {
        return '808.1.d.3';
    }

    public function label(): string
    {
        return 'noted_might:' . $this->comparison->value . ':' . $this->quantity;
    }

    public function isSatisfiedBy(Boardgame $game, int $seatIndex, ?string $subject, EventFacts $facts = new EventFacts()): bool
    {
        $might = StepBinding::notedMight($game->topChainItem(), $this->rank);

        return $might !== null && $this->comparison->satisfiedBy($might, $this->quantity);
    }
}
