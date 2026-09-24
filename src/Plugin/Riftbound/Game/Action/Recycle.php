<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Player;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;

/**
 * Rule 416 — putting cards on the **bottom** of the corresponding deck.
 *
 * Written as the game action the rulebook defines and not as a step of the Mulligan, because
 * that is what it is: 117.3 delegates to it by number, and so do card abilities all over the
 * corpus (`Vi, Destructive` pays a cost with it, `Garbage Grabber` recycles three from the
 * Trash, `Dr. Mundo, Expert` recycles at the start of a phase). A Mulligan is its first caller,
 * not its owner.
 *
 * **416.1.c: each player recycles to their own decks**, whoever was instructed to perform the
 * action — hence a `Player` argument that is the *owner*, never the acting player.
 *
 * **416.5 and 416.5.a are two different rules, and only one of them is implemented here.**
 * Two or more cards going to the Main Deck are placed at the bottom *in a random order*; two or
 * more going to the Rune Deck are placed *in the order of their owner's choosing*. The second is
 * a player decision, and this engine has exactly one decision layer so far — the Mulligan's.
 * `toRuneDeck()` is therefore absent rather than guessed, the same stance rule 117 itself got
 * before there was anything to decide it with.
 */
final class Recycle
{
    /** The RNG operation 416.5's random order draws from, e.g. `recycle:mulligan:0`. */
    public const OPERATION = 'recycle';

    public function __construct(
        // 185.2.e / 186.1 (task-55) — « *Token units, gear, and spells will be recycled to the
        // Main Deck* », donc un token a bien une destination de recyclage… ou il cesse d'exister en
        // y arrivant. Le point de passage porte les deux gestes ({@see ZoneTransfer}).
        private readonly ZoneTransfer $zones,
    ) {
    }

    /**
     * <a id="une-rune-sous-son-deck"></a>
     * **416.1.b / 161.2.b — UNE rune du Board sous le Rune Deck de son propriétaire** (task-156,
     * `Sigil of the Storm`, « *recycle one of your runes* »).
     *
     * **Une et une seule**, et c'est la borne de la 416.5.a : deux runes recyclées ensemble le sont
     * « *in the order of their owner's choosing* », une décision que ce moteur ne prend pas — le
     * pluriel reste absent plutôt que deviné, la stance de `AddAbilities::recycle()` (164.2.b), qui
     * recycle une rune pour du Power et passe par le même geste. Celle-ci n'ajoute rien au pool :
     * c'est un effet, pas la capacité de la rune. La rune doit déjà avoir quitté le Board.
     */
    public function runeToRuneDeck(Boardgame $game, Player $owner, CardInstance $rune): void
    {
        // Une rune dans un deck n'a pas d'état épuisé (416.1.b) — elle en ressortirait prête ou non
        // selon la façon dont elle est partie.
        $rune->setExhausted(false);
        $this->zones->underneath($game, $rune, ZoneId::RuneDeck, $owner->runeDeck);

        $game->emit(new EmittedEvent(GameEvent::Recycle, $owner->index, null, [$rune->instanceId]));
    }

    /**
     * Rule 416.5 — "If 2 or more cards are Recycled to the Main Deck simultaneously, they are
     * placed on the bottom of that deck in a random order."
     *
     * The cards must already have been removed from wherever they were: this action places, it
     * does not take. That keeps 117.1's "set those cards aside" a separate and visible step
     * rather than something a recycle quietly did.
     *
     * **It asks the `Boardgame` for its randomizer rather than being handed one**, and only when
     * 416.5 actually applies. `randomizerFor()` increments an occurrence counter that a snapshot
     * stores, so drawing a stream for a single card — which has no order to randomise — would
     * record a random recycle that never happened. The counter is meant to be readable.
     *
     * That stream is its own named operation, which is what keeps the branches of one seed
     * comparable: a seat recycling two cards consumes randomness **no other operation notices**,
     * so mulliganing 0, 1 or 2 still leaves the same shuffled deck underneath.
     *
     * @param list<CardInstance> $cards
     * @param string             $reason why this recycle happened, e.g. `mulligan` — it names the
     *                                   RNG stream, so two recycles for different reasons never
     *                                   share one
     */
    public function toMainDeck(Boardgame $game, Player $owner, array $cards, string $reason): void
    {
        if ($cards === []) {
            return;
        }

        if (count($cards) > 1) {
            $operation = sprintf('%s:%s:%d', self::OPERATION, $reason, $owner->index);
            $cards = $game->randomizerFor($operation)->shuffleArray($cards);
        }

        // Inserted back to front so the list's own order survives: each insertAt(0) pushes the
        // previous one up, so walking it in reverse leaves $cards[0] as the very bottom card.
        foreach (array_reverse($cards) as $card) {
            $this->zones->underneath($game, $card, ZoneId::MainDeck, $owner->mainDeck);
        }

        // 416.1 — le fait est crié **après** que le recyclage a eu lieu, la forme de la 440.1.a :
        // UN cri par ACTE, source `null`, les cartes recyclées en participants
        // ({@see GameEvent::Recycle} `#un-cri-par-acte`). Trois des quatre sites de la 416 passent
        // ici — la prédiction (436.1), le Mulligan (117.3) et le Burn Out (431.2.b) —, donc le cri
        // est posé une fois pour les trois. Le siège est le PROPRIÉTAIRE (416.1.c).
        $game->emit(new EmittedEvent(
            GameEvent::Recycle,
            $owner->index,
            null,
            array_values(array_map(static fn (CardInstance $card): string => $card->instanceId, $cards)),
        ));
    }
}
