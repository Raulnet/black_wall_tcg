<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\CompiledEffect;
use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\GameState;

/**
 * 8.4.1.1, ADR 0263 — the « si » at the HEAD of an effect a player activates, read when the effect would be OFFERED:
 * « Quand le « si » d'un effet est faux, l'effet n'est pas proposé au joueur. » — for an effect with NO cost before its
 * two points (ADR 0264).
 *
 * <a id="le-cout-avant-le-si"></a>
 * **An effect that prints a cost before its two points** (`effect.cost`: « You may trash 1 card from your hand: If … »,
 * « DON!! −1: If … ») is never refused here (ADR 0264): its cost is always proposed, whatever the condition — paying it
 * is the player's choice, and it may be what makes the « si » true. The « si » is read AFTER the cost, on the state the
 * cost produced, when its clause arrives (`ResolveEffects`, 4.10.1); paid and false, the cost stays paid and nothing
 * applies. Declined, the effect after the two points is not activated, even when the « si » already holds (8.3.1.4,
 * ADR 0264). The cost of an Event's CARD (its DON!! rested, 2.7.3) is not a cost of its effect: an Event's
 * `[Principale]` with no cost of its own and a false head « si » stays refused.
 *
 * <a id="en-tete"></a>
 * **At the head** is the condition the artefact writes on the FIRST instruction (`instructions[0].condition`), before
 * any instruction, after the cost when there is one (« You may rest this Character: If your Leader has … ») — the
 * clause it opens comes first. A « si » that opens a later clause (« Draw 1 card. Then, if … », « …, and if … ») sits
 * on a later instruction, `link` `then` or `and`: it stays the condition of that clause (4.10.1, ADR 0259), and the
 * effect is offered. A head « si » that fails blocks its clause and the next (4.10.1, 4.10.2), and no effect
 * `EffectCheck` lets through has more: such an effect would apply nothing.
 *
 * <a id="faux-ou-illisible"></a>
 * **False is not unreadable**: a condition `Conditions` does not read (`Conditions::gap()`) is never false here — the
 * effect stays what `EffectCheck` makes of it (skipped with its gap, so not offered as an activation). The reading is
 * `Conditions`, the one reading of a « si »; this class reads it at the offer, it never resolves anything: the
 * instruction's « si » is read again when its clause arrives (4.10.1).
 *
 * <a id="effets-automatiques"></a>
 * **An automatic effect is not read here**: an effect « s'active toujours » when its event happens (8.1.3.1), and its
 * « si » stands after the colon of its cost (8.3.1) — with a cost, the order ADR 0264 writes (the cost asked, the
 * « si » read after it); with none, whether it is « not activated » is a question left to Raulnet, written in the fiche
 * `3.6.13`; the executor keeps reading it as the condition of its clause.
 */
#[Draft]
final readonly class HeadCondition
{
    /** The rule an activation refused by its head « si » names (ADR 0263 reads the « si » as one of its conditions). */
    public const string RULE = '8.4.1.1';

    public function __construct(private Conditions $conditions)
    {
    }

    /** The condition at the head of `$effect`, or null. */
    public static function of(CompiledEffect $effect): ?Node
    {
        return ($effect->instructions()[0] ?? null)?->node('condition');
    }

    /**
     * Whether `$effect` of `$cardId` is refused by its head « si »: it prints no cost before its two points (ADR 0264),
     * and its head « si » is readable and FALSE now, for the seat `$seat`.
     */
    public function fails(GameState $state, int $seat, string $cardId, CompiledEffect $effect): bool
    {
        $condition = self::of($effect);
        $costed = null !== $effect->node->node('cost'); // ADR 0264: the cost proposed, the « si » read after it
        if (null === $condition || $costed || null !== $this->conditions->gap($condition)) {
            return false;
        }

        return !$this->conditions->holds($state, $seat, $condition, $cardId);
    }
}
