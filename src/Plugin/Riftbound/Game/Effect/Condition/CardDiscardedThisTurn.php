<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect\Condition;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;

/**
 * **« *If you've discarded a card this turn* »** (`Raging Soul`, task-144) — l'EXISTENCE d'un fait
 * `card_discarded` du siège au registre du tour (383.1.b, schéma 1.35).
 *
 * ```
 * 423.1.   Discarding is the act of a player sending one or more cards from their hand to their
 *          Trash.
 * 423.1.b. [Discarding] is an event that can be referenced by other Game Effects.
 * ```
 *
 * <a id="toute-defausse"></a>
 * ## Une défausse de COÛT en est une (⚖️ n°2 de la task-144, option A)
 *
 * La 423 ne distingue pas la cause : une défausse d'INSTRUCTION (`Discard 1`), une défausse payée
 * en coût d'activation (357.2, task-114) et un coût additionnel de carte (356.2, task-143)
 * passent tous par `Discard::fromHand()`, qui crie le fait — donc le registre les porte tous les
 * trois et rien n'est écrit pour les confondre.
 *
 * **Elle ne lit aucune Might**, et c'est ce qui l'autorise sur une PASSIVE : la borne de la 478
 * (`#compter-comparer-exister`) ne la concerne pas.
 */
final readonly class CardDiscardedThisTurn implements BoardPredicate
{
    public function rule(): string
    {
        return '423.1.b';
    }

    public function label(): string
    {
        return 'has_discarded_card_this_turn';
    }

    public function isSatisfiedBy(
        Boardgame $game,
        int $seatIndex,
        ?string $subject,
        EventFacts $facts = new EventFacts(),
    ): bool {
        return $game->turnLedger()->seatDid(GameEvent::CardDiscarded, $seatIndex);
    }
}
