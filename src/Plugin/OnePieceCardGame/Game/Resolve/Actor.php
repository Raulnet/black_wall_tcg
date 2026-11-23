<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\QueuedEffect;
use App\Plugin\OnePieceCardGame\Game\State\ResolvingEffect;

/**
 * <a id="l-acteur"></a>
 * **An instruction the opponent performs** — « Your opponent trashes 1 card from their hand », « your opponent returns
 * 1 of their active Characters to the owner's hand », « Your opponent may trash 3 cards from their hand »: the `actor`
 * is the opponent of the effect's player (`opponent_player`, nothing more). 8.4.4.3 names the player of the effect
 * only when NO player is named; here one is, so the instruction is that player's to perform: THEY choose what it
 * designates (the cards of their hand, which of their Characters), and THEY decide a « may » (`actorOptional`) — the
 * official FAQ says so (`qa_op17`, ADR 0326: « The opponent of the player who activated this [Trigger] chooses
 * whether to trash 3 cards from their own hand or do nothing »).
 *
 * The instruction is read and applied as the SAME instruction performed by that player (`transposed()`): the actor
 * removed, the « may » of the actor kept as the instruction's own, and each owner of its selector and zones read from
 * the performer's side — « their » is the performer's (`your`), « your » the effect player's (`opponents` from the
 * performer). Its condition is not transposed: a « si » is read for the effect's player (4.10.1), as before. The
 * requests it poses go to the performer (`seat()`), the verbs apply for the performer (`acting()`), and the
 * designation is kept in the effect's resolution like any other, for the anaphora after it.
 *
 * « Your opponent adds 1 card from the top of their Life cards to their hand » stays the form `VerbForms` already
 * reads (`VerbForms#l-acteur-adverse`): the top card, no choice. Any other actor — a pronoun, a card that « can also
 * attack », the effect's player named — is not this one.
 */
#[Draft]
final class Actor
{
    private const array OWNERS = ['their' => 'your', 'your' => 'opponents', 'opponents' => 'your'];
    private const array PLACES = ['target', 'from', 'to'];

    /** Whether the instruction is performed by the opponent of the effect's player, read here. */
    public static function opponent(Node $instruction): bool
    {
        return VerbForms::opponentActs($instruction) && !LifeVerbForms::fromOpponentsLife($instruction)
            && !BlockProhibitions::handles($instruction); // a prohibition on them, produced by the effect's player
    }

    /** [L'acteur](#l-acteur) — the instruction as its performer reads it, or the instruction itself. */
    public static function transposed(Node $instruction): Node
    {
        if (!self::opponent($instruction)) {
            return $instruction;
        }
        $data = $instruction->data;
        $optional = true === ($data['optional'] ?? false) || true === ($data['actorOptional'] ?? false);
        $own = true === ($data[EachActor::OWN_SIDE] ?? false); // EachActor#chacun: « your » is already theirs
        unset($data['actor'], $data['actorOptional'], $data[EachActor::OWN_SIDE]);
        $data['optional'] = $optional;
        foreach ($own ? [] : self::PLACES as $place) {
            if (is_array($data[$place] ?? null)) {
                $data[$place] = self::owners($data[$place]);
            }
        }

        return new Node($data);
    }

    /** The seat that answers what the instruction asks: its performer. */
    public static function seat(ResolvingEffect $current, Node $instruction): int
    {
        return self::opponent($instruction) ? 1 - $current->effect->seat : $current->effect->seat;
    }

    /** The resolution as its performer applies the instruction: the same, its seat the performer's. */
    public static function acting(ResolvingEffect $current, Node $instruction): ResolvingEffect
    {
        if (!self::opponent($instruction)) {
            return $current;
        }
        $effect = $current->effect;
        $performer = new QueuedEffect(
            1 - $effect->seat,
            $effect->card,
            $effect->number,
            $effect->effect,
            $effect->window,
            $effect->together,
        );

        return new ResolvingEffect(
            $performer,
            $current->next,
            $current->designated,
            $current->decisions,
            $current->blocked,
            $current->chosen,
        );
    }

    /**
     * @param array<array-key, mixed> $node
     *
     * @return array<array-key, mixed> the node, each `owner` read from the performer's side, its sub-nodes too
     */
    private static function owners(array $node): array
    {
        foreach ($node as $key => $value) {
            if ('owner' === $key && is_string($value)) {
                $node[$key] = self::OWNERS[$value] ?? $value;
            } elseif (is_array($value) && 'filters' !== $key) {
                $node[$key] = self::owners($value);
            }
        }

        return $node;
    }
}
