<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect\Condition;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;

/**
 * **« *If I have moved twice this turn* »** (`Kayn, Unleashed`, task-155) — le COMPTE des faits
 * `move_completed` dont la source est l'objet même, au registre du tour (schéma 1.35).
 *
 * ```
 * 420.1. Moving is the act of a Game Object moving between two Locations on The Board.
 * ```
 *
 * <a id="au-moins"></a>
 * ## « *twice* » se lit AU MOINS deux fois
 *
 * Une unité qui a bougé trois fois a bougé deux fois : la condition est un plancher, et une lecture
 * « exactement » la ferait retomber au troisième Move, ce que la carte ne dit pas. Le compte se LIT
 * au registre à chaque question et ne se stocke jamais : le registre se vide à la fin du tour
 * (`Boardgame::advanceToNextTurn()`), donc la condition cesse avec lui sans qu'aucun chemin n'ait à
 * la retirer.
 *
 * **Le sujet est la source** (`$subject`), celui que `CardAst` 2.164 écrit `of: {role: self}` —
 * la seule forme que la grammaire produit.
 *
 * **Elle ne lit aucune Might**, ce qui l'autorise sur une PASSIVE (la borne de la 476).
 */
final readonly class SourceMovedThisTurn implements BoardPredicate
{
    public function __construct(
        public int $atLeast,
    ) {
        if ($atLeast < 1) {
            throw new \LogicException('Rule 420.1: a Move count condition asks for at least one Move.');
        }
    }

    public function rule(): string
    {
        return '420.1';
    }

    public function label(): string
    {
        return 'moved_this_turn:' . $this->atLeast;
    }

    public function isSatisfiedBy(
        Boardgame $game,
        int $seatIndex,
        ?string $subject,
        EventFacts $facts = new EventFacts(),
    ): bool {
        if ($subject === null) {
            return false;
        }

        $moves = 0;

        foreach ($game->turnLedger()->entries() as $entry) {
            if ($entry->event === GameEvent::MoveCompleted && $entry->sourceInstanceId === $subject) {
                ++$moves;
            }
        }

        return $moves >= $this->atLeast;
    }
}
